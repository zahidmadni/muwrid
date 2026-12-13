<?php

namespace App\Services;

use App\Models\Vendor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VendorPerformance
{
    public const WEIGHTS = [
        'acceptance' => 20, 'preparation' => 20, 'fulfilment' => 25,
        'accuracy' => 15, 'damage' => 10, 'communication' => 10,
    ];

    public static function eligible(Vendor $vendor): HasMany
    {
        return $vendor->procurements()
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled', 'rejected']))
            ->where(fn ($q) => $q->whereNull('reason')->orWhereNotIn('reason', ['cancelled', 'reassigned', 'rejected', 'inactive']));
    }

    public const THRESHOLDS = ['excellent' => 85, 'good' => 70, 'at_risk' => 50];

    /** Global KPI weights, targets and rating thresholds (one settings row), with built-in defaults. */
    public static function globalSettings(): array
    {
        $stored = json_decode((string) DB::table('vendor_performance_settings')->where('id', 1)->value('settings'), true) ?: [];

        return array_replace(['weights' => self::WEIGHTS, 'response_hours' => 6, 'preparation_hours' => 24, 'thresholds' => self::THRESHOLDS], $stored);
    }

    /** A vendor's own override wins for weights and hours; thresholds are always global. */
    public static function settingsFor(Vendor $vendor): array
    {
        $global = self::globalSettings();

        return array_replace($global, $vendor->performance_settings ?? [], ['thresholds' => $global['thresholds']]);
    }

    public static function rating(?float $score, array $thresholds): ?string
    {
        return match (true) {
            $score === null => null,
            $score >= $thresholds['excellent'] => 'excellent',
            $score >= $thresholds['good'] => 'good',
            $score < $thresholds['at_risk'] => 'at_risk',
            default => 'fair',
        };
    }

    public function reviews(Vendor $vendor): Collection
    {
        return self::eligible($vendor)->with('order:id,number')->withMax('pickups', 'created_at')->latest('id')->get();
    }

    public function summary(Vendor $vendor, int $days): array
    {
        $settings = self::settingsFor($vendor);
        $reviews = $this->reviews($vendor);
        $since = $days ? CarbonImmutable::now()->subDays($days) : null;

        return $this->score($reviews, $settings, $since) + compact('settings', 'days', 'reviews');
    }

    /** Score procurements created in [from, to). */
    public function score(Collection $reviews, array $settings, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): array
    {
        $metrics = array_fill_keys(array_keys(self::WEIGHTS), ['passed' => 0, 'total' => 0]);
        $now = CarbonImmutable::now();
        $add = function (string $key, int $passed, int $total = 1) use (&$metrics) {
            $metrics[$key]['passed'] += $passed;
            $metrics[$key]['total'] += $total;
        };
        $count = 0;
        foreach ($reviews as $task) {
            if (($from && $task->created_at->lt($from)) || ($to && $task->created_at->gte($to))) {
                continue;
            }
            $count++;
            $review = $task->performance_review ?? [];
            $deadline = $task->created_at->copy()->addHours($settings['response_hours']);
            $accepted = isset($review['accepted_at']) ? CarbonImmutable::parse($review['accepted_at']) : null;
            if ($accepted) {
                $add('acceptance', (int) $accepted->lte($deadline));
                $ready = in_array($task->fulfillment_status, ['ready_for_pickup', 'delivered', 'received'], true) ? $task->pickups_max_created_at : null;
                $ready ??= $review['ready_at'] ?? null;
                if ($ready) {
                    $ready = CarbonImmutable::parse($ready);
                    $add('preparation', (int) $ready->lte($accepted->addHours($settings['preparation_hours'])));
                }
            }
            if (isset($review['fulfilled'])) {
                $add('fulfilment', $review['fulfilled'], $review['accepted']);
            }
            if (isset($review['correct'])) {
                $add('accuracy', $review['correct'], $review['received']);
            }
            // Damage: units rejected on receipt plus units sent back later through a vendor return.
            if (isset($review['received']) && (isset($review['rejected']) || isset($review['returned']))) {
                $bad = min($review['received'], ($review['rejected'] ?? 0) + ($review['returned'] ?? 0));
                $add('damage', $review['received'] - $bad, $review['received']);
            }
            $reply = $task->reason === 'acknowledged' ? $task->closed_at : null;
            if ($accepted && (! $reply || $accepted->lt($reply))) {
                $reply = $accepted;
            }
            if ($reply) {
                $add('communication', (int) $reply->lte($deadline));
            } elseif (in_array($task->reason, [null, 'expired'], true) && $now->gt($deadline)) {
                $add('communication', 0);
            }
            if (isset($review['issues'])) {
                $add('communication', $review['resolved'], $review['issues']);
            }
        }

        $coverage = 0;
        $earned = 0;
        foreach ($metrics as $key => $metric) {
            $weight = $settings['weights'][$key] ?? 0;
            $rate = $metric['total'] ? $metric['passed'] / $metric['total'] : null;
            $metrics[$key]['weight'] = $weight;
            $metrics[$key]['rate'] = $rate === null ? null : round(100 * $rate, 1);
            $metrics[$key]['points'] = $rate === null ? null : round($weight * $rate, 2);
            if ($rate !== null) {
                $coverage += $weight;
                $earned += $weight * $rate;
            }
        }
        $score = $coverage === 100 ? round($earned, 1) : null;
        // Score over the KPIs that have data, for trends and ranking vendors whose coverage is not yet complete.
        $partial = $coverage ? round(100 * $earned / $coverage, 1) : null;
        $rating = self::rating($score, $settings['thresholds'] ?? self::THRESHOLDS);

        return compact('metrics', 'coverage', 'score', 'partial', 'count', 'rating');
    }
}
