<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReceivingNote;
use App\Models\Vendor;
use App\Models\VendorReturn;
use App\Models\VendorReturnFile;
use App\Services\UploadStorage;
use App\Services\VendorReturns;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VendorReturnController extends Controller
{
    public const FILE = 'file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:8192';

    public function __construct(private VendorReturns $returns) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...VendorReturn::FLOW, 'rejected'])],
            'vendor' => 'nullable|integer|min:1',
            'q' => 'nullable|string|max:40',
        ]);
        $returns = VendorReturn::with(['vendor:id,name_en,name_ar'])->withSum('lines', 'quantity')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['vendor'] ?? null, fn ($q, $vendor) => $q->where('vendor_id', $vendor))
            ->when(isset($filters['q']) && trim($filters['q']) !== '', fn ($q) => $q->where('number', 'like', '%'.Str::upper(trim($filters['q'])).'%'))
            ->latest('id')->paginate(20)->withQueryString();
        $vendors = Vendor::whereIn('id', VendorReturn::select('vendor_id'))->orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get(['id', 'name_en', 'name_ar']);

        return response()->view('admin.returns.index', compact('returns', 'vendors', 'filters'))->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request)
    {
        $note = $request->filled('note')
            ? ReceivingNote::with(['lines.product:id,name,sku', 'vendor'])->where('status', 'completed')->findOrFail($request->integer('note')) : null;
        $vendor = $note?->vendor ?? ($request->filled('vendor') ? Vendor::findOrFail($request->integer('vendor')) : null);
        $vendors = $note ? collect() : Vendor::orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get(['id', 'name_en', 'name_ar']);
        $products = $vendor && ! $note ? Product::where('vendor_id', $vendor->id)->orderBy('name')->get(['id', 'name', 'sku', 'blocked_quantity', 'warehouse_quantity']) : collect();

        return view('admin.returns.create', compact('note', 'vendor', 'vendors', 'products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vendor_id' => 'required|integer|exists:vendors,id',
            'receiving_note_id' => 'nullable|integer',
            'reason' => ['required', Rule::in(VendorReturn::REASONS)],
            'reason_note' => 'nullable|string|max:2000',
            'inspection_notes' => 'nullable|string|max:2000',
            'replacement_required' => 'nullable|boolean',
            'lines' => 'required|array|max:200',
            'lines.*.product_id' => 'required|integer',
            'lines.*.quantity' => 'nullable|integer|min:0|max:1000000',
            'lines.*.receiving_note_line_id' => 'nullable|integer',
            'files' => 'nullable|array|max:10',
            'files.*' => self::FILE,
        ]);
        $return = $this->returns->create($data, $request->file('files', []), $request->user());

        return to_route('admin.returns.show', $return)->with('success', __('returns.flash.created'));
    }

    public function show(int $id)
    {
        $return = VendorReturn::with(['lines.product:id,name,sku', 'events.user:id,name', 'files.user:id,name', 'vendor', 'procurement.order:id,number',
            'receivingNote:id,number', 'inboundPickup:id,number', 'returnPickup', 'replacementPickup:id,number,status', 'creator:id,name'])->findOrFail($id);

        return response()->view('admin.returns.show', compact('return'))->header('Cache-Control', 'private, no-store');
    }

    public function act(Request $request, int $id, string $action)
    {
        $user = $request->user();
        $note = fn () => $request->validate(['note' => 'nullable|string|max:2000'])['note'] ?? null;
        match ($action) {
            'send' => $this->returns->sendToVendor($id, $user),
            'approve' => $this->returns->respond($id, $user, true, $request->validate(['response' => 'required|string|max:2000'])['response']),
            'pickup' => $this->returns->generatePickup($id, $user),
            'replacement' => $this->returns->requestReplacement($id, $user, $note()),
            'replacement-received' => $this->returns->markReplacementReceived($id, $user, $note()),
            'close' => (function () use ($request, $id, $user) {
                $data = $request->validate([
                    'disposition' => ['required', Rule::in(VendorReturn::DISPOSITIONS)],
                    'return_cost' => 'nullable|numeric|min:0|max:10000000',
                    'note' => 'nullable|string|max:2000',
                ]);
                $cost = isset($data['return_cost']) ? (int) round($data['return_cost'] * 100) : null;
                $this->returns->close($id, $user, $data['disposition'], $cost, $data['note'] ?? null);
            })(),
            default => abort(404),
        };

        return back()->with('success', __('returns.flash.'.$action));
    }

    public function upload(Request $request, int $id)
    {
        $request->validate(['files' => 'required|array|max:10', 'files.*' => self::FILE]);
        $this->returns->attach($id, $request->user(), 'warehouse', $request->file('files'));

        return back()->with('success', __('returns.flash.files'));
    }

    public function file(int $id, int $file)
    {
        return self::download(VendorReturnFile::where('vendor_return_id', $id)->findOrFail($file));
    }

    public static function download(VendorReturnFile $file)
    {
        [$disk, $key] = UploadStorage::privateLocation($file->path);
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, $file->name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
