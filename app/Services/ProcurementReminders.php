<?php

namespace App\Services;

use App\Jobs\SendProcurementNotice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Procurement;
use App\Models\ProcurementNotice;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class ProcurementReminders
{
    public function settings(): object
    {
        return DB::table('procurement_settings')->find(1);
    }

    public function start(Order $order): void
    {
        if ($order->fresh()->status !== 'pending') {
            return;
        }
        $vendors = Vendor::eligibleForCatalogue()->whereIn('id', DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('order_id', $order->id)->whereColumn('order_items.quantity', '>', 'order_items.warehouse_quantity')->selectRaw('COALESCE(order_items.vendor_id, products.vendor_id)'))->get();
        foreach ($vendors as $vendor) {
            $this->open($order, $vendor);
        }
    }

    /** Create the vendor's request for this order and send the first notice. Returns null if one already existed. */
    public function open(Order $order, Vendor $vendor): ?Procurement
    {
        $task = Procurement::firstOrCreate(['order_id' => $order->id, 'vendor_id' => $vendor->id]);
        // Snapshot the vendor's cost on its own products so later catalogue edits don't change this request.
        foreach (OrderItem::forVendor($vendor)->where('order_id', $order->id)->whereNull('order_items.vendor_id')
            ->whereNull('vendor_cost')->with('product:id,vendor_cost')->get() as $item) {
            if ($item->product?->vendor_cost !== null) {
                $item->update(['vendor_cost' => $item->product->vendor_cost]);
            }
        }
        if (! $task->wasRecentlyCreated) {
            return null;
        }
        $this->publish($task, 0);
        if (config('procurement.whatsapp.enabled')) {
            SendProcurementNotice::dispatch($task->id)->afterCommit();
        }

        return $task;
    }

    private function publish(Procurement $task, int $sequence): ProcurementNotice
    {
        $task->notices()->whereNotNull('retry_at')->update(['state' => 'superseded', 'retry_at' => null]);
        $task->update(['reminders' => $sequence, 'last_notice_at' => now()]);
        $enabled = config('procurement.whatsapp.enabled') && ! str_starts_with($task->order->number, 'DEMO-PO-');

        return $task->notices()->create(['sequence' => $sequence, 'state' => $enabled ? 'queued' : 'app_only', 'retry_at' => $enabled ? now() : null]);
    }

    public function closeOrder(Order $order): void
    {
        if ($order->status === 'pending') {
            return;
        }
        DB::transaction(function () use ($order) {
            foreach (Procurement::where('order_id', $order->id)->whereNull('closed_at')->lockForUpdate()->get() as $task) {
                $task->stop($order->status, auth()->id());
            }
        });
    }

    private function insideWindow(object $settings): bool
    {
        $time = now(config('procurement.timezone'))->format('H:i');
        $start = $settings->window_start;
        $end = $settings->window_end;

        return $start < $end ? $time >= $start && $time < $end : $time >= $start || $time < $end;
    }

    public function tick(): void
    {
        $settings = $this->settings();
        // A reassignment can create a task during this pass. Leave new IDs for the next pass.
        $lastId = Procurement::max('id');
        if (! $lastId) {
            return;
        }
        Procurement::whereNull('closed_at')->where('id', '<=', $lastId)->select('id')->chunkById(100, function ($tasks) use ($settings) {
            foreach ($tasks as $task) {
                try {
                    $this->process($task->id, $settings);
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        });
    }

    public function process(int $id, ?object $settings = null): void
    {
        $settings ??= $this->settings();
        DB::transaction(function () use ($id, $settings) {
            $task = Procurement::lockForUpdate()->find($id);
            if (! $task || $task->closed_at) {
                return;
            }
            $order = $task->order;
            if ($order->status !== 'pending') {
                $task->stop($order->status);

                return;
            }
            if (now()->gte($task->created_at->copy()->addHours($settings->expiry_hours))) {
                $task->stop('expired');

                return;
            }
            if (! OrderItem::forVendor($task->vendor)->where('order_id', $order->id)->exists()) {
                $task->stop('reassigned');
                $this->start($order);

                return;
            }
            if (! Vendor::eligibleForCatalogue()->whereKey($task->vendor_id)->exists()) {
                $task->stop('inactive');

                return;
            }
            $window = $this->insideWindow($settings);
            if ($task->reminders < $settings->max_reminders && $window &&
                now()->gte($task->last_notice_at->copy()->addHours($settings->interval_hours))) {
                $notice = $this->publish($task, $task->reminders + 1);
            } else {
                $notice = $task->notices()->latest('id')->first();
            }
            if (! $task->escalated_at && $settings->escalate_after && $task->reminders >= $settings->escalate_after) {
                $task->update(['escalated_at' => now()]);
            }
            if ($notice?->retry_at?->lte(now()) && (! $notice->sequence || $window)) {
                app(ProcurementWhatsApp::class)->send($notice, $task, $settings);
            }
        });
    }
}
