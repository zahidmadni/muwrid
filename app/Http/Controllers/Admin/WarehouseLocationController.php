<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\WarehouseLocationResource;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\WarehousingDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseLocationController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        if (! $request->expectsJson()) {
            return $this->workspace();
        }

        $query = WarehouseLocation::query()
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_locations.warehouse_id')
            ->select('warehouse_locations.*', 'warehouses.name as warehouse_name');

        $records = WarehousingDirectory::paginate($request, $query, [
            'name' => 'warehouse_locations.name',
            'code' => 'warehouse_locations.code',
            'warehouse' => 'warehouses.name',
        ], ['warehouse_id' => 'warehouses'], ['warehouses.code']);

        return WarehouseLocationResource::collection($records);
    }

    public function create(): View
    {
        return $this->workspace(new WarehouseLocation(['active' => true]));
    }

    public function edit(WarehouseLocation $location): View
    {
        return $this->workspace($location);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'warehouses' => Warehouse::orderBy('name')->orderBy('id')->get(['id', 'name as label']),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $location = $this->save($request, new WarehouseLocation());

        return $request->expectsJson()
            ? (new WarehouseLocationResource($location))->response()->setStatusCode(201)
            : to_route('admin.settings.locations.index')->with('success', __('warehousing.saved'));
    }

    public function update(Request $request, WarehouseLocation $location): WarehouseLocationResource|RedirectResponse
    {
        $this->save($request, $location);

        return $request->expectsJson()
            ? new WarehouseLocationResource($location)
            : to_route('admin.settings.locations.index')->with('success', __('warehousing.saved'));
    }

    public function destroy(Request $request, WarehouseLocation $location): Response|RedirectResponse
    {
        $location->delete();

        return $request->expectsJson()
            ? response()->noContent()
            : to_route('admin.settings.locations.index')->with('success', __('warehousing.deleted'));
    }

    public function updateStatus(Request $request, WarehouseLocation $location): JsonResponse
    {
        $location->update($request->validate(['active' => ['required', 'boolean']]));

        return response()->json(['data' => ['id' => $location->id, 'active' => $location->active]]);
    }

    private function workspace(?WarehouseLocation $editor = null): View
    {
        return view('admin.warehousing.warehouse-index', [
            'section' => 'locations',
            'editor' => $editor ? (new WarehouseLocationResource($editor))->resolve() : null,
        ]);
    }

    private function save(Request $request, WarehouseLocation $location): WarehouseLocation
    {
        $codeRule = Rule::unique('warehouse_locations', 'code')->where('warehouse_id', $request->integer('warehouse_id'));
        if ($location->exists) {
            $codeRule->ignore($location);
        }

        $data = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', $codeRule],
            'active' => ['required', 'boolean'],
        ]);

        try {
            $location->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('warehousing.duplicate_code')]);
        } catch (QueryException $exception) {
            if (! Warehouse::whereKey($data['warehouse_id'])->exists()) {
                throw ValidationException::withMessages(['warehouse_id' => __('warehousing.warehouse_missing')]);
            }

            throw $exception;
        }

        return $location;
    }
}
