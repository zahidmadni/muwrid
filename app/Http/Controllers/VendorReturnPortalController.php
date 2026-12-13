<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\VendorReturnController;
use App\Models\VendorReturn;
use App\Models\VendorReturnFile;
use App\Services\VendorReturns;
use Illuminate\Http\Request;

/** The vendor's side of returns: see its own returns, answer them, and send evidence. */
class VendorReturnPortalController extends Controller
{
    public function __construct(private VendorReturns $returns) {}

    private function vendor(Request $request)
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_unless($vendor, 403);

        return $vendor;
    }

    /** Requests still being prepared in the warehouse are not the vendor's business yet. */
    private function own(Request $request)
    {
        return VendorReturn::where('vendor_id', $this->vendor($request)->id)->where('status', '!=', 'requested');
    }

    public function index(Request $request)
    {
        $returns = $this->own($request)->withSum('lines', 'quantity')->latest('id')->paginate(20);

        return response()->view('vendor-returns.index', compact('returns'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $id)
    {
        $return = $this->own($request)->with(['lines.product:id,name,sku', 'events.user:id,name', 'files', 'procurement.order:id,number',
            'returnPickup', 'replacementPickup:id,number,status'])->findOrFail($id);

        return response()->view('vendor-returns.show', compact('return'))->header('Cache-Control', 'private, no-store');
    }

    public function respond(Request $request, int $id)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'response' => 'nullable|required_if:decision,reject|string|max:2000',
        ]);
        $this->own($request)->findOrFail($id);
        $this->returns->respond($id, $request->user(), $data['decision'] === 'approve', $data['response'] ?? null, $this->vendor($request));

        return back()->with('success', __('returns.flash.'.($data['decision'] === 'approve' ? 'vendor_approved' : 'vendor_rejected')));
    }

    public function replacementReady(Request $request, int $id)
    {
        $data = $request->validate(['note' => 'nullable|string|max:2000']);
        $this->own($request)->findOrFail($id);
        $this->returns->replacementReady($id, $request->user(), $this->vendor($request), $data['note'] ?? null);

        return back()->with('success', __('returns.flash.replacement_ready'));
    }

    public function upload(Request $request, int $id)
    {
        $request->validate(['files' => 'required|array|max:10', 'files.*' => VendorReturnController::FILE]);
        $this->own($request)->findOrFail($id);
        $this->returns->attach($id, $request->user(), 'vendor', $request->file('files'));

        return back()->with('success', __('returns.flash.files'));
    }

    public function file(Request $request, int $id, int $file)
    {
        $return = $this->own($request)->findOrFail($id);

        return VendorReturnController::download(VendorReturnFile::where('vendor_return_id', $return->id)->findOrFail($file));
    }
}
