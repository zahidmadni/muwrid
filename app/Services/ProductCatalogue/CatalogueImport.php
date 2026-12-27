<?php

namespace App\Services\ProductCatalogue;

use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Models\ProductImportBatch;
use App\Models\ProductImportRow;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CatalogRules;
use App\Services\PlatformAccess;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CatalogueImport
{
    public const KINDS = ['new', 'light', 'extended'];

    public function __construct(private ProductWorkflow $workflow) {}

    /** Vendors an admin can import new products for. */
    public static function vendorChoices(): array
    {
        return Vendor::eligibleForCatalogue()->orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get()
            ->map(fn ($vendor) => ['id' => $vendor->id, 'name' => app()->isLocale('ar') ? $vendor->name_ar : $vendor->name_en])->all();
    }

    /** Fields and choices for correcting an imported row in the popup. */
    public static function editor(bool $vendor, bool $cost): array
    {
        $choices = fn ($entries) => $entries->map(fn ($entry) => ['id' => (string) $entry->id, 'name' => $entry->catalogText('name')])->values()->all();
        $categories = CatalogCategory::where('active', true)->orderBy('id')->get();

        return [
            'labels' => Arr::only(__('order-import'), ['session_expired', 'issues', 'select_row', 'select_all', 'selected', 'delete_selected', 'clear_selection', 'cells_to_fix',
                'next_error', 'replace_file', 'valid_rows', 'error_cells', 'total_rows', 'search', 'filter_all', 'filter_valid', 'filter_invalid', 'row', 'status', 'valid', 'invalid',
                'remove_row', 'validating', 'per_page', 'previous', 'next', 'results', 'no_matches']),
            'fields' => array_values(array_diff(CatalogueWorkbook::columns('new', $vendor), $cost ? [] : ['vendor_cost'])),
            'categories' => $choices($categories->whereNull('parent_id')),
            'subcategories' => $categories->whereNotNull('parent_id')->map(fn ($entry) => [
                'id' => (string) $entry->id, 'parent' => (string) $entry->parent_id, 'name' => $entry->catalogText('name'),
            ])->values()->all(),
            'brands' => $choices(CatalogBrand::where('active', true)->orderBy('id')->get()),
            'units' => $choices(CatalogUnit::where('active', true)->orderBy('id')->get()),
        ];
    }

    /** Saves corrected values on a new-product row and checks that row again. */
    public function correctRow(ProductImportBatch $batch, ProductImportRow $row, array $values): void
    {
        $this->withActor($batch, function (User $actor, ?Vendor $vendor) use ($batch, $row, $values) {
            $input = array_filter([...$row->input, ...$values], fn ($value) => $value !== null && $value !== '');
            if ($batch->target_vendor_id) {
                // The vendor chosen in the popup applies, whatever an older template says.
                unset($input['vendor_id']);
            }
            $comparison = $errors = [];
            try {
                $data = $this->validateRow($input, $batch, $actor, $vendor);
                $keys = $this->identityKeys($data, $vendor);
                foreach ($batch->rows()->whereKeyNot($row->id)->whereIn('status', ['valid', 'applied'])->get() as $other) {
                    $values = $batch->target_vendor_id ? ['vendor_id' => $batch->target_vendor_id] + $other->input : $other->input;
                    if ($same = array_intersect($keys, $this->identityKeys($values, $vendor))) {
                        throw ValidationException::withMessages([strtok(reset($same), ':') => __('product-workflow.duplicate_row')]);
                    }
                }
                $comparison = $this->compare(null, $data, $vendor);
            } catch (ValidationException $exception) {
                $errors = $exception->errors();
            }
            $row->update(['input' => $input, 'comparison' => $comparison, 'errors' => $errors, 'status' => $errors ? 'invalid' : 'valid']);
        });
    }

    /** Checks the rows that repeated another row's SKU or barcode again, after that row was corrected or removed. */
    public function recheckDuplicates(ProductImportBatch $batch, ?int $except = null): array
    {
        $messages = [__('product-workflow.duplicate_row', locale: 'en'), __('product-workflow.duplicate_row', locale: 'ar')];
        $rows = $batch->kind !== 'new' ? collect() : $batch->rows()->where('status', 'invalid')->when($except, fn ($query) => $query->whereKeyNot($except))
            ->orderBy('number')->get()->filter(fn ($row) => array_intersect($messages, Arr::flatten($row->errors)));
        $rows->each(fn ($row) => $this->correctRow($batch, $row, []));

        return $rows->map(fn ($row) => $row->only(['id', 'status', 'errors']))->values()->all();
    }

    /** Brings an import's counts and status in line with its rows after some were corrected or removed. */
    public function recount(ProductImportBatch $batch): void
    {
        $counts = $batch->rows()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (string $status) => (int) ($counts[$status] ?? 0);
        $total = (int) $counts->sum();
        $status = match (true) {
            $total === 0 => 'cancelled',
            $count('valid') > 0 => 'ready',
            $count('applied') > 0 => $count('invalid') ? 'partial' : 'completed',
            default => $batch->finished_at && $batch->status === 'failed' ? 'failed' : 'validation_failed',
        };
        $batch->update([
            'total' => $total, 'failed' => $count('invalid'), 'skipped' => $count('skipped'), 'status' => $status,
            'finished_at' => in_array($status, ['ready', 'validation_failed'], true) ? null : ($batch->finished_at ?? now()),
        ]);
    }

    public function withActor(ProductImportBatch $batch, callable $work): mixed
    {
        $user = User::findOrFail($batch->uploaded_by);
        abort_unless($user->is_active, 403);
        $previous = getPermissionsTeamId();
        try {
            $vendor = null;
            if ($batch->vendor_id) {
                $vendor = $user->vendor ?? $user->vendorMembership?->vendor;
                abort_unless($vendor && $vendor->id === $batch->vendor_id && $vendor->status === 'active'
                    && ! $vendor->portal_setup_pending && $vendor->account?->is_active
                    && ($vendor->user_id === $user->id || $user->vendorMembership?->role === 'admin'), 403);
            } else {
                setPermissionsTeamId(PlatformAccess::TEAM_ID);
                abort_unless($user->can('admin.access') && $user->can('catalog.products.view')
                    && $user->can($batch->kind === 'new' ? 'catalogue.import' : 'catalogue.bulk-update')
                    && $user->can($batch->kind === 'new' ? 'catalog.products.create' : 'catalog.products.edit'), 403);
            }

            return $work($user, $vendor);
        } finally {
            setPermissionsTeamId($previous);
        }
    }

    public function validateFile(ProductImportBatch $batch): void
    {
        $this->withActor($batch, function (User $actor, ?Vendor $vendor) use ($batch) {
            $batch->rows()->delete();
            $batch->update(['status' => 'validating', 'processing_error' => null]);
            $seen = [];
            $total = $failed = $skipped = 0;
            $chunk = [];
            try {
                $path = Storage::disk('local')->path($batch->file_path);
                foreach (CatalogueWorkbook::rows($path, $batch->kind, $vendor !== null) as $number => [$input, $errors]) {
                    $product = null;
                    $comparison = [];
                    try {
                        if (! $errors) {
                            $data = $this->validateRow($input, $batch, $actor, $vendor);
                            $product = $batch->kind === 'new' ? null : $this->match($data, $vendor);
                            $key = $product ? ['product:'.$product->id] : $this->identityKeys($data, $vendor);
                            foreach ($key as $identity) {
                                if (isset($seen[$identity])) {
                                    throw ValidationException::withMessages([$product ? '_row' : strtok($identity, ':') => __('product-workflow.duplicate_row')]);
                                }
                            }
                            $changes = $product ? Arr::except($data, [...CatalogueWorkbook::IDENTIFIERS, 'vendor_id']) : $data;
                            $comparison = $this->compare($product, $changes, $vendor);
                            foreach ($key as $identity) {
                                $seen[$identity] = true;
                            }
                        }
                    } catch (ValidationException $exception) {
                        $errors = $exception->errors();
                    }
                    $status = $errors ? 'invalid' : ($product && ! collect($comparison)->contains(fn ($change) => $change['action'] !== 'unchanged') ? 'skipped' : 'valid');
                    $failed += (int) ($status === 'invalid');
                    $skipped += (int) ($status === 'skipped');
                    $total++;
                    $chunk[] = [
                        'batch_id' => $batch->id, 'number' => $number, 'status' => $status, 'product_id' => $product?->id,
                        'input' => json_encode($input, JSON_THROW_ON_ERROR), 'comparison' => json_encode($comparison, JSON_THROW_ON_ERROR),
                        'errors' => json_encode($errors, JSON_THROW_ON_ERROR),
                    ];
                    if (count($chunk) >= 100) {
                        DB::table('product_import_rows')->insert($chunk);
                        $chunk = [];
                        $batch->update(compact('total', 'failed', 'skipped'));
                    }
                }
                if ($chunk) {
                    DB::table('product_import_rows')->insert($chunk);
                }
                $batch->update([...compact('total', 'failed', 'skipped'), 'status' => $failed + $skipped === $total ? 'validation_failed' : 'ready']);
            } catch (ValidationException $exception) {
                $batch->rows()->delete();
                $batch->update([
                    'total' => 0, 'failed' => 0, 'skipped' => 0, 'status' => 'validation_failed',
                    'processing_error' => collect($exception->errors())->flatten()->first(), 'finished_at' => now(),
                ]);
            }
        });
    }

    public function process(ProductImportBatch $batch): void
    {
        $this->withActor($batch, function (User $actor, ?Vendor $vendor) use ($batch) {
            $batch->update(['status' => 'processing', 'started_at' => $batch->started_at ?? now()]);
            if ($batch->mode === 'atomic') {
                $current = null;
                try {
                    DB::transaction(function () use ($batch, $actor, $vendor, &$current) {
                        CatalogRules::lock();
                        foreach ($batch->rows()->where('status', 'valid')->orderBy('id')->get() as $row) {
                            $current = $row;
                            $this->applyRow($batch, $row, $actor, $vendor);
                        }
                        $this->finish($batch);
                    });
                } catch (ValidationException $exception) {
                    if ($current) {
                        $current->update(['status' => 'invalid', 'errors' => $exception->errors()]);
                    }
                    $batch->update(['status' => 'failed', 'finished_at' => now(), 'failed' => $batch->rows()->where('status', 'invalid')->count()]);
                }
                return;
            }

            $rows = $batch->rows()->where('status', 'valid')->orderBy('id')->limit(50)->get();
            foreach ($rows as $row) {
                try {
                    DB::transaction(function () use ($batch, $row, $actor, $vendor) {
                        CatalogRules::lock();
                        $this->applyRow($batch, $row, $actor, $vendor);
                    }, 3);
                } catch (ValidationException $exception) {
                    $row->update(['status' => 'invalid', 'errors' => $exception->errors()]);
                }
            }
            if ($batch->rows()->where('status', 'valid')->exists()) {
                $this->progress($batch);
            } else {
                $this->finish($batch);
            }
        });
    }

    private function validateRow(array $input, ProductImportBatch $batch, User $actor, ?Vendor $vendor): array
    {
        $new = $batch->kind === 'new';
        foreach ($input as $field => &$value) {
            if ($value === '#CLEAR' && ! $new && in_array($field, ['vendor_cost', 'stock_quantity'], true)) {
                $value = null;
            }
            if ($field === 'available' && $value !== null) {
                $value = match (mb_strtolower($value)) {
                    'available', 'متاح' => '1', 'unavailable', 'غير متاح' => '0', default => $value,
                };
            }
        }
        unset($value);
        if ($new) {
            // New products are available unless an older template says 0; a stock count typed there also means available.
            $available = $input['available'] ?? '1';
            $input['available'] = preg_match('/\A0*[1-9][0-9]*\z/', $available) ? '1' : $available;
        }
        if ($new && $batch->target_vendor_id) {
            if (isset($input['vendor_id']) && $input['vendor_id'] !== (string) $batch->target_vendor_id) {
                throw ValidationException::withMessages(['vendor_id' => __('product-workflow.import_vendor_mismatch')]);
            }
            $input['vendor_id'] = (string) $batch->target_vendor_id;
        }
        $rules = ProductInput::rules($vendor !== null);
        if (! $new) {
            foreach (CatalogueWorkbook::IDENTIFIERS as $field) {
                $rules[$field] = $field === 'barcode'
                    ? ['bail', 'sometimes', 'required', 'string', 'max:64', ProductInput::barcodeRule()]
                    : 'sometimes|required|string|max:100';
            }
        }
        $rules['operational_status'] = $vendor ? 'prohibited' : ['sometimes', 'required', Rule::in(ProductWorkflow::OPERATIONS)];
        $data = Validator::make($input, $rules, [
            'primary_category_id.exists' => __('product-workflow.import_unknown_id'),
            'subcategory_id.exists' => __('product-workflow.import_unknown_id'),
            'brand_id.exists' => __('product-workflow.import_unknown_id'),
            'unit_id.exists' => __('product-workflow.import_unknown_id'),
            'price.regex' => __('product-workflow.import_invalid_amount'),
            'vendor_cost.regex' => __('product-workflow.import_invalid_amount'),
        ])->validate();
        if (in_array('#CLEAR', $data, true)) {
            throw ValidationException::withMessages(['_row' => __('product-workflow.invalid_clear')]);
        }

        if (! $vendor) {
            foreach (['price' => 'catalogue.selling-price', 'vendor_cost' => 'catalogue.vendor-cost', 'stock_quantity' => 'catalogue.stock',
                'available' => 'catalogue.stock', 'operational_status' => 'catalogue.suspend'] as $field => $permission) {
                if (array_key_exists($field, $data) && ! $actor->can($permission)) {
                    throw ValidationException::withMessages([$field => __('product-workflow.unauthorized_field')]);
                }
            }
        }

        return $data;
    }

    private function match(array $data, ?Vendor $vendor): Product
    {
        $product = null;
        foreach (CatalogueWorkbook::IDENTIFIERS as $field) {
            if (! isset($data[$field])) {
                continue;
            }
            $vendorId = $vendor?->id ?? $data['vendor_id'] ?? null;
            if ($field === 'vendor_sku' && ! $vendorId) {
                throw ValidationException::withMessages(['vendor_id' => __('product-workflow.vendor_identifier_required')]);
            }
            $match = Product::where($field, $data[$field])->when($vendorId, fn ($query) => $query->where('vendor_id', $vendorId))->first();
            if (! $match || ($product && $product->id !== $match->id)) {
                throw ValidationException::withMessages([$field => __('product-workflow.product_match_error')]);
            }
            $product = $match;
        }

        return $product ?? throw ValidationException::withMessages(['_row' => __('product-workflow.identifier_required')]);
    }

    private function identityKeys(array $data, ?Vendor $vendor): array
    {
        $keys = [];
        foreach (CatalogueWorkbook::IDENTIFIERS as $field) {
            if (filled($data[$field] ?? null)) {
                $scope = $field === 'vendor_sku' ? ($vendor?->id ?? $data['vendor_id'] ?? 0).':' : '';
                $keys[] = $field.':'.$scope.mb_strtolower($data[$field]);
            }
        }
        return $keys;
    }

    private function compare(?Product $product, array $changes, ?Vendor $vendor): array
    {
        $comparison = $this->workflow->preview($product, Arr::except($changes, 'operational_status'), $vendor?->id);
        if (isset($changes['operational_status'])) {
            $old = $product->operational_status;
            $new = $changes['operational_status'];
            $comparison['operational_status'] = ['old' => $old, 'new' => $new, 'action' => $old === $new ? 'unchanged' : 'immediate'];
        }
        return $comparison;
    }

    private function applyRow(ProductImportBatch $batch, ProductImportRow $row, User $actor, ?Vendor $vendor): void
    {
        $row = ProductImportRow::lockForUpdate()->findOrFail($row->id);
        if ($row->status !== 'valid') {
            return;
        }
        $data = $this->validateRow($row->input, $batch, $actor, $vendor);
        $product = $batch->kind === 'new' ? null : $this->match($data, $vendor);
        $changes = $product ? Arr::except($data, [...CatalogueWorkbook::IDENTIFIERS, 'vendor_id']) : $data;
        $comparison = $this->compare($product, $changes, $vendor);
        if ($product?->id !== $row->product_id || ! $this->sameComparison($comparison, $row->comparison)) {
            throw ValidationException::withMessages(['_row' => __('product-workflow.import_conflict')]);
        }
        $status = Arr::pull($changes, 'operational_status');
        $source = $vendor ? ($product ? 'vendor_bulk' : 'vendor_import') : ($product ? 'admin_bulk' : 'admin_import');
        $saved = $vendor
            ? $this->workflow->vendorSave($vendor, $actor, $product, $changes, $product === null || $product->approval_status === 'approved', $source, $batch->id)
            : $this->workflow->adminSave($actor, $product, $changes, $source, $batch->id);
        if ($status !== null && $saved->operational_status !== $status) {
            $this->workflow->control($actor, $saved, ['operational_status' => $status]);
        }
        $requests = DB::table('product_audit_entries')->where('import_id', $batch->id)->where('product_id', $saved->id)
            ->whereNotNull('change_request_id')->distinct()->count('change_request_id');
        $row->update(['status' => 'applied', 'product_id' => $saved->id, 'created_product' => ! $product,
            'changed_product' => (bool) $product, 'created_requests' => $requests]);
    }

    private function sameComparison(array $current, array $preview): bool
    {
        if (count($current) !== count($preview)) {
            return false;
        }
        foreach ($current as $field => $change) {
            if (! isset($preview[$field])) {
                return false;
            }
            foreach ($change as $key => $value) {
                if (! array_key_exists($key, $preview[$field]) || $preview[$field][$key] !== $value) {
                    return false;
                }
            }
        }
        return true;
    }

    private function progress(ProductImportBatch $batch): void
    {
        $batch->update([
            'successful' => $batch->rows()->where('status', 'applied')->count(),
            'failed' => $batch->rows()->where('status', 'invalid')->count(),
            'created_products' => $batch->rows()->where('created_product', true)->count(),
            'updated_products' => $batch->rows()->where('changed_product', true)->count(),
            'change_requests' => $batch->rows()->sum('created_requests'),
        ]);
    }

    private function finish(ProductImportBatch $batch): void
    {
        $this->progress($batch);
        $batch->update(['status' => $batch->failed ? ($batch->successful ? 'partial' : 'failed') : 'completed', 'finished_at' => now()]);
    }
}
