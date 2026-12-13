<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\OrderItem;
use App\Models\Vendor;
use App\Services\VendorPerformance;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendorPerformanceController extends Controller
{
    public function settings(Request $request, Vendor $vendor)
    {
        $rules = [
            'response_hours' => 'required|integer|min:1|max:8760',
            'preparation_hours' => 'required|integer|min:1|max:8760',
            'weights' => 'required|array:'.implode(',', array_keys(VendorPerformance::WEIGHTS)),
        ];
        foreach (VendorPerformance::WEIGHTS as $key => $default) {
            $rules['weights.'.$key] = 'required|integer|between:0,100';
        }
        $data = $request->validate($rules);
        $data['response_hours'] = (int) $data['response_hours'];
        $data['preparation_hours'] = (int) $data['preparation_hours'];
        $data['weights'] = array_map('intval', $data['weights']);
        if (array_sum($data['weights']) !== 100) {
            throw ValidationException::withMessages(['weights' => __('performance.sum_error')]);
        }
        DB::transaction(function () use ($vendor, $data) {
            $vendor->performance_settings = $data;
            $vendor->save();
            AdminAction::record('vendor.performance_settings', $vendor, 'Updated KPI weights and targets', $data);
        });

        return back()->with('success', __('performance.saved'));
    }

    public function review(Request $request, Vendor $vendor)
    {
        $data = $request->validate([
            'procurement_id' => 'required|integer',
            'accepted_at' => 'nullable|date_format:Y-m-d\TH:i|required_with:ready_at,accepted',
            'ready_at' => 'nullable|date_format:Y-m-d\TH:i|after_or_equal:accepted_at',
            'accepted' => 'nullable|integer|min:1|max:1000000000|required_with:fulfilled',
            'fulfilled' => 'nullable|integer|min:0|lte:accepted',
            'received' => 'nullable|integer|min:1|max:1000000000|required_with:correct,rejected',
            'correct' => 'nullable|integer|min:0|lte:received',
            'rejected' => 'nullable|integer|min:0|lte:received',
            'issues' => 'nullable|integer|min:0|max:1000000|required_with:resolved',
            'resolved' => 'nullable|integer|min:0|lte:issues|required_with:issues',
        ]);
        DB::transaction(function () use ($vendor, $data) {
            $task = VendorPerformance::eligible($vendor)->lockForUpdate()->findOrFail($data['procurement_id']);
            unset($data['procurement_id']);
            $data = array_filter($data, fn ($v) => $v !== null);
            foreach (['accepted_at', 'ready_at'] as $field) {
                if (! isset($data[$field])) {
                    continue;
                }
                $at = CarbonImmutable::parse($data[$field], config('procurement.timezone'))->utc();
                if ($at->lt($task->created_at->copy()->startOfMinute()) || $at->isFuture()) {
                    throw ValidationException::withMessages([$field => __('performance.time_error')]);
                }
                $data[$field] = $at->toIso8601String();
            }
            if (in_array($task->fulfillment_status, ['ready_for_pickup', 'delivered', 'received'], true) && $ready = $task->pickups()->latest('id')->first()) {
                unset($data['ready_at']);
                if (isset($data['accepted_at']) && $ready->created_at->lt(CarbonImmutable::parse($data['accepted_at']))) {
                    throw ValidationException::withMessages(['accepted_at' => __('performance.time_error')]);
                }
            }
            if (isset($data['accepted']) && $data['accepted'] > OrderItem::forVendor($vendor)->where('order_id', $task->order_id)->sum('quantity')) {
                throw ValidationException::withMessages(['accepted' => __('performance.quantity_error')]);
            }
            // Keep units returned through vendor returns; the form doesn't edit them.
            $task->performance_review = $data + array_intersect_key($task->performance_review ?? [], ['returned' => true]);
            $task->save();
            AdminAction::record('vendor.performance_review', $task, 'Recorded procurement results', $data);
        });

        return back()->with('success',__('performance.saved'));
    }
}
