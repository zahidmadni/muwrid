<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCatalogEntry;
use App\Http\Resources\Admin\CatalogEntryResource;
use App\Models\AdminAction;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Services\UploadStorage;
use App\Services\CatalogRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogEntryController extends Controller
{
    public function index(Request $request)
    {
        $kind = $request->route('kind');
        if (! $request->expectsJson()) {
            return CatalogPage::render($kind);
        }

        $filters = $request->validate([
            'q' => 'nullable|string|max:200', 'active' => 'nullable|boolean',
            'sort' => ['nullable', Rule::in(['order', 'newest', 'name'])], 'page' => 'nullable|integer|min:1',
        ]);
        $model = $this->model($kind);


        $constrain = static function (Builder $query) use ($filters) {
            $query->when(isset($filters['q']), fn ($query) => $query->matchingCatalogText($filters['q']));
            if (isset($filters['active'])) {
                $query->where('active', $filters['active']);
            }
        };
        $query = $model->newQuery()->withCount('products');
        if ($model instanceof CatalogCategory) {
            $filtering = ($filters['q'] ?? '') !== '' || isset($filters['active']);
            $query->whereNull('parent_id')->with([
                'children' => fn ($query) => $query->withCount('products')->when($filtering, fn ($children) => $children->where(fn ($branch) => $branch->where($constrain)->orWhereHas('children', $constrain))),
                'children.children' => fn ($query) => $query->withCount('products')
                    ->when($filtering, fn ($children) => $children->where($constrain)),
            ]);
            if ($filtering) {
                $query->where(fn ($query) => $query->where($constrain)
                    ->orWhereHas('children', $constrain)->orWhereHas('children.children', $constrain));
            }
        } else {
            $constrain($query);
        }

        match ($filters['sort'] ?? 'order') {
            'newest' => $query->orderByDesc('id'),
            'name' => $query->orderByCatalogName(),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };

        $results = CatalogEntryResource::collection($query->paginate(10)->withQueryString());
        $counts = $model->newQuery()
            ->when(isset($filters['q']), fn ($query) => $query->matchingCatalogText($filters['q']))
            ->select('active')->selectRaw('COUNT(*) as total')->groupBy('active')->pluck('total', 'active');
        $results->additional(['status_counts' => [
            'active' => (int) ($counts[1] ?? 0),
            'inactive' => (int) ($counts[0] ?? 0),
            'all' => (int) $counts->sum(),
        ]]);

        return $results;
    }

    public function options(Request $request)
    {
        $kind = $request->route('kind');
        $filters = $request->validate(['q' => 'nullable|string|max:200', 'page' => 'nullable|integer|min:1', 'parent' => 'nullable|boolean', 'exclude' => 'nullable|integer|min:1']);
        $model = $this->model($kind);
        $query = $model->newQuery()->when(isset($filters['q']), fn ($query) => $query->matchingCatalogText($filters['q']));
        if ($model instanceof CatalogCategory) {
            $query->with('parent.parent');
            if ($request->boolean('parent')) {
                $entry = isset($filters['exclude']) ? CatalogCategory::find($filters['exclude']) : null;
                if ($entry?->children()->whereHas('children')->exists()) {
                    $query->whereRaw('1 = 0');
                } elseif ($entry?->children()->exists()) {
                    $query->whereNull('parent_id');
                } else {
                    $query->where(fn ($query) => $query->whereNull('parent_id')
                        ->orWhereHas('parent', fn ($parent) => $parent->whereNull('parent_id')));
                }
                if ($entry) {
                    $query->whereKeyNot($entry->id)
                        ->where(fn ($query) => $query->whereNull('parent_id')->orWhere('parent_id', '!=', $entry->id));
                }
            }
        }

        return $query->orderBy('sort_order')->orderBy('id')->paginate(20)->through(function ($entry) {
            $name = $entry->catalogText('name');
            if ($entry instanceof CatalogCategory) {
                for ($parent = $entry->parent; $parent; $parent = $parent->parent) {
                    $name = $parent->catalogText('name').' / '.$name;
                }
            }

            return ['id' => $entry->id, 'name' => $name];
        });
    }

    public function create(Request $request)
    {
        $kind = $request->route('kind');
        return CatalogPage::render($kind, 'create');
    }

    public function edit(Request $request)
    {
        $kind = $request->route('kind');
        $entry = $this->model($kind)->findOrFail($request->route('entry'));
        $data = (new CatalogEntryResource($entry))->resolve();
        if ($entry instanceof CatalogCategory && $entry->parent) {
            $data['parentChoice'] = ['id' => $entry->parent->id, 'name' => $entry->parent->catalogText('name')];
        }

        return CatalogPage::render($kind, 'edit', $data);
    }

    public function show(Request $request)
    {
        $kind = $request->route('kind');
        return new CatalogEntryResource($this->model($kind)->findOrFail($request->route('entry')));
    }

    public function save(SaveCatalogEntry $request)
    {
        $kind = $request->route('kind');
        $id = $request->route('entry');
        $data = $request->safe()->except(['image', 'remove_image']);
        $image = UploadStorage::storePublic($request->file('image'), 'catalog/'.$kind);
        try {
            [$entry, $previous] = DB::transaction(function () use ($kind, $id, $data, $image, $request) {
                CatalogRules::lock();
                $entry = $this->model($kind);
                if ($id) {
                    $entry = $entry->newQuery()->findOrFail($id);
                }
                $previous = $entry->image_path;
                $data['translations'] = CatalogRules::validateSlugs($entry, $data['translations']);
                if ($entry instanceof CatalogCategory) {
                    $this->validateParent($entry, (int) ($data['parent_id'] ?? 0));
                    $data['parent_id'] = $data['parent_id'] ?? null;
                }
                if ($image || $request->boolean('remove_image')) {
                    $data['image_path'] = $image;
                }
                $entry->fill($data)->save();
                AdminAction::record("catalog.{$kind}.".($id ? 'updated' : 'created'), $entry, $entry->catalogText('name'));

                return [$entry, $previous];
            });
        } catch (\Throwable $exception) {
            UploadStorage::delete($image);
            throw $exception;
        }
        if ($entry->image_path !== $previous) {
            UploadStorage::delete($previous);
        }

        if ($kind === 'brands' && $request->boolean('return_to_directory') && Gate::allows('catalog.brands.view')) {
            $request->session()->flash('catalog_brand_saved', true);
        }

        return (new CatalogEntryResource($entry))->response()->setStatusCode($id ? 200 : 201);
    }

    public function destroy(Request $request)
    {
        $kind = $request->route('kind');
        DB::transaction(function () use ($kind, $request) {
            CatalogRules::lock();
            $entry = $this->model($kind)->findOrFail($request->route('entry'));
            if ($entry->products()->exists() || ($entry instanceof CatalogCategory && $entry->children()->exists())) {
                throw ValidationException::withMessages(['record' => __("catalog.{$kind}_in_use")]);
            }
            AdminAction::record("catalog.{$kind}.deleted", $entry, $entry->catalogText('name'));
            $entry->delete();

        });


        return response()->noContent();
    }

    private function model(string $kind): CatalogCategory|CatalogBrand|CatalogUnit
    {
        return match ($kind) {
            'categories' => new CatalogCategory,
            'brands' => new CatalogBrand,
            'units' => new CatalogUnit,
        };
    }

    private function validateParent(CatalogCategory $entry, int $parentId): void
    {
        $depth = 1;
        while ($parentId) {
            if ($parentId === $entry->getKey()) {
                throw ValidationException::withMessages(['parent_id' => __('catalog.category_cycle')]);
            }
            if (++$depth > 3) {
                throw ValidationException::withMessages(['parent_id' => __('catalog.category_depth')]);
            }
            $parent = CatalogCategory::find($parentId);
            if (! $parent) {
                throw ValidationException::withMessages(['parent_id' => __('catalog.relationship_missing')]);
            }
            $parentId = (int) $parent->parent_id;
        }
        if ($entry->exists && (($depth === 3 && $entry->children()->exists())
            || ($depth === 2 && $entry->children()->whereHas('children')->exists()))) {
            throw ValidationException::withMessages(['parent_id' => __('catalog.category_depth')]);
        }
    }
}
