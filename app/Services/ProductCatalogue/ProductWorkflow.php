<?php

namespace App\Services\ProductCatalogue;

use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Models\ProductApprovalSetting;
use App\Models\ProductChangeRequest;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\CatalogueDecision;
use App\Services\CatalogRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProductWorkflow
{
    public const APPROVALS = ['draft', 'pending', 'changes_requested', 'approved', 'rejected'];
    public const OPERATIONS = ['active', 'suspended', 'inactive'];

    public static function snapshot(Product $product): array
    {
        $values = [];
        foreach (array_keys(ProductInput::rules(false)) as $field) {
            if (str_contains($field, '.')) {
                continue;
            }
            $values[$field] = match (true) {
                in_array($field, ProductInput::TEXT, true) => self::translation($product, $field),
                $field === 'tags' => ProductTags::of($product),
                default => $product->getAttribute($field),
            };
        }

        return $values;
    }

    private static function translation(Product $product, string $field): ?string
    {
        [$attribute, $language] = explode('_', $field);

        return $product->translations[$language][$attribute]
            ?? ($language === config('localization.default') ? $product->getAttribute($attribute) : null);
    }

    public function vendorSave(Vendor $vendor, User $actor, ?Product $product, array $input, bool $submit, string $source = 'vendor_manual', ?int $import = null, array $images = []): Product
    {
        return $this->write(function () use ($vendor, $actor, $product, $input, $submit, $source, $import, $images) {
            CatalogRules::lock();
            $new = $product === null;
            $product = $new ? $this->newProduct($source, $vendor->id) : Product::lockForUpdate()->findOrFail($product->id);
            abort_unless($product->vendor_id === $vendor->id, 404);
            $before = self::snapshot($product);
            if ($product->approval_status === 'pending' && $images) {
                throw ValidationException::withMessages(['gallery_ids' => __('product-workflow.pending_or_submit')]);
            }
            $input = $this->prepare($product, $actor, $input, $images, true);
            $settings = ProductApprovalSetting::current();
            $delta = array_filter($input, fn ($value, $field) => $before[$field] !== $value, ARRAY_FILTER_USE_BOTH);

            if ($product->approval_status === 'approved' || $product->approval_status === 'pending') {
                $proposed = array_filter($delta, fn ($value, $field) =>
                    ProductApprovalPolicy::requiresApproval($settings, $field, $before[$field], $value), ARRAY_FILTER_USE_BOTH);
                $committed = array_diff_key($delta, $proposed);
                if (isset($committed['variant_stock'])) {
                    $live = array_intersect_key($committed['variant_stock'], array_flip(array_column($product->variants ?? [], 'id')));
                    $proposedStock = array_diff_key($committed['variant_stock'], $live);
                    if ($proposedStock) {
                        $proposed['variant_stock'] = $proposedStock;
                    }
                    $committed['variant_stock'] = $live ?: $product->variant_stock;
                }
                if ($proposed !== []) {
                    if ($product->approval_status === 'pending' || ! $submit || $this->hasPending($product)) {
                        throw ValidationException::withMessages(['product' => __('product-workflow.pending_or_submit')]);
                    }
                    ProductInput::assertComplete($product, array_replace($before, $delta));
                    $this->assertIdentity($product, array_replace($before, $delta));
                }
                if (array_intersect(['gallery_ids', 'variants', 'barcode', 'vendor_sku'], array_keys($committed))) {
                    $this->assertIdentity($product, array_replace($before, $committed));
                }
                $this->apply($product, $committed);
                ProductAudit::record($product, $before, $committed, $actor, 'vendor', 'updated', $source, import: $import);
                if ($proposed !== []) {
                    $this->request($product, $actor, 'update', array_intersect_key($before, $proposed), $proposed, $source, $import, 'vendor');
                }

                return $product;
            }

            $combined = array_replace($before, $delta);
            ProductInput::assertComplete($product, $combined);
            $this->assertIdentity($product, $combined);
            if ($submit) {
                $product->approval_status = 'pending';
            }
            $this->apply($product, $delta);
            ProductAudit::record($product, $new ? [] : $before, $new ? self::snapshot($product) : $delta, $actor, 'vendor', $new ? 'created' : 'updated', $source, import: $import);
            if ($submit) {
                $this->request($product, $actor, 'new', [], self::snapshot($product), $source, $import, 'vendor');
            }

            return $product;
        });
    }

    public function adminSave(User $actor, ?Product $product, array $input, string $source = 'admin_manual', ?int $import = null, bool $draft = false, array $images = [], bool $requireVendor = false): Product
    {
        return $this->write(function () use ($actor, $product, $input, $source, $import, $draft, $images, $requireVendor) {
            CatalogRules::lock();
            $new = $product === null;
            $product = $new ? $this->newProduct($source) : Product::lockForUpdate()->findOrFail($product->id);
            $before = self::snapshot($product);
            $delta = $this->prepare($product, $actor, $input, $images, false);
            if ($draft && ! $new && $product->approval_status !== 'draft') {
                throw ValidationException::withMessages(['product' => __('product-editor.draft_only')]);
            }
            if (! $new && $product->vendor_id !== null && array_key_exists('vendor_id', $delta) && $product->vendor_id !== $delta['vendor_id']) {
                throw ValidationException::withMessages(['vendor_id' => __('product-workflow.vendor_immutable')]);
            }
            if ($new && blank($delta['sku'] ?? null)) {
                unset($delta['sku']);
            }
            if (! $new && array_key_exists('sku', $delta) && blank($delta['sku'])) {
                throw ValidationException::withMessages(['sku' => __('validation.required', ['attribute' => __('catalog.sku')])]);
            }
            $combined = array_replace($before, $delta);
            $product->vendor_id = $combined['vendor_id'];
            if ($requireVendor && ($new || $product->approval_status === 'draft') && ! $product->vendor_id) {
                throw ValidationException::withMessages(['vendor_id' => __('validation.required', ['attribute' => __('product-workflow.fields.vendor_id')])]);
            }
            if ($product->isDirty('vendor_id') && $product->vendor_id && ! Vendor::eligibleForCatalogue()->whereKey($product->vendor_id)->exists()) {
                throw ValidationException::withMessages(['vendor_id' => __('product-workflow.vendor_ineligible')]);
            }
            if ($draft || $new || $product->creation_source !== 'legacy') {
                ProductInput::assertComplete($product, $combined);
            } else {
                ProductInput::assertCategories($combined);
            }
            $this->assertIdentity($product, $combined);
            $wasDraft = $product->approval_status === 'draft';
            if (! $draft && ($new || $wasDraft)) {
                $settings = ProductApprovalSetting::current();
                $product->approval_status = $settings->admin_auto_approve ? 'approved' : 'pending';
                $product->active = $settings->admin_auto_approve && $settings->admin_auto_publish
                    && $actor->can('catalogue.publish') && $combined['price'] > 0 && empty($combined['variants']);
            }
            $this->apply($product, $delta);
            ProductAudit::record($product, $new ? [] : $before, $new ? self::snapshot($product) : $delta, $actor, 'admin', $new ? 'created' : 'updated', $source, import: $import);
            if (($new || $wasDraft) && $product->approval_status === 'pending') {
                $this->request($product, $actor, 'new', [], self::snapshot($product), $source, $import, 'admin');
            }

            return $product;
        });
    }

    public function review(User $actor, array $ids, string $decision, ?string $reason): void
    {
        $this->write(function () use ($actor, $ids, $decision, $reason) {
            CatalogRules::lock();
            $requests = ProductChangeRequest::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($requests->count() !== count($ids) || $requests->contains(fn ($request) => $request->status !== 'pending')) {
                throw ValidationException::withMessages(['ids' => __('product-workflow.review_conflict')]);
            }
            foreach ($requests as $request) {
                $product = Product::lockForUpdate()->findOrFail($request->product_id);
                $before = self::snapshot($product);
                if ($decision === 'approved') {
                    if ($request->kind === 'update') {
                        foreach (['price' => 'catalogue.selling-price', 'vendor_cost' => 'catalogue.vendor-cost'] as $field => $permission) {
                            if (array_key_exists($field, $request->proposed_values)) {
                                abort_unless($actor->can($permission), 403);
                            }
                        }
                        foreach ($request->existing_values as $field => $old) {
                            if ($field !== 'variant_stock' && $before[$field] !== $old) {
                                throw ValidationException::withMessages(['product' => __('product-workflow.review_conflict')]);
                            }
                        }
                        $changes = $request->proposed_values;
                        if (isset($changes['variants'])) {
                            ProductVariants::authorizeReview($actor, $before['variants'] ?? [], $changes['variants']);
                        }
                        if (isset($changes['variant_stock'])) {
                            $changes['variant_stock'] = array_replace($before['variant_stock'] ?? [], $changes['variant_stock']);
                        }
                        $combined = array_replace($before, $changes);
                        ProductInput::assertComplete($product, $combined);
                        $this->assertIdentity($product, $combined);
                        $this->apply($product, $changes);
                        ProductAudit::record($product, $before, $request->proposed_values, $actor, 'admin', 'committed', 'approval', $request->id);
                    } else {
                        foreach (Arr::except($request->proposed_values, ['stock_quantity', 'available', 'vendor_remarks', 'admin_notes', 'variant_stock', 'tags']) as $field => $submitted) {
                            if ($before[$field] !== $submitted) {
                                throw ValidationException::withMessages(['product' => __('product-workflow.review_conflict')]);
                            }
                        }
                        ProductInput::assertComplete($product, $before);
                        $this->assertIdentity($product, $before);
                    }
                }
                if ($request->kind === 'new') {
                    $previousStatus = $product->approval_status;
                    $product->update(['approval_status' => $decision, 'active' => false]);
                    ProductAudit::record($product, ['approval_status' => $previousStatus], ['approval_status' => $decision], $actor, 'admin', 'reviewed', 'approval', $request->id);
                }
                $request->update(['status' => $decision, 'reason' => $reason, 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
                ProductAudit::record($product, ['request_status' => 'pending'], ['request_status' => $decision, 'reason' => $reason], $actor, 'admin', 'reviewed', 'approval', $request->id);
                $this->notify($product, $decision, $reason, true);
            }
        });
    }

    public function control(User $actor, Product $product, array $fields): void
    {
        $this->write(function () use ($actor, $product, $fields) {
            CatalogRules::lock();
            $product = Product::lockForUpdate()->findOrFail($product->id);
            if (isset($fields['operational_status']) && $fields['operational_status'] !== 'active') {
                $fields['active'] = false;
            }
            if (($fields['active'] ?? false) && $product->variants) {
                throw ValidationException::withMessages(['active' => __('product-editor.variant_publication')]);
            }
            if (($fields['active'] ?? false) && ($product->approval_status !== 'approved' || ($fields['operational_status'] ?? $product->operational_status) !== 'active' || $product->price <= 0)) {
                throw ValidationException::withMessages(['active' => __('product-workflow.publish_approved_only')]);
            }
            if ($fields['active'] ?? false) {
                if ($product->creation_source !== 'legacy') {
                    ProductInput::assertComplete($product, self::snapshot($product));
                }
                if ($product->vendor_id && ! $product->vendor()->eligibleForCatalogue()->exists()) {
                    throw ValidationException::withMessages(['active' => __('product-workflow.vendor_ineligible')]);
                }
            }
            $before = Arr::only($product->getAttributes(), array_keys($fields));
            if (isset($before['active'])) {
                $before['active'] = (bool) $before['active'];
            }
            $product->update($fields);
            ProductAudit::record($product, $before, $fields, $actor, 'admin', 'controlled', 'admin_manual');
            if (($fields['operational_status'] ?? null) === 'suspended' && ($before['operational_status'] ?? null) !== 'suspended') {
                $this->notify($product, 'suspended', null, true);
            }
        });
    }

    private function newProduct(string $source, ?int $vendor = null): Product
    {
        return new Product([
            'vendor_id' => $vendor, 'sku' => 'MW-'.Str::ulid(), 'name' => '', 'description' => '',
            'category' => '', 'unit' => '', 'price' => 0, 'active' => false, 'available' => true,
            'approval_status' => 'draft', 'operational_status' => 'active', 'creation_source' => $source,
            'illustration' => 'paper', 'color' => '#EDF2EA', 'minimum_order' => 1, 'vat_basis_points' => 1500,
        ]);
    }

    private function apply(Product $product, array $values): void
    {
        $translations = $product->translations ?? [];
        foreach (Arr::only($values, ProductInput::TEXT) as $field => $value) {
            [$attribute, $language] = explode('_', $field);
            $translations[$language][$attribute] = $value;
            if ($language === config('localization.default')) {
                $product->{$attribute} = $value ?? '';
            }
        }
        $product->translations = $translations;
        $product->fill(Arr::except($values, [...ProductInput::TEXT, 'tags']));
        if ($product->variants) {
            $product->stock_quantity = null;
        }
        if ($product->isDirty('primary_category_id')) {
            $product->category = $product->primary_category_id ? mb_substr(CatalogCategory::find($product->primary_category_id)?->catalogText('name') ?? '', 0, 100) : '';
        }
        if ($product->isDirty('unit_id')) {
            $product->unit = $product->unit_id ? mb_substr(CatalogUnit::find($product->unit_id)?->catalogText('name') ?? '', 0, 150) : '';
        }
        $syncCategories = $product->isDirty(['primary_category_id', 'subcategory_id']);
        $product->save();
        if ($syncCategories) {
            $product->categories()->sync(array_filter([$product->primary_category_id, $product->subcategory_id]));
        }
        if (array_key_exists('tags', $values)) {
            ProductTags::save($product, $values['tags']);
        }
    }

    private function prepare(Product $product, User $actor, array $input, array $images, bool $vendor): array
    {
        if ($images) {
            if (! $product->exists) {
                $product->save();
            }
            $uploaded = array_values(ProductMedia::attach($product, $actor, $images));
            $resolve = fn ($id) => (int) $id < 0 ? ($uploaded[-(int) $id - 1] ?? 0) : $id;
            $input['gallery_ids'] = array_map($resolve, $input['gallery_ids'] ?? []);
            if (isset($input['variants'])) {
                foreach ($input['variants'] as &$row) {
                    $row['image_id'] = $resolve($row['image_id'] ?? null);
                }
                unset($row);
            }
            if (count(array_intersect($uploaded, $input['gallery_ids'])) !== count($uploaded)) {
                throw ValidationException::withMessages(['gallery_ids' => __('product-workflow.invalid_gallery')]);
            }
        }

        return ProductInput::normalize(ProductVariants::prepare($product, $input, $vendor));
    }

    private function assertIdentity(Product $product, array $values): void
    {
        $images = $values['gallery_ids'] ?? [];
        if ($images && (! $product->exists || ProductImage::where('product_id', $product->id)->whereKey($images)->count() !== count($images))) {
            throw ValidationException::withMessages(['gallery_ids' => __('product-workflow.invalid_gallery')]);
        }
        ProductVariants::assertValid($product, $values);
        foreach (['sku', 'barcode', 'vendor_sku'] as $field) {
            if (blank($values[$field] ?? null) || ($field === 'vendor_sku' && ! $product->vendor_id)) {
                continue;
            }
            $query = Product::whereKeyNot($product->id ?? 0)->where($field, $values[$field]);
            if ($field === 'vendor_sku') {
                $query->where('vendor_id', $product->vendor_id);
            }
            if ($query->exists()) {
                throw ValidationException::withMessages([$field => __('product-workflow.duplicate_identifier')]);
            }
        }
    }

    private function hasPending(Product $product): bool
    {
        return ProductChangeRequest::where('product_id', $product->id)->where('status', 'pending')->exists();
    }

    public function preview(?Product $product, array $input, ?int $vendorId): array
    {
        $new = $product === null;
        $product ??= $this->newProduct($vendorId ? 'vendor_import' : 'admin_import', $vendorId);
        $before = self::snapshot($product);
        $after = ProductInput::normalize($input);
        $combined = array_replace($before, $after);
        if ($new) {
            $product->vendor_id = $combined['vendor_id'];
        }
        if ($new || $product->approval_status === 'approved' && $product->creation_source !== 'legacy') {
            ProductInput::assertComplete($product, $combined);
        } else {
            ProductInput::assertCategories($combined);
        }
        $this->assertIdentity($product, $combined);
        $settings = ProductApprovalSetting::current();
        $comparison = [];
        foreach ($after as $field => $value) {
            // A new product's SKU is a random placeholder, so it would differ between an import's preview and its confirmation.
            $old = $new && $field === 'sku' ? null : $before[$field] ?? null;
            $approval = $vendorId && ($new || ProductApprovalPolicy::requiresApproval($settings, $field, $old, $value));
            if (! $new && $old !== $value && $approval && ($product->approval_status === 'pending' || $this->hasPending($product))) {
                throw ValidationException::withMessages([$field => __('product-workflow.pending_or_submit')]);
            }
            $comparison[$field] = ['old' => $old, 'new' => $value,
                'action' => $old === $value ? 'unchanged' : ($approval ? 'approval' : 'immediate')];
        }

        return $comparison;
    }

    private function request(Product $product, User $actor, string $kind, array $before, array $after, string $source, ?int $import, string $type): void
    {
        $request = ProductChangeRequest::create([
            'product_id' => $product->id, 'vendor_id' => $product->vendor_id, 'submitted_by' => $actor->id,
            'kind' => $kind, 'existing_values' => $before, 'proposed_values' => $after,
        ]);
        ProductAudit::record($product, $before, $after, $actor, $type, 'proposed', $source, $request->id, $import);
        $this->notify($product, 'submitted', null, false, $kind);
    }

    private function notify(Product $product, string $event, ?string $reason, bool $vendor, ?string $kind = null): void
    {
        DB::afterCommit(function () use ($product, $event, $reason, $vendor, $kind) {
            $recipients = $vendor
                ? User::where('is_active', true)->where(fn ($query) => $query
                    ->whereHas('vendor', fn ($query) => $query->whereKey($product->vendor_id))
                    ->orWhereHas('vendorMembership', fn ($query) => $query->where('vendor_id', $product->vendor_id)))
                : User::where('is_active', true)->whereHas('platformRoles', fn ($query) => $query->where(fn ($roles) => $roles
                    ->where('roles.name', 'Admin')->orWhereHas('permissions', fn ($permissions) => $permissions->where('name', 'catalogue.approve'))));

            try {
                $recipients->chunkById(100, fn ($users) => Notification::send($users, new CatalogueDecision($product->id, $product->sku, $event, $reason, $vendor, $kind)));
            } catch (\Throwable $error) {
                report($error);
            }
        });
    }

    private function write(callable $work): mixed
    {
        try {
            return DB::transaction($work, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['product' => __('product-workflow.duplicate_identifier')]);
        }
    }
}
