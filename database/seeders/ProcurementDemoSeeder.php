<?php

namespace Database\Seeders;

use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProcurementDemoSeeder extends Seeder
{
    public function run(): void
    {
        throw_unless(app()->environment('local', 'testing'), 'Demo data requires a local or testing environment.');

        DB::transaction(function () {
            $buyer = User::where('email', 'procurement-demo@example.invalid')->first();
            if (! $buyer) {
                $company = Company::create(['name' => 'Demo Procurement Buyer', 'trial_ends_at' => now(), 'is_suspended' => true]);
                $buyer = User::forceCreate(['company_id' => $company->id, 'name' => 'Demo Procurement Buyer',
                    'email' => 'procurement-demo@example.invalid', 'password' => bcrypt(Str::random(48)), 'is_active' => false]);
            }
            throw_if($buyer->is_active || $buyer->company?->name !== 'Demo Procurement Buyer', 'Demo buyer collision.');
            foreach (Vendor::eligibleForCatalogue()->get() as $vendor) {
                $products = collect([['Demo A4 Paper', 1850], ['Demo Coffee Beans', 5400], ['Demo Hand Soap', 1250]])
                    ->map(fn ($item, $index) => Product::firstOrCreate(['vendor_id' => $vendor->id, 'sku' => "DEMO-PROC-{$vendor->id}-$index"], [
                        'name' => $item[0], 'price' => $item[1], 'description' => 'Local procurement sample', 'category' => 'Demo',
                        'illustration' => 'box', 'color' => '#edf5f1', 'unit' => 'box', 'active' => false, 'available' => false, 'approval_status' => 'draft',
                    ]));

                foreach ([
                    ['pending', 1, 0, null],
                    ['pending', 8, 1, null],
                    ['pending', 20, 3, null],
                    ['approved', 26, 1, 'acknowledged'],
                    ['processing', 32, 0, 'acknowledged'],
                    ['change_requested', 38, 1, 'acknowledged'],
                    ['ready_for_pickup', 44, 0, 'acknowledged'],
                    ['delivered', 54, 1, 'acknowledged'],
                    ['cancelled', 62, 2, 'cancelled'],
                    ['pending', 74, 4, 'expired'],
                ] as $index => [$status,$hours,$count,$reason]) {
                    $number = "DEMO-PO-{$vendor->id}-".sprintf('%02d', $index + 1);
                    if (Order::where('number', $number)->exists()) {
                        continue;
                    }
                    $at = now()->toImmutable()->subHours($hours);
                    $lines = $products->take(1 + $index % 3)->map(fn ($product, $key) => [
                        'product_id' => $product->id, 'name' => $product->name, 'price' => $product->price,
                        'quantity' => 1 + ($index + $key) % 5, 'created_at' => $at, 'updated_at' => $at,
                    ]);
                    $subtotal = $lines->sum(fn ($line) => $line['price'] * $line['quantity']);
                    $tax = (int) round($subtotal * 0.15);
                    $order = Order::create(['company_id' => $buyer->company_id, 'user_id' => $buyer->id,
                        'number' => $number, 'status' => $status, 'department' => 'Demo', 'delivery_address' => 'Demo only — no dispatch',
                        'subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax, 'created_at' => $at, 'updated_at' => $at]);
                    $order->items()->createMany($lines);
                    $last = $at->addHours(6 * $count);
                    $task = $order->procurements()->create(['vendor_id' => $vendor->id, 'reminders' => $count,
                        'last_notice_at' => $last, 'escalated_at' => $count >= 3 ? $at->addHours(18) : null,
                        'reason' => $reason, 'closed_at' => $reason ? ($reason === 'expired' ? $at->addHours(48) : $last->addHour()) : null,
                        'created_at' => $at, 'updated_at' => $last]);
                    foreach (range(0, $count) as $seq) {
                        $time = $at->addHours(6 * $seq);
                        $retry = $index === 1 && $seq === 1;
                        $notice = $task->notices()->create(['sequence' => $seq, 'state' => $retry ? 'demo_delivered' : 'app_only',
                            'attempts' => $retry ? 2 : 0, 'created_at' => $time, 'updated_at' => $time]);
                        if ($retry) {
                            $notice->attemptsLog()->create(['state' => 'demo_failed', 'error' => 'simulated_http_503', 'created_at' => $time]);
                            $notice->attemptsLog()->create(['state' => 'demo_delivered', 'created_at' => $time->addMinutes(5)]);
                        }
                    }
                    if ($status === 'delivered') {
                        AdminAction::create(['subject_type' => $order->getMorphClass(), 'subject_id' => $order->id,
                            'action' => 'order.status_updated', 'description' => 'Demo delivery', 'changes' => ['before' => 'shipped', 'after' => 'delivered'],
                            'created_at' => $at->addDay()]);
                    }
                }
            }
        });
        $this->command?->info('Demo orders: '.Order::where('number', 'like', 'DEMO-PO-%')->count());
    }
}
