<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\PickupTask;
use App\Models\ShippingCompany;
use App\Services\PickupWorkflow;
use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PickupController extends Controller
{
    public function store(Request $request, Order $order, PickupWorkflow $workflow)
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_unless($vendor, 403);
        $data = $request->validate([
            'revision' => 'required|integer|min:0',
            'quantities' => 'required|array',
            'quantities.*' => 'required|integer|min:0|max:4294967295',
            'instructions' => 'nullable|string|max:1500',
            'cartons' => 'nullable|integer|min:1|max:1000000',
            'weight_kg' => 'nullable|numeric|min:0.001|max:999999999|decimal:0,3',
            'dimensions' => 'nullable|string|max:120',
        ]);
        $pickup = $workflow->ready($order, $vendor, $data, $request->user());

        return to_route('pickups.show', $pickup)->with('success', __('pickups.created'));
    }

    private function visible(Request $request)
    {
        $query = PickupTask::with(['procurement.order:id,number,status', 'courier:id,name', 'shippingCompany', 'vendorReturn:id,number,vendor_id']);
        if ($vendor = $request->attributes->get('catalogueVendor')) {
            return $query->where(fn ($own) => $own->whereHas('procurement', fn ($q) => $q->where('vendor_id', $vendor->id))
                ->orWhereHas('vendorReturn', fn ($q) => $q->where('vendor_id', $vendor->id)));
        }
        $user = $request->user();
        abort_unless($user->canAccessPlatform(), 403);
        if ($user->can('manage-pickups')) {
            return $query->with('order:id,number,status');
        }
        if ($user->can('manage-deliveries')) {
            return $query->with('order:id,number,status')->where('direction', 'delivery');
        }
        abort_unless($user->can('pickups.collect'), 403);

        return $query->where('courier_id', $user->id)->whereIn('status', PickupTask::COURIER_ACTIVE);
    }

    public function index(Request $request)
    {
        $pickups = $this->visible($request)->latest('id')->paginate(20);

        return response()->view('pickups.index', compact('pickups'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $id)
    {
        $pickup = $this->visible($request)->with('events.user:id,name')->findOrFail($id);
        $manage = ! $request->attributes->has('catalogueVendor') && $request->user()->can($pickup->isDelivery() ? 'manage-deliveries' : 'manage-pickups');
        $couriers = $manage ? PickupTask::couriers()->orderBy('name')->get(['id', 'name']) : collect();
        $companies = $manage ? ShippingCompany::where('active', true)->orWhere('id', $pickup->shipping_company_id)
            ->orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get() : collect();
        $courierView = ! $request->attributes->has('catalogueVendor') && $pickup->courier_id === $request->user()->id
            && in_array($pickup->status, PickupTask::COURIER_ACTIVE, true) && $request->user()->can('pickups.collect');
        $showPhone = $courierView;
        $proofs = ! $request->attributes->has('catalogueVendor') && ($manage || $courierView);
        $grn = $manage && $request->user()->can('receive-goods')
            ? \App\Models\ReceivingNote::where('pickup_task_id', $pickup->id)->first(['id', 'number', 'status']) : null;
        $canReceive = $manage && $pickup->status === 'delivered' && $request->user()->can('receive-goods');

        return response()->view('pickups.show', compact('pickup', 'manage', 'couriers', 'companies', 'showPhone', 'courierView', 'proofs', 'grn', 'canReceive'))->header('Cache-Control', 'private, no-store');
    }

    public function photo(Request $request, int $id)
    {
        $pickup = $this->visible($request)->findOrFail($id);
        $path = $pickup->origin['premises_photo'] ?? null;
        abort_unless($path, 404);
        [$disk,$key] = UploadStorage::privateLocation($path);
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function assign(Request $request, int $id)
    {
        $data = $request->validate([
            'assignee' => 'required|in:courier,carrier',
            'courier_id' => 'exclude_unless:assignee,courier|required|integer|min:1',
            'shipping_company_id' => 'exclude_unless:assignee,carrier|required|integer|min:1',
            'tracking_number' => 'exclude_unless:assignee,carrier|required|string|max:80',
            'tracking_url' => ['exclude_unless:assignee,carrier', 'nullable', 'string', 'max:500', 'regex:/^https?:\/\/\S+$/i'],
            'sla_minutes' => 'nullable|integer|min:1|max:525600',
        ]);
        DB::transaction(function () use ($id, $data, $request) {
            $pickup = PickupTask::lockForUpdate()->findOrFail($id);
            abort_unless($request->user()->can($pickup->isDelivery() ? 'manage-deliveries' : 'manage-pickups'), 403);
            abort_unless(in_array($pickup->status, ['assigned', 'unassigned', 'accepted', 'exception'], true), 409);
            if ($data['assignee'] === 'courier') {
                $courier = PickupTask::couriers()->find($data['courier_id']);
                if (! $courier) {
                    throw ValidationException::withMessages(['courier_id' => __('pickups.invalid_courier')]);
                }
                $after = ['courier_id' => $courier->id, 'shipping_company_id' => null, 'tracking_number' => null, 'tracking_url' => null];
            } else {
                $company = ShippingCompany::where('active', true)->find($data['shipping_company_id']);
                if (! $company) {
                    throw ValidationException::withMessages(['shipping_company_id' => __('pickups.invalid_carrier')]);
                }
                $after = ['courier_id' => null, 'shipping_company_id' => $company->id,
                    'tracking_number' => trim($data['tracking_number']), 'tracking_url' => ($data['tracking_url'] ?? null) ?: null];
            }
            if (! $pickup->sla_minutes && ! empty($data['sla_minutes'])) {
                $pickup->update(['sla_minutes' => $data['sla_minutes'], 'due_at' => $pickup->created_at->copy()->addMinutes((int) $data['sla_minutes'])]);
            }
            $before = $pickup->only(array_keys($after));
            $flagged = $pickup->status === 'exception' || $pickup->reassign_requested_at;
            if ($before == $after && ! $flagged) {
                return;
            }
            $status = $pickup->status;
            $pickup->update([...$after, 'assigned_by' => $request->user()->id, 'assigned_at' => now(), 'status' => 'assigned',
                'reassign_requested_at' => null, 'exception_reason' => null]);
            $pickup->events()->create(['user_id' => $request->user()->id, 'type' => 'assigned', 'from_status' => $status, 'to_status' => 'assigned']);
            AdminAction::record('pickup.assigned', $pickup, $pickup->number, ['before' => $before, 'after' => $after]);
        });

        return back()->with('success', __('pickups.assigned'));
    }
}
