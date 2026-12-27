<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\PaymentMethod;
use App\Services\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentMethodController extends Controller
{
    public function index(PaymentManager $payments)
    {
        return view('admin.payment-methods', ['live' => $payments->defaultMethod() !== null, 'methods' => PaymentMethod::orderBy('id')->get()
            ->each(fn (PaymentMethod $method) => $method->configured = $payments->driver($method->code)->isConfigured())]);
    }

    public function update(Request $request, PaymentManager $payments)
    {
        $data = $request->validate(['default' => ['required', 'string', Rule::exists('payment_methods', 'code')]]);
        // A gateway without keys may be chosen in advance, but never in place of one that is taking payments.
        if ($payments->defaultMethod() && ! $payments->driver($data['default'])->isConfigured()) {
            throw ValidationException::withMessages(['default' => __('payments.needs_keys')]);
        }
        $before = PaymentMethod::defaultCode();
        $method = PaymentMethod::where('code', $data['default'])->sole();
        if ($before !== $method->code) {
            $method->makeDefault();
            AdminAction::record('payment_method.default_changed', $method, 'Changed the default payment method.', ['before' => $before, 'after' => $method->code]);
        }

        return back()->with('success', __('payments.default_saved', ['name' => $method->name()]));
    }
}
