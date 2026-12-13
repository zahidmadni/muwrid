<?php

namespace Database\Seeders;

use App\Models\PickupTask;
use App\Models\Procurement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Local-only demo pickups for previewing the Pickups page.
 *
 * Run:    php artisan db:seed --class=PickupDemoSeeder
 * Remove: php artisan tinker --execute="App\Models\PickupTask::where('number','like','PU-DEMO-%')->delete(); App\Models\User::where('email','like','pickup-courier-%@example.invalid')->delete();"
 */
class PickupDemoSeeder extends Seeder
{
    public function run(): void
    {
        throw_unless(app()->environment('local', 'testing'), 'Demo data requires a local or testing environment.');

        $demo = fn () => Procurement::whereHas('order', fn ($order) => $order->where('number', 'like', 'DEMO-PO-%'));
        if (! $demo()->exists()) {
            $this->call(ProcurementDemoSeeder::class);
        }

        DB::transaction(function () use ($demo) {
            $couriers = PickupTask::couriers()->take(3)->get();
            if ($couriers->isEmpty()) {
                $couriers = collect(['Faisal Al-Harbi', 'Omar Al-Qahtani', 'Sara Al-Otaibi'])->map(function ($name, $i) {
                    $email = 'pickup-courier-'.($i + 1).'@example.invalid';

                    return User::where('email', $email)->first() ?? User::forceCreate([
                        'name' => "Demo $name", 'email' => $email,
                        'password' => bcrypt(Str::random(48)), 'is_active' => false,
                    ]);
                });
            }

            // [status, due offset in minutes (null = no SLA), courier?, instructions]
            $scenarios = [
                ['unassigned', -95, false, 'Call the storekeeper on arrival. Loading bay at the rear.'],
                ['unassigned', 40, false, null],
                ['assigned', 120, true, 'Fragile items, keep upright.'],
                ['assigned', -30, true, null],
                ['unassigned', null, false, null],
                ['assigned', 300, true, 'Gate 3, ask for the warehouse supervisor.'],
                ['cancelled', -600, true, null],
                ['unassigned', 15, false, null],
                ['assigned', 1440, true, null],
                ['cancelled', null, false, null],
                ['unassigned', 720, false, 'Two pallets, forklift available on site.'],
                ['assigned', -180, true, null],
            ];

            $tasks = $demo()->with(['order.items.product', 'vendor'])->latest('id')->take(count($scenarios))->get();
            foreach ($tasks->values() as $i => $task) {
                if ($task->pickups()->where('revision', 0)->exists()) {
                    continue;
                }
                [$status, $due, $withCourier, $instructions] = $scenarios[$i];
                $courier = $withCourier ? $couriers[$i % $couriers->count()] : null;
                $created = now()->subMinutes(30 + $i * 47);
                $contents = $task->order->items->map(fn ($item) => [
                    'item_id' => $item->id, 'product_id' => $item->product_id, 'name' => $item->name,
                    'sku' => $item->product?->sku ?? '—', 'quantity' => $item->quantity,
                    'units_per_carton' => $item->product?->units_per_carton, 'weight_kg' => $item->product?->weight_kg,
                    'length_cm' => $item->product?->length_cm, 'width_cm' => $item->product?->width_cm, 'height_cm' => $item->product?->height_cm,
                ])->values()->all();

                $task->pickups()->create([
                    'number' => sprintf('PU-DEMO-%04d-01', $task->id), 'revision' => 0,
                    'origin' => $task->vendor->only('name_en', 'name_ar', 'address', 'city', 'country', 'latitude', 'longitude', 'mobile', 'premises_photo'),
                    'contents' => $contents, 'instructions' => $instructions,
                    'cartons' => 1 + $i % 6, 'weight_kg' => 4.5 + $i * 3.25, 'dimensions' => '60 × 40 × 40',
                    'sla_minutes' => $due === null ? null : 120,
                    'due_at' => $due === null ? null : now()->addMinutes($due),
                    'courier_id' => $courier?->id, 'assigned_at' => $courier ? $created->copy()->addMinutes(10) : null,
                    'status' => $status, 'created_at' => $created, 'updated_at' => $created,
                ]);
            }
        });

        $this->command?->info('Demo pickups: '.PickupTask::where('number', 'like', 'PU-DEMO-%')->count());
    }
}
