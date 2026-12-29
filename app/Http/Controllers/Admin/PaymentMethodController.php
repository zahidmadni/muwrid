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
            ->each(function (PaymentMethod $method) use ($payments) {
                $driver = $payments->driver($method->code);
                $method->configured = $driver->isConfigured();
                $method->installments = array_filter(['tabby', 'tamara'], fn (string $option) => $driver->supports($option));
            })]);
    }

    public function update(Request $request, PaymentManager $payments)
    {
        $data = $request->validate(['default' => ['required', 'string', Rule::exists('payment_methods', 'code')],
            'installments' => ['array'], 'installments.*' => ['array'], 'installments.*.*' => ['boolean']]);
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

        foreach (PaymentMethod::all() as $row) {
            foreach (['tabby', 'tamara'] as $option) {
                $on = $request->input("installments.{$row->code}.{$option}");
                if ($on !== null && $payments->driver($row->code)->supports($option) && $row->$option !== (bool) $on) {
                    $row->update([$option => (bool) $on]);
                    AdminAction::record('payment_method.installments_changed', $row, 'Changed an installment option.', ['option' => $option, 'on' => (bool) $on]);
                }
            }
        }

        return back()->with('success', __('payments.default_saved', ['name' => $method->name()]));
    }
}
