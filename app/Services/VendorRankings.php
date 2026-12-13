<?php

namespace App\Services;

use App\Models\Procurement;
use App\Models\Product;
use App\Models\Vendor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Ranks every vendor by performance score with a 6-month trend and operational rates. */
class VendorRankings
{
    public function __construct(private readonly VendorPerformance $performance) {}

    public function rank(int $days): Collection
    {
        $now = CarbonImmutable::now();
        $since = $days ? $now->subDays($days) : null;
        $months = collect(range(5, 0))->map(fn ($back) => $now->startOfMonth()->subMonths($back));

        $rows = Vendor::query()->orderBy('name_en')->get()->map(function (Vendor $vendor) use ($since, $months) {
            $settings = VendorPerformance::settingsFor($vendor);
            $reviews = $this->performance->reviews($vendor);
            $result = $this->performance->score($reviews, $settings, $since);
            $trend = $months->map(fn (CarbonImmutable $month) => [
                'month' => $month,
                'score' => $this->performance->score($reviews, $settings, $month, $month->addMonth())['partial'],
            ])->all();

            return [
                'vendor' => $vendor,
                'score' => $result['score'],
                'partial' => $result['partial'],
                'coverage' => $result['coverage'],
                'rating' => VendorPerformance::rating($result['score'] ?? $result['partial'], $settings['thresholds']),
                'count' => $result['count'],
                'trend' => $trend,
                'sla' => $this->sla($vendor, $since),
                'cancellation' => $this->cancellation($vendor, $since),
                'returns' => $this->returns($vendor, $since),
                'availability' => $this->availability($vendor),
            ];
        });

        // Complete scores first, then vendors still building coverage, then vendors with no data.
        return $rows->sortBy([
            fn ($a, $b) => ($a['score'] === null) <=> ($b['score'] === null),
            fn ($a, $b) => ($b['score'] ?? $b['partial'] ?? -1) <=> ($a['score'] ?? $a['partial'] ?? -1),
        ])->values();
    }

    /** Share of requests ready (pickup created) by the requested fulfilment date. Requests not yet due and not ready are left out. */
    private function sla(Vendor $vendor, ?CarbonImmutable $since): ?float
    {
        $tasks = VendorPerformance::eligible($vendor)->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->whereNotNull('requested_fulfillment_date')->withMin('pickups', 'created_at')->get(['id', 'requested_fulfillment_date', 'vendor_id']);
        $passed = 0;
        $total = 0;
        foreach ($tasks as $task) {
            $due = CarbonImmutable::parse($task->requested_fulfillment_date->toDateString(), config('procurement.timezone'))->endOfDay();
            $ready = $task->pickups_min_created_at ? CarbonImmutable::parse($task->pickups_min_created_at) : null;
            if (! $ready && $due->isFuture()) {
                continue;
            }
            $total++;
            $passed += (int) ($ready && $ready->lte($due));
        }

        return $total ? round(100 * $passed / $total, 1) : null;
    }

    private function cancellation(Vendor $vendor, ?CarbonImmutable $since): ?float
    {
        $query = Procurement::where('vendor_id', $vendor->id)->where(fn ($q) => $q->whereNull('reason')->orWhere('reason', '!=', 'reassigned'))
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $total = (clone $query)->count();

        return $total ? round(100 * (clone $query)->whereNotNull('cancelled_at')->count() / $total, 1) : null;
    }

    /** Units sent back through vendor returns (not rejected) against units received from the vendor. */
    private function returns(Vendor $vendor, ?CarbonImmutable $since): ?float
    {
        $received = (int) DB::table('receiving_note_lines')->join('receiving_notes', 'receiving_notes.id', '=', 'receiving_note_lines.receiving_note_id')
            ->where('receiving_notes.vendor_id', $vendor->id)->where('receiving_notes.status', 'completed')
            ->when($since, fn ($q) => $q->where('receiving_notes.completed_at', '>=', $since))
            ->sum(DB::raw('receiving_note_lines.accepted + receiving_note_lines.damaged + receiving_note_lines.incorrect'));
        if (! $received) {
            return null;
        }
        $returned = (int) DB::table('vendor_return_lines')->join('vendor_returns', 'vendor_returns.id', '=', 'vendor_return_lines.vendor_return_id')
            ->where('vendor_returns.vendor_id', $vendor->id)->where('vendor_returns.status', '!=', 'rejected')
            ->when($since, fn ($q) => $q->where('vendor_returns.created_at', '>=', $since))
            ->sum('vendor_return_lines.quantity');

        return round(min(100, 100 * $returned / $received), 1);
    }

    /** Approved products the vendor currently marks as available. */
    private function availability(Vendor $vendor): ?float
    {
        $approved = Product::where('vendor_id', $vendor->id)->where('approval_status', 'approved');
        $total = (clone $approved)->count();

        return $total ? round(100 * (clone $approved)->where('available', true)->count() / $total, 1) : null;
    }
}
