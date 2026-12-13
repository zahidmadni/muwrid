<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Services\VendorPerformance;
use App\Services\VendorRankings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendorRankingController extends Controller
{
    public function index(Request $request, VendorRankings $rankings)
    {
        $days = in_array($request->integer('days'), [30, 90], true) ? $request->integer('days') : 0;

        return view('admin.vendors.rankings', [
            'days' => $days,
            'rows' => $rankings->rank($days),
            'settings' => VendorPerformance::globalSettings(),
        ]);
    }

    public function settings(Request $request)
    {
        $rules = [
            'response_hours' => 'required|integer|min:1|max:8760',
            'preparation_hours' => 'required|integer|min:1|max:8760',
            'weights' => 'required|array:'.implode(',', array_keys(VendorPerformance::WEIGHTS)),
            'thresholds' => 'required|array:excellent,good,at_risk',
            'thresholds.excellent' => 'required|integer|between:1,100|gt:thresholds.good',
            'thresholds.good' => 'required|integer|between:1,100|gte:thresholds.at_risk',
            'thresholds.at_risk' => 'required|integer|between:0,100',
        ];
        foreach (array_keys(VendorPerformance::WEIGHTS) as $key) {
            $rules['weights.'.$key] = 'required|integer|between:0,100';
        }
        $data = $request->validateWithBag('rankingSettings', $rules);
        $data['weights'] = array_map('intval', $data['weights']);
        $data['thresholds'] = array_map('intval', $data['thresholds']);
        $data['response_hours'] = (int) $data['response_hours'];
        $data['preparation_hours'] = (int) $data['preparation_hours'];
        if (array_sum($data['weights']) !== 100) {
            throw ValidationException::withMessages(['weights' => __('performance.sum_error')])->errorBag('rankingSettings');
        }
        DB::transaction(function () use ($data, $request) {
            DB::table('vendor_performance_settings')->where('id', 1)->update(['settings' => json_encode($data), 'updated_at' => now()]);
            AdminAction::record('vendor.performance_defaults', $request->user(), 'Updated global vendor KPI settings', $data);
        });

        return back()->with('success', __('performance.rankings.saved'));
    }
}
