<?php

namespace App\Http\Controllers;

use App\Jobs\RunCatalogueImport;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\ProductImportBatch;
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
        $name = $vendor ? 'vendor.catalogue.imports.' : 'admin.catalogue.imports.';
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
            'layout' => $vendor ? 'layouts.app' : 'layouts.admin',
            'accountArea' => $vendor ? 'vendor' : 'platform',
            'vendorRole' => $request->attributes->get('catalogueVendorRole'),
            'title' => __('product-workflow.import_'.$mode),
            'workflow' => [
                'mode' => $mode, 'csrf' => csrf_token(), 'labels' => __('product-workflow'),
                'download' => $vendor ? $request->attributes->get('catalogueVendorRole') === 'admin' : $request->user()->can('catalogue.download-import'),
                'atomicLimit' => config('product_catalogue.atomic_rows'),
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
        $checksum = hash_file('sha256', $file->getRealPath());
        $key = ['uploaded_by' => $request->user()->id, 'kind' => $data['kind'], 'checksum' => $checksum];
        $vendorId = $request->attributes->get('catalogueVendor')?->id;
        $existing = ProductImportBatch::where($key)->first();
        if ($existing) {
            abort_unless($existing->vendor_id === $vendorId, 409);
            return response()->json($existing);
        }

        $path = UploadStorage::storeFile($file, 'catalogue-imports', name: Str::uuid().'.xlsx');
        if (! $path) {
            throw ValidationException::withMessages(['file' => __('catalog.upload_failed')]);
        }
        try {
            $batch = ProductImportBatch::create($key + [
                'vendor_id' => $vendorId,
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
        RunCatalogueImport::dispatch($batch->id, 'validate');

        return response()->json($batch->fresh(), 202);
    }

    public function show(Request $request, int $batch)
    {
        $record = $this->record($request, $batch);
        $rows = $record->rows()->orderBy('number')->paginate(30)->through(fn ($row) => $this->redactRow($request, $row));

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
            RunCatalogueImport::dispatch($record->id, 'process')->afterCommit();
        });

        return response()->json($record->fresh(), 202);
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
