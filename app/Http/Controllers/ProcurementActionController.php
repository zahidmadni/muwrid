<?php

namespace App\Http\Controllers;

use App\Models\Procurement;
use App\Models\ProcurementChange;
use App\Models\ProcurementComment;
use App\Models\Vendor;
use App\Services\ProcurementActions;
use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProcurementActionController extends Controller
{
    private const FILE_RULES = 'nullable|file|max:10240|mimes:jpg,jpeg,png,webp,pdf,xlsx,xls,csv,docx,doc';

    private function vendorTask(Request $request, int $id): Procurement
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_unless($vendor, 403);

        return Procurement::where('vendor_id', $vendor->id)->with('order', 'vendor')->findOrFail($id);
    }

    public function cancel(Request $request, int $id, ProcurementActions $actions)
    {
        $task = $this->vendorTask($request, $id);
        $data = $request->validateWithBag('cancel', [
            'reason' => ['required', Rule::in(Procurement::CANCEL_REASONS)],
            'note' => 'nullable|required_if:reason,other|string|max:1000',
        ]);
        $actions->cancel($task, $data, $request->user());

        return back()->with('success', __('procurement-actions.cancelled'));
    }

    public function propose(Request $request, int $id, ProcurementActions $actions)
    {
        $task = $this->vendorTask($request, $id);
        $data = $request->validateWithBag('proposal', [
            'quantities' => 'nullable|array',
            'quantities.*' => 'nullable|integer|min:0|max:4294967295',
            'costs' => 'nullable|array',
            'costs.*' => 'nullable|numeric|min:0|max:99999999|decimal:0,2',
            'ready_on' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'note' => 'nullable|string|max:1000',
        ]);
        $count = $actions->propose($task, $request->attributes->get('catalogueVendor'), $data, $request->user());

        return back()->with('success', trans_choice('procurement-actions.proposed', $count));
    }

    public function vendorComment(Request $request, int $id, ProcurementActions $actions)
    {
        $task = $this->vendorTask($request, $id);
        $data = $request->validateWithBag('comment', ['body' => 'nullable|required_without:file|string|max:2000', 'file' => self::FILE_RULES]);
        $actions->comment($task, 'vendor', $data['body'] ?? null, $request->file('file'), $request->user());

        return back()->with('success', __('procurement-actions.comment_sent'));
    }

    public function adminComment(Request $request, int $id, ProcurementActions $actions)
    {
        $task = Procurement::with('order', 'vendor')->findOrFail($id);
        $data = $request->validateWithBag('comment'.$id, ['body' => 'nullable|required_without:file|string|max:2000', 'file' => self::FILE_RULES]);
        $actions->comment($task, 'admin', $data['body'] ?? null, $request->file('file'), $request->user());

        return back()->with('success', __('procurement-actions.comment_sent'));
    }

    public function review(Request $request, ProcurementChange $change, ProcurementActions $actions)
    {
        $data = $request->validateWithBag('review'.$change->id, [
            'decision' => 'required|in:approved,rejected',
            'note' => 'nullable|required_if:decision,rejected|string|max:1000',
        ]);
        $change->load('procurement.order', 'procurement.vendor', 'item');
        $actions->review($change, $data['decision'], $data['note'] ?? null, $request->user());

        return back()->with('success', __('procurement-actions.reviewed_'.$data['decision']));
    }

    public function reassign(Request $request, int $id, ProcurementActions $actions)
    {
        $task = Procurement::with('order', 'vendor')->findOrFail($id);
        $data = $request->validateWithBag('reassign'.$id, ['vendor_id' => 'required|integer|min:1']);
        $vendor = Vendor::eligibleForCatalogue()->whereKeyNot($task->vendor_id)->find($data['vendor_id']);
        if (! $vendor) {
            return back()->withErrors(['vendor_id' => __('procurement-actions.invalid_vendor')], 'reassign'.$id);
        }
        $actions->reassign($task, $vendor, $request->user());

        return back()->with('success', __('procurement-actions.reassigned', ['vendor' => app()->isLocale('ar') ? $vendor->name_ar : $vendor->name_en]));
    }

    public function dueDate(Request $request, int $id)
    {
        $task = Procurement::with('order:id,number')->findOrFail($id);
        $data = $request->validateWithBag('due'.$id, ['requested_fulfillment_date' => 'required|date_format:Y-m-d|after_or_equal:'.$task->created_at->toDateString()]);
        $before = $task->requested_fulfillment_date?->toDateString();
        $task->update($data);
        \App\Models\AdminAction::record('procurement.due_date', $task->order, $task->number,
            ['vendor_id' => $task->vendor_id, 'before' => $before, 'after' => $data['requested_fulfillment_date']]);

        return back()->with('success', __('procurement-actions.record.due_saved'));
    }

    public function vendorFile(Request $request, int $id, ProcurementComment $comment)
    {
        $this->vendorTask($request, $id);

        return $this->download($id, $comment);
    }

    public function adminFile(int $id, ProcurementComment $comment)
    {
        return $this->download($id, $comment);
    }

    private function download(int $id, ProcurementComment $comment)
    {
        abort_unless($comment->procurement_id === $id && $comment->file_path, 404);
        [$disk, $key] = UploadStorage::privateLocation($comment->file_path);
        abort_unless($disk->exists($key), 404);

        return $disk->download($key, $comment->file_name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
