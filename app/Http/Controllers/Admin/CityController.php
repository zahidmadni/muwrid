<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\CityResource;
use App\Models\City;
use App\Services\WarehousingDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CityController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        if (! $request->expectsJson()) {
            return $this->workspace();
        }

        $locale = app()->isLocale('ar') ? 'ar' : 'en';
        $query = City::query()
            ->join('countries', 'countries.id', '=', 'cities.country_id')
            ->select('cities.*', 'countries.name_'.$locale.' as country_name');

        $records = WarehousingDirectory::paginate($request, $query, [
            'name' => 'cities.name_en',
            'name_ar' => 'cities.name_ar',
            'code' => 'cities.code',
            'country' => 'countries.name_'.$locale,
            'region' => 'cities.region_'.$locale,
        ], ['country_id' => 'countries'], ['countries.name_en', 'countries.name_ar', 'cities.region_en', 'cities.region_ar']);

        return CityResource::collection($records);
    }

    public function create(): View
    {
        return $this->workspace(new City(['active' => true]));
    }

    public function edit(City $city): View
    {
        return $this->workspace($city);
    }

    public function options(): JsonResponse
    {
        $name = app()->isLocale('ar') ? 'name_ar' : 'name_en';

        return response()->json(['countries' => DB::table('countries')->orderBy($name)->get(['id', $name.' as label'])]);
    }

    public function store(Request $request): JsonResponse
    {
        return (new CityResource($this->save($request, new City())))->response()->setStatusCode(201);
    }

    public function update(Request $request, City $city): CityResource
    {
        return new CityResource($this->save($request, $city));
    }

    public function destroy(City $city): Response
    {
        try {
            $city->delete();
        } catch (QueryException $exception) {
            if ($city->isInUse()) {
                throw ValidationException::withMessages(['city' => __('warehousing.city_in_use')]);
            }

            throw $exception;
        }

        return response()->noContent();
    }

    public function updateStatus(Request $request, City $city): JsonResponse
    {
        $city->update($request->validate(['active' => ['required', 'boolean']]));

        return response()->json(['data' => ['id' => $city->id, 'active' => $city->active]]);
    }

    private function workspace(?City $editor = null): View
    {
        return view('admin.warehousing.warehouse-index', [
            'section' => 'cities',
            'editor' => $editor ? (new CityResource($editor))->resolve() : null,
        ]);
    }

    private function save(Request $request, City $city): City
    {
        $codeRule = Rule::unique('cities', 'code')->where('country_id', $request->integer('country_id'));
        if ($city->exists) {
            $codeRule->ignore($city);
        }

        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', $codeRule],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'region_en' => ['nullable', 'string', 'max:255'],
            'region_ar' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ]);

        try {
            return DB::transaction(function () use ($city, $data) {
                if ($city->exists) {
                    $city = City::whereKey($city->id)->lockForUpdate()->firstOrFail();
                    if ((int) $city->country_id !== (int) $data['country_id'] && $city->isInUse()) {
                        throw ValidationException::withMessages(['country_id' => __('warehousing.city_country_in_use')]);
                    }
                }

                $city->fill($data)->save();

                return $city;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('warehousing.duplicate_code')]);
        }
    }
}
