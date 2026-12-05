<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Services\CatalogRules;
use App\Services\ProductCatalogue\ProductAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogStatusController extends Controller
{
    public function __invoke(Request $request)
    {
        $kind = $request->route('kind');
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:50',
            'ids.*' => 'required|integer|distinct|min:1',
            'active' => 'required|boolean',
        ], [], ['ids' => __('catalog.selection'), 'ids.*' => __('catalog.selection'), 'active' => __('catalog.active')]);
        if ($kind === 'products') {
            abort_unless($request->user()->can('catalogue.publish'), 403);
        }

        DB::transaction(function () use ($kind, $data, $request) {
            CatalogRules::lock();
            $model = match ($kind) {
                'brands' => CatalogBrand::class,
                'categories' => CatalogCategory::class,
                'units' => CatalogUnit::class,
                'products' => Product::class,
            };
            $records = $model::whereKey($data['ids'])->get();
            if ($records->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['ids' => __('catalog.relationship_missing')]);
            }
            foreach ($records as $record) {
                if ($kind === 'products' && ($record->vendor_id !== null || $record->creation_source !== 'legacy')) {
                    throw ValidationException::withMessages(['active' => __('product-workflow.use_workflow_editor')]);
                }
                $previous = $record->active;
                $record->active = $data['active'];
                if ($record->isDirty('active')) {
                    $record->save();
                    if ($kind === 'products') {
                        ProductAudit::record($record, ['active' => $previous], ['active' => $record->active], $request->user(), 'admin', 'controlled', 'admin_manual');
                    }
                    AdminAction::record('catalog.'.$kind.'.status_changed', $record, $record->catalogText('name'), ['active' => $record->active]);
                }
            }
        });

        return response()->noContent();
    }
}
