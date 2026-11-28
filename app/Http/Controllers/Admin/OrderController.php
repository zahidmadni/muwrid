<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('company', 'user')->latest();
        if ($request->filled('q')) {
            $query->where('number', 'like', '%'.$request->string('q').'%');
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('admin.orders.index', ['orders' => $query->paginate(15)->withQueryString(), 'companies' => Company::orderBy('name')->get(['id', 'name']), 'statuses' => array_keys(Order::TRANSITIONS)]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('company', 'user', 'items')]);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::TRANSITIONS))]]);
        DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($data['status'], $locked->nextStatuses(), true)) {
                throw ValidationException::withMessages(['status' => __('This status transition is no longer available. Refresh the order and try again.')]);
            }
            $before = $locked->status;
            $locked->update(['status' => $data['status']]);
            AdminAction::record('order.status_updated', $locked, 'Order '.$locked->number.' changed from '.$before.' to '.$locked->status.'.', ['before' => $before, 'after' => $locked->status]);
        });

        return back()->with('success', __('Order status updated.'));
    }
}
