<?php

namespace App\Http\Controllers;

use App\Jobs\RunCatalogueImport;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\ProductImportBatch;
use App\Models\Vendor;
use App\Services\ProductCatalogue\CatalogueImport;
use App\Services\ProductCatalogue\CatalogueWorkbook;
use App\Services\UploadStorage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogueImportController extends Controller
{
    public function index(Request $request)
    {
        $vendor = $request->attributes->get('catalogueVendor');
        $name = 'admin.catalogue.imports.';
        $mode = $request->route()->defaults['mode'] ?? 'history';
        if ($mode === 'history') {
            $this->authorizeHistory($request);
        } else {
            $this->authorizeImport($request, $mode === 'new' ? 'new' : 'light');
        }
        if ($request->expectsJson()) {
            return response()->json($this->scope($request)
                ->when($mode !== 'history', fn ($query) => $query->where('uploaded_by', $request->user()->id))
                ->latest('id')->paginate(20));
        }

        return view('catalogue.imports', [
            'title' => __('product-workflow.import_'.$mode),
            'workflow' => [
                'mode' => $mode, 'csrf' => csrf_token(), 'labels' => __('product-workflow'),
                'download' => $vendor ? $request->attributes->get('catalogueVendorRole') === 'admin' : $request->user()->can('catalogue.download-import'),
                'vendors' => $mode === 'new' && ! $vendor ? CatalogueImport::vendorChoices() : null,
                'editor' => $mode === 'new' ? CatalogueImport::editor((bool) $vendor, $vendor || $request->user()->can('catalogue.vendor-cost')) : null,
                'atomicLimit' => config('product_catalogue.atomic_rows'),
                'limits' => ['mb' => intdiv(config('product_catalogue.upload_kilobytes'), 1024), 'rows' => config('product_catalogue.max_rows')],
                'urls' => ['index' => route($name.'index'), 'template' => route($name.'template'), 'store' => route($name.'store')],
            ],
        ]);
    }

    public function template(Request $request)
    {
        $kind = $request->validate(['kind' => ['required', Rule::in(CatalogueImport::KINDS)]])['kind'];
        $this->authorizeImport($request, $kind);
        $categories = CatalogCategory::where('active', true)->orderBy('id')->get()->map(fn ($entry) =>
            [$entry->id, $entry->parent_id, $entry->catalogText('name', 'en'), $entry->catalogText('name', 'ar')])->all();
        $reference = ['Categories' => [['ID', 'Parent ID', 'English', 'Arabic'], ...$categories]];
        foreach (['Brands' => CatalogBrand::class, 'Units' => CatalogUnit::class] as $sheet => $model) {
            $reference[$sheet] = [['ID', 'English', 'Arabic'], ...$model::where('active', true)->orderBy('id')->get()->map(fn ($entry) =>
                [$entry->id, $entry->catalogText('name', 'en'), $entry->catalogText('name', 'ar')])->all()];
        }
        $file = CatalogueWorkbook::download($kind, $request->attributes->has('catalogueVendor'), $reference);

        return response()->download($file, 'MUWRID-'.$kind.'-'.CatalogueWorkbook::VERSION.'.xlsx')->deleteFileAfterSend(true);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(CatalogueImport::KINDS)],
            'file' => ['required', 'file', 'extensions:xlsx', 'max:'.config('product_catalogue.upload_kilobytes')],
        ]);
        $this->authorizeImport($request, $data['kind']);
        $file = $data['file'];
        $targetVendorId = null;
        if ($data['kind'] === 'new' && ! $request->attributes->has('catalogueVendor')) {
            $targetVendorId = (int) $request->validate(['vendor_id' => 'required|integer'], attributes: ['vendor_id' => __('product-workflow.fields.vendor_id')])['vendor_id'];
            if (! Vendor::eligibleForCatalogue()->whereKey($targetVendorId)->exists()) {
                throw ValidationException::withMessages(['vendor_id' => __('product-workflow.vendor_ineligible')]);
            }
        }
        $checksum = hash_file('sha256', $file->getRealPath());
        if ($targetVendorId) {
            // The same file for another vendor is a different import.
            $checksum = hash('sha256', $checksum.':'.$targetVendorId);
        }
        $key = ['uploaded_by' => $request->user()->id, 'kind' => $data['kind'], 'checksum' => $checksum];
        $vendorId = $request->attributes->get('catalogueVendor')?->id;
        $existing = ProductImportBatch::where($key)->first();
        if ($existing && $existing->vendor_id === $vendorId && (in_array($existing->status, ['completed', 'partial', 'failed', 'cancelled'], true)
            || $existing->successful > 0 || ($existing->status === 'validation_failed' && ! $existing->file_path))) {
            // A finished import stays in the history; uploading the file again starts a new one.
            $existing->update(['checksum' => hash('sha256', $checksum.':'.$existing->id)]);
            $existing = null;
        }
        if ($existing) {
            abort_unless($existing->vendor_id === $vendorId, 409);
            // Reference data may have changed, or rows may have been removed, since the last check, so check the same file again.
            if ($existing->file_path && in_array($existing->status, ['uploaded', 'validation_failed', 'ready'], true)) {
                $existing->update(['status' => 'uploaded', 'processing_error' => null, 'finished_at' => null]);
                RunCatalogueImport::dispatchAfterResponse($existing->id, 'validate');
            }
            return response()->json($existing);
        }

        $path = UploadStorage::storeFile($file, 'catalogue-imports', name: Str::uuid().'.xlsx');
        if (! $path) {
            throw ValidationException::withMessages(['file' => __('catalog.upload_failed')]);
        }
        try {
            $batch = ProductImportBatch::create($key + [
                'vendor_id' => $vendorId,
                'target_vendor_id' => $targetVendorId,
                'version' => CatalogueWorkbook::VERSION,
                'filename' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'file_path' => $path, 'status' => 'uploaded',
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            Storage::disk('local')->delete($path);
            $existing = ProductImportBatch::where($key)->firstOrFail();
            abort_unless($existing->vendor_id === $vendorId, 409);
            return response()->json($existing);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        RunCatalogueImport::dispatchAfterResponse($batch->id, 'validate');

        return response()->json($batch->fresh(), 202);
    }

    public function show(Request $request, int $batch)
    {
        $record = $this->record($request, $batch);
        $rows = $record->rows()->orderBy('number')->paginate($record->kind === 'new' && $request->boolean('all') ? 2000 : 30)->through(fn ($row) => $this->redactRow($request, $row));
        if ($record->kind === 'new') {
            $this->nameReferences($rows);
        }
        $this->resumeIfStalled($record);
        if ($target = $record->targetVendor) {
            $record->setAttribute('target_vendor_name', app()->isLocale('ar') ? $target->name_ar : $target->name_en);
            $record->unsetRelation('targetVendor');
        }

        return response()->json(['batch' => $record, 'rows' => $rows]);
    }

    public function confirm(Request $request, int $batch)
    {
        $data = $request->validate(['mode' => 'required|in:atomic,partial']);
        $record = $this->record($request, $batch);
        $this->authorizeImport($request, $record->kind);
        abort_unless($record->uploaded_by === $request->user()->id, 403);
        DB::transaction(function () use ($record, $data) {
            $record = ProductImportBatch::lockForUpdate()->findOrFail($record->id);
            if ($record->status !== 'ready' || ($data['mode'] === 'atomic' && ($record->failed || $record->total > config('product_catalogue.atomic_rows')))) {
                throw ValidationException::withMessages(['mode' => __('product-workflow.import_not_ready')]);
            }
            $record->update(['status' => 'queued', 'mode' => $data['mode']]);
        });
        RunCatalogueImport::dispatchAfterResponse($record->id, 'process');

        return response()->json($record->fresh(), 202);
    }

    /** Leaves the chosen rows out of an import that has been checked but not confirmed. The uploaded file is unchanged. */
    public function removeRows(Request $request, CatalogueImport $import, int $batch)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:'.config('product_catalogue.max_rows'), 'ids.*' => 'required|integer|distinct']);
        $record = $this->record($request, $batch);
        $this->authorizeImport($request, $record->kind);
        abort_unless($record->uploaded_by === $request->user()->id, 403);
        $record = DB::transaction(function () use ($record, $data, $import) {
            $record = ProductImportBatch::lockForUpdate()->findOrFail($record->id);
            if (! in_array($record->status, ['ready', 'validation_failed'], true)) {
                throw ValidationException::withMessages(['ids' => __('product-workflow.import_not_ready')]);
            }
            $record->rows()->whereIn('id', $data['ids'])->where('status', '!=', 'applied')->delete();
            $rechecked = $import->recheckDuplicates($record);
            $import->recount($record);

            return $record->toArray() + ['rechecked' => $rechecked];
        });

        return response()->json($record);
    }

    /** Corrects one new product that was not added yet, before the import is confirmed or after the rest was added. */
    public function updateRow(Request $request, CatalogueImport $import, int $batch, int $row)
    {
        $data = $request->validate(['input' => 'required|array|max:40', 'input.*' => 'nullable|string|max:5000']);
        $record = $this->record($request, $batch);
        $this->authorizeImport($request, $record->kind);
        abort_unless($record->uploaded_by === $request->user()->id, 403);
        $vendor = $request->attributes->has('catalogueVendor');
        $cost = $vendor || $request->user()->can('catalogue.vendor-cost');
        $fields = [...array_diff(CatalogueWorkbook::columns('new', $vendor), $cost ? [] : ['vendor_cost']), 'available'];
        $values = array_intersect_key($data['input'], array_flip($fields));
        [$entry, $rechecked] = DB::transaction(function () use ($record, $row, $values, $import) {
            $record = ProductImportBatch::lockForUpdate()->findOrFail($record->id);
            $entry = $record->rows()->lockForUpdate()->findOrFail($row);
            if ($record->kind !== 'new' || ! in_array($entry->status, ['invalid', 'valid'], true) || ! in_array($record->status, ['ready', 'validation_failed', 'partial', 'failed'], true)) {
                throw ValidationException::withMessages(['input' => __('product-workflow.import_row_locked')]);
            }
            $import->correctRow($record, $entry, $values);
            $rechecked = $import->recheckDuplicates($record, $entry->id);
            $import->recount($record);

            return [$entry, $rechecked];
        });

        return response()->json(['row' => $this->redactRow($request, $entry), 'rechecked' => $rechecked]);
    }

    public function cancel(Request $request, int $batch)
    {
        $record = $this->record($request, $batch);
        abort_unless($record->uploaded_by === $request->user()->id, 403);
        $changed = ProductImportBatch::whereKey($record->id)->whereIn('status', ['uploaded', 'ready', 'validation_failed'])
            ->update(['status' => 'cancelled', 'finished_at' => now()]);
        abort_unless($changed, 409);

        return response()->json($record->fresh());
    }

    public function download(Request $request, int $batch, string $file)
    {
        $record = $this->record($request, $batch);
        if ($request->attributes->has('catalogueVendor')) {
            abort_unless($request->attributes->get('catalogueVendorRole') === 'admin', 403);
        } else {
            abort_unless($request->user()->can('catalogue.download-import')
                && ($record->uploaded_by === $request->user()->id || $request->user()->can('catalogue.vendor-cost')), 403);
        }

        if ($file === 'original') {
            abort_unless($record->file_path && Storage::disk('local')->exists($record->file_path), 404);

            return Storage::disk('local')->download($record->file_path, $record->filename);
        }

        return response()->streamDownload(function () use ($record, $request) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Row', 'Field', 'Submitted value', 'Error'], escape: '');
            $record->rows()->where('status', 'invalid')->orderBy('id')->chunkById(100, function ($rows) use ($out, $request) {
                foreach ($rows as $row) {
                    $row = $this->redactRow($request, $row);
                    foreach ($row->errors as $field => $messages) {
                        foreach ($messages as $message) {
                            $value = (string) ($row->input[$field] ?? '');
                            fputcsv($out, [$row->number, $this->spreadsheetCell($field), $this->spreadsheetCell($value), $this->spreadsheetCell($message)], escape: '');
                        }
                    }
                }
            });
            fclose($out);
        }, "MUWRID-import-{$record->id}-errors.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** New-product rows are shown with category and unit names instead of the IDs typed in the file. */
    private function nameReferences($rows): void
    {
        $names = fn (string $model, string $field) => $model::whereIn('id', $rows->pluck('input.'.$field)->filter(fn ($id) => ctype_digit((string) $id)))
            ->get()->mapWithKeys(fn ($entry) => [$entry->id => $entry->catalogText('name')]);
        $categories = $names(CatalogCategory::class, 'primary_category_id');
        $units = $names(CatalogUnit::class, 'unit_id');
        foreach ($rows as $row) {
            $row->setAttribute('category_name', $categories[$row->input['primary_category_id'] ?? ''] ?? null);
            $row->setAttribute('unit_name', $units[$row->input['unit_id'] ?? ''] ?? null);
        }
    }

    /** Imports run in the web process after the response; pick one up again if that process was interrupted. */
    private function resumeIfStalled(ProductImportBatch $record): void
    {
        $wait = match ($record->status) {
            'uploaded', 'queued' => 30, 'validating', 'processing' => 120, default => null,
        };
        if ($wait && $record->updated_at->lt(now()->subSeconds($wait))) {
            $record->touch();
            RunCatalogueImport::dispatchAfterResponse($record->id, in_array($record->status, ['uploaded', 'validating'], true) ? 'validate' : 'process');
        }
    }

    private function spreadsheetCell(string $value): string
    {
        return preg_match('/\A[\s\x00-\x1f]*[=+@-]/u', $value) ? "'".$value : $value;
    }

    private function record(Request $request, int $batch): ProductImportBatch
    {
        $record = $this->scope($request)->findOrFail($batch);
        if ($record->uploaded_by !== $request->user()->id) {
            $this->authorizeHistory($request);
        }

        return $record;
    }

    private function scope(Request $request)
    {
        $vendor = $request->attributes->get('catalogueVendor');

        return ProductImportBatch::query()->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id));
    }

    private function redactRow(Request $request, $row)
    {
        if (! $request->attributes->has('catalogueVendor') && ! $request->user()->can('catalogue.vendor-cost')) {
            $row->input = array_diff_key($row->input, ['vendor_cost' => true]);
            $row->comparison = array_diff_key($row->comparison, ['vendor_cost' => true]);
        }
        return $row;
    }

    private function authorizeHistory(Request $request): void
    {
        abort_unless($request->attributes->has('catalogueVendor') || $request->user()->can('catalogue.import-history'), 403);
    }

    private function authorizeImport(Request $request, string $kind): void
    {
        if ($request->attributes->has('catalogueVendor')) {
            abort_unless($request->attributes->get('catalogueVendorRole') === 'admin', 403);
            return;
        }
        abort_unless($request->user()->can($kind === 'new' ? 'catalogue.import' : 'catalogue.bulk-update')
            && $request->user()->can($kind === 'new' ? 'catalog.products.create' : 'catalog.products.edit'), 403);
    }
}
