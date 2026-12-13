<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PackingRecord;
use App\Models\PickingTask;
use App\Models\PickupTask;
use App\Services\HomepageContent;
use App\Services\OutboundFulfilment;
use App\Services\UploadStorage;
use Illuminate\Http\Request;

/** Picking, packing, customer deliveries and order documents (FRD 1.1). */
class FulfilmentController extends Controller
{
    public function __construct(private readonly OutboundFulfilment $fulfilment) {}

    public function picking(Request $request)
    {
        $ready = Order::whereIn('status', OutboundFulfilment::OPEN)
            ->whereDoesntHave('pickingTasks', fn ($tasks) => $tasks->where('status', '!=', 'cancelled'))
            ->with('company:id,name')->latest('id')->limit(100)->get()
            ->filter(fn (Order $order) => $this->fulfilment->ready($order))->values();
        $tasks = PickingTask::with('order:id,number,status')->withSum('lines', 'quantity')->withSum('lines', 'picked')
            ->when(in_array($request->query('status'), ['open', 'short', 'completed', 'cancelled'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.fulfilment.picking', compact('ready', 'tasks'));
    }

    public function createPicking(Request $request, Order $order)
    {
        $task = $this->fulfilment->createPicking($order, $request->user());

        return to_route('admin.outbound.picking.show', $task->id)->with('success', __('fulfilment.flash.picking_created', ['number' => $task->number]));
    }

    public function showPicking(int $id)
    {
        $task = PickingTask::with(['order.company:id,name', 'lines.product:id,name,sku,barcode', 'lines.location', 'creator:id,name', 'completer:id,name'])->findOrFail($id);

        return view('admin.fulfilment.picking-show', compact('task'));
    }

    public function savePicking(Request $request, int $id)
    {
        $data = $request->validate(['picked' => 'array', 'picked.*' => 'nullable|integer|min:0|max:1000000', 'action' => 'required|in:save,complete']);
        $task = $this->fulfilment->pick($id, $data['picked'] ?? [], $data['action'] === 'complete', $request->user());
        $key = $data['action'] === 'save' ? 'picks_saved' : ($task->status === 'short' ? 'picking_short' : 'picking_completed');

        return to_route('admin.outbound.picking.show', $id)->with('success', __('fulfilment.flash.'.$key));
    }

    public function acceptShortage(Request $request, int $id)
    {
        $data = $request->validate(['note' => 'required|string|max:1000']);
        $this->fulfilment->acceptShortage($id, $data['note'], $request->user());

        return to_route('admin.outbound.picking.show', $id)->with('success', __('fulfilment.flash.shortage_accepted'));
    }

    public function packing()
    {
        $waiting = Order::whereIn('status', OutboundFulfilment::OPEN)->doesntHave('packing')
            ->whereHas('pickingTasks', fn ($tasks) => $tasks->where('status', 'completed'))->latest('id')->limit(100)->get(['id', 'number', 'status']);
        $records = PackingRecord::with('order:id,number,status', 'packer:id,name')->latest('id')->paginate(20);

        return view('admin.fulfilment.packing', compact('waiting', 'records'));
    }

    public function packForm(Order $order)
    {
        abort_if($order->packing()->exists(), 409);
        $task = $this->fulfilment->activePicking($order);

        return view('admin.fulfilment.pack', compact('order', 'task'));
    }

    public function pack(Request $request, Order $order)
    {
        $data = $request->validate([
            'cartons' => 'required|integer|min:1|max:10000', 'weight_kg' => 'nullable|numeric|min:0|max:100000',
            'length_cm' => 'nullable|numeric|min:0|max:10000', 'width_cm' => 'nullable|numeric|min:0|max:10000', 'height_cm' => 'nullable|numeric|min:0|max:10000',
            'notes' => 'nullable|string|max:1000', 'photo' => 'nullable|image|max:8192',
        ]);
        $photo = $data['photo'] ?? null;
        unset($data['photo']);
        $record = $this->fulfilment->pack($order, $data, $photo, $request->user());

        return to_route('admin.outbound.packing')->with('success', __('fulfilment.flash.packed', ['number' => $record->number]));
    }

    public function packingPhoto(int $id)
    {
        $record = PackingRecord::findOrFail($id);
        abort_unless($record->photo_path, 404);
        [$disk, $key] = UploadStorage::privateLocation($record->photo_path);
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function deliveries(Request $request)
    {
        $waiting = Order::where('status', 'processing')->has('packing')
            ->whereDoesntHave('deliveries', fn ($trips) => $trips->where('status', '!=', 'cancelled'))->latest('id')->limit(100)->get(['id', 'number', 'status']);
        $deliveries = PickupTask::where('direction', 'delivery')->with('order:id,number,status', 'courier:id,name', 'shippingCompany')
            ->latest('id')->paginate(20);

        return view('admin.fulfilment.deliveries', compact('waiting', 'deliveries'));
    }

    public function createDelivery(Request $request, Order $order)
    {
        $pickup = $this->fulfilment->createDelivery($order, $request->user());

        return to_route('pickups.show', $pickup->id)->with('success', __('fulfilment.flash.delivery_created', ['number' => $pickup->number]));
    }

    public function carrierStep(Request $request, int $id, string $step)
    {
        abort_unless(in_array($step, ['picked_up', 'delivered'], true), 404);
        $data = $request->validateWithBag('carrier', [
            'photo' => [$step === 'delivered' ? 'required' : 'nullable', 'image', 'max:8192'],
            'receiver_name' => [$step === 'delivered' ? 'required' : 'nullable', 'string', 'max:120'],
        ]);
        $this->fulfilment->carrierStep($id, $step, $request->user(), $data['photo'] ?? null, $data['receiver_name'] ?? null);

        return back()->with('success', __('fulfilment.flash.carrier_'.$step));
    }

    public function proforma(Order $order)
    {
        abort_unless(in_array($order->status, ['approved', 'processing', 'shipped', 'delivered'], true), 404);

        return $this->document($order, 'proforma');
    }

    public function deliveryNote(Order $order)
    {
        abort_unless($order->packing()->exists(), 404);

        return $this->document($order, 'delivery_note');
    }

    /** Print-friendly HTML in the current locale; the browser's print dialog saves it as PDF. */
    public static function document(Order $order, string $type)
    {
        $order->load('company', 'user', 'items.product:id,sku', 'packing', 'deliveries');
        $settings = app(HomepageContent::class)->get()['settings'] ?? [];
        $number = $type === 'proforma' ? sprintf('PI-%06d', $order->id) : sprintf('DN-%06d', $order->packing?->id ?? $order->id);

        return response()->view('admin.fulfilment.document', compact('order', 'type', 'settings', 'number'))->header('Cache-Control', 'private, no-store');
    }
}
