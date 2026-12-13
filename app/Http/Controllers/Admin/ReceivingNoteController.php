<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PickupTask;
use App\Models\ReceivingNote;
use App\Models\ReceivingNoteLine;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\UploadStorage;
use App\Services\WarehouseReceiving;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReceivingNoteController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'completed'])],
            'vendor' => 'nullable|integer|min:1',
            'q' => 'nullable|string|max:40',
        ]);
        $notes = ReceivingNote::with(['pickup:id,number', 'vendor:id,name_en,name_ar', 'receiver:id,name', 'lines'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['vendor'] ?? null, fn ($q, $vendor) => $q->where('vendor_id', $vendor))
            ->when(isset($filters['q']) && trim($filters['q']) !== '', fn ($q) => $q->where('number', 'like', '%'.Str::upper(trim($filters['q'])).'%'))
            ->latest('id')->paginate(20)->withQueryString();
        $awaiting = PickupTask::with('procurement.order:id,number')->where('status', 'delivered')->where('direction', 'inbound')
            ->whereNotExists(fn ($q) => $q->from('receiving_notes')->whereColumn('receiving_notes.pickup_task_id', 'pickup_tasks.id'))
            ->latest('delivered_at')->limit(20)->get();
        $vendors = Vendor::whereIn('id', ReceivingNote::whereNotNull('vendor_id')->select('vendor_id'))
            ->orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get(['id', 'name_en', 'name_ar']);

        return response()->view('admin.receiving.index', compact('notes', 'awaiting', 'vendors', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request, int $pickup, WarehouseReceiving $receiving)
    {
        $note = $receiving->open($pickup, $request->user());

        return to_route('admin.inbound.receiving-notes.show', $note);
    }

    public function show(int $id)
    {
        $note = ReceivingNote::with(['lines.product:id,name,sku,barcode', 'lines.location', 'pickup', 'vendor', 'warehouse', 'receiver:id,name', 'procurement.order:id,number'])
            ->findOrFail($id);
        $warehouses = $note->isCompleted() ? collect() : Warehouse::where('active', true)->orWhere('id', $note->warehouse_id)->orderBy('name')->get(['id', 'name', 'code']);
        $locations = $note->isCompleted() ? collect() : WarehouseLocation::whereIn('warehouse_id', $warehouses->pluck('id'))
            ->where('active', true)->orderBy('code')->get(['id', 'warehouse_id', 'name', 'code']);

        return response()->view('admin.receiving.show', compact('note', 'warehouses', 'locations'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $id, WarehouseReceiving $receiving)
    {
        $data = $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'notes' => 'nullable|string|max:2000',
            'lines' => 'required|array',
            'lines.*.accepted' => 'required|integer|min:0|max:1000000',
            'lines.*.damaged' => 'required|integer|min:0|max:1000000',
            'lines.*.incorrect' => 'required|integer|min:0|max:1000000',
            'lines.*.missing' => 'required|integer|min:0|max:1000000',
            'lines.*.excess' => 'required|integer|min:0|max:1000000',
            'lines.*.accept_excess' => 'nullable|boolean',
            'lines.*.warehouse_location_id' => 'nullable|integer|min:1',
            'lines.*.notes' => 'nullable|string|max:1000',
            'photos' => 'nullable|array',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp,heic,heif|max:8192',
        ]);
        $complete = $request->input('action') === 'complete';
        $note = $receiving->save($id, $data, $request->file('photos', []), $request->user(), $complete);

        return to_route('admin.inbound.receiving-notes.show', $note)
            ->with('success', __($complete ? 'receiving.completed_flash' : 'receiving.saved_flash'));
    }

    public function photo(int $id, int $line)
    {
        $path = ReceivingNoteLine::where('receiving_note_id', $id)->findOrFail($line)->photo_path;
        abort_unless($path, 404);
        [$disk, $key] = UploadStorage::privateLocation($path);
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
