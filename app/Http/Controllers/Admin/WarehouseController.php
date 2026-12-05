<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\WarehouseResource;
use App\Models\Warehouse;
use App\Services\WarehousingDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        if (! $request->expectsJson()) {
            return $this->workspace();
        }

        $name = app()->isLocale('ar') ? 'name_ar' : 'name_en';
        $columns = [
            'name' => 'warehouses.name',
            'code' => 'warehouses.code',
            'contact_person' => 'warehouses.contact_person',
            'email' => 'warehouses.email',
            'contact_mobile' => 'warehouses.contact_mobile',
            'address' => 'warehouses.address',
            'city' => 'cities.'.$name,
            'country' => 'countries.'.$name,
        ];
        $query = Warehouse::query()
            ->leftJoin('cities', 'cities.id', '=', 'warehouses.city_id')
            ->leftJoin('countries', 'countries.id', '=', 'warehouses.country_id')
            ->select('warehouses.*', 'cities.'.$name.' as city_name', 'countries.'.$name.' as country_name');

        $records = WarehousingDirectory::paginate($request, $query, $columns, [
            'country_id' => 'countries',
            'city_id' => 'cities',
        ], ['cities.name_en', 'cities.name_ar', 'countries.name_en', 'countries.name_ar']);

        return WarehouseResource::collection($records);
    }

    public function create(): View
    {
        return $this->workspace(new Warehouse(['active' => true]));
    }

    public function edit(Warehouse $warehouse): View
    {
        return $this->workspace($warehouse);
    }

    public function options(): JsonResponse
    {
        $name = app()->isLocale('ar') ? 'name_ar' : 'name_en';

        return response()->json([
            'countries' => DB::table('countries')->orderBy($name)->get(['id', $name.' as label']),
            'cities' => DB::table('cities')->orderBy($name)->get(['id', 'country_id', $name.' as label']),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $warehouse = $this->save($request, new Warehouse());

        return $request->expectsJson()
            ? (new WarehouseResource($warehouse))->response()->setStatusCode(201)
            : to_route('admin.settings.warehouse.index')->with('success', __('warehousing.saved'));
    }

    public function update(Request $request, Warehouse $warehouse): WarehouseResource|RedirectResponse
    {
        $this->save($request, $warehouse);

        return $request->expectsJson()
            ? new WarehouseResource($warehouse)
            : to_route('admin.settings.warehouse.index')->with('success', __('warehousing.saved'));
    }

    public function destroy(Request $request, Warehouse $warehouse): Response|RedirectResponse
    {
        try {
            $warehouse->delete();
        } catch (QueryException $exception) {
            if ($warehouse->locations()->exists()) {
                throw ValidationException::withMessages(['warehouse' => __('warehousing.warehouse_in_use')]);
            }

            throw $exception;
        }

        return $request->expectsJson()
            ? response()->noContent()
            : to_route('admin.settings.warehouse.index')->with('success', __('warehousing.deleted'));
    }

    public function updateStatus(Request $request, Warehouse $warehouse): JsonResponse|RedirectResponse
    {
        $warehouse->update($request->validate(['active' => ['required', 'boolean']]));

        return $request->expectsJson()
            ? response()->json(['data' => ['id' => $warehouse->id, 'active' => $warehouse->active]])
            : back()->with('success', __('warehousing.saved'));
    }

    private function workspace(?Warehouse $editor = null): View
    {
        return view('admin.warehousing.warehouse-index', [
            'section' => 'warehouse',
            'editor' => $editor ? (new WarehouseResource($editor))->resolve() : null,
        ]);
    }

    private function save(Request $request, Warehouse $warehouse): Warehouse
    {
        $codeRule = Rule::unique('warehouses', 'code');
        if ($warehouse->exists) {
            $codeRule->ignore($warehouse);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', $codeRule],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('country_id', $request->integer('country_id'))],
            'contact_person' => ['required', 'string', 'max:160'],
            'contact_mobile' => ['required', 'string', 'regex:/\A\+?[0-9]{7,15}\z/'],
            'email' => ['required', 'email', 'max:254'],
            'address' => ['required', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ]);

        try {
            $warehouse->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('warehousing.duplicate_code')]);
        }

        return $warehouse;
    }
}
