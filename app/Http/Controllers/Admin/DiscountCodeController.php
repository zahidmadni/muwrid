<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\DiscountCode;
use Illuminate\Http\Request;

class DiscountCodeController extends Controller
{
    public function index()
    {
        return view('admin.discount-codes', ['codes' => DiscountCode::withCount(['payments as uses' => fn ($query) => $query->where('status', 'paid')])->latest('id')->paginate(20)]);
    }

    public function store(Request $request)
    {
        $request->merge(['code' => is_string($request->input('code')) ? DiscountCode::normalize($request->input('code')) : null]);
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/', 'unique:discount_codes,code'],
            'percent' => ['required', 'integer', 'between:1,99'],
            'max_uses' => ['nullable', 'integer', 'between:1,1000000'],
            'expires_on' => ['nullable', 'date', 'after_or_equal:today'],
        ], ['code.regex' => __('payments.code_format')], ['code' => __('payments.code'), 'percent' => __('payments.code_percent'), 'max_uses' => __('payments.code_max_uses'), 'expires_on' => __('payments.code_expires')]);
        $code = DiscountCode::create($data);
        AdminAction::record('discount_code.created', $code, 'Created a discount code.', $data);

        return back()->with('success', __('payments.code_created', ['code' => $code->code]));
    }

    public function update(Request $request, DiscountCode $code)
    {
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $code->update(['active' => (bool) $data['active']]);
        AdminAction::record('discount_code.status_changed', $code, 'Changed a discount code.', ['active' => $code->active]);

        return back()->with('success', __($code->active ? 'payments.code_turned_on' : 'payments.code_turned_off', ['code' => $code->code]));
    }
}
