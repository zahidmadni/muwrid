<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ShippingCompanyResource;
use App\Models\ShippingCompany;
use App\Services\WarehousingDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShippingCompanyController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        if (! $request->expectsJson()) {
            return $this->workspace();
        }

        $records = WarehousingDirectory::paginate($request, ShippingCompany::query(), [
            'name' => 'shipping_companies.name_en',
            'name_ar' => 'shipping_companies.name_ar',
            'code' => 'shipping_companies.code',
            'tracking_url' => 'shipping_companies.tracking_url',
        ], []);

        return ShippingCompanyResource::collection($records);
    }

    public function create(): View
    {
        return $this->workspace(new ShippingCompany(['active' => true]));
    }

    public function edit(ShippingCompany $company): View
    {
        return $this->workspace($company);
    }

    public function options(): JsonResponse
    {
        return response()->json([]);
    }

    public function store(Request $request): JsonResponse
    {
        return (new ShippingCompanyResource($this->save($request, new ShippingCompany())))->response()->setStatusCode(201);
    }

    public function update(Request $request, ShippingCompany $company): ShippingCompanyResource
    {
        return new ShippingCompanyResource($this->save($request, $company));
    }

    public function destroy(ShippingCompany $company): Response
    {
        if ($company->isInUse()) {
            throw ValidationException::withMessages(['company' => __('warehousing.shipping_company_in_use')]);
        }
        try {
            $company->delete();
        } catch (QueryException $exception) {
            if ($company->isInUse()) {
                throw ValidationException::withMessages(['company' => __('warehousing.shipping_company_in_use')]);
            }

            throw $exception;
        }

        return response()->noContent();
    }

    public function updateStatus(Request $request, ShippingCompany $company): JsonResponse
    {
        $company->update($request->validate(['active' => ['required', 'boolean']]));

        return response()->json(['data' => ['id' => $company->id, 'active' => $company->active]]);
    }

    private function workspace(?ShippingCompany $editor = null): View
    {
        return view('admin.warehousing.warehouse-index', [
            'section' => 'shipping-companies',
            'editor' => $editor ? (new ShippingCompanyResource($editor))->resolve() : null,
        ]);
    }

    private function save(Request $request, ShippingCompany $company): ShippingCompany
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', Rule::unique('shipping_companies', 'code')->ignore($company)],
            'tracking_url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\/\S+$/i'],
            'active' => ['required', 'boolean'],
        ]);

        try {
            $company->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('warehousing.duplicate_code')]);
        }

        return $company;
    }
}
