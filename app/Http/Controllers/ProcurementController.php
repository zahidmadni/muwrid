<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\Procurement;
use App\Services\ProcurementReminders;
use App\Services\ProcurementWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcurementController extends Controller
{
    public function admin(ProcurementReminders $reminders)
    {
        $settings = $reminders->settings();
        $tasks = Procurement::with(['order', 'vendor', 'notices.attemptsLog'])
            ->orderByRaw('CASE WHEN closed_at IS NULL AND escalated_at IS NOT NULL THEN 0 WHEN closed_at IS NULL THEN 1 ELSE 2 END')
            ->latest('id')->paginate(20);

        $stats = [
            'open' => Procurement::whereNull('closed_at')->whereNull('escalated_at')->count(),
            'escalated' => Procurement::whereNull('closed_at')->whereNotNull('escalated_at')->count(),
            'closed' => Procurement::whereNotNull('closed_at')->count(),
            'sent' => (int) Procurement::sum('reminders'),
        ];

        return view('admin.procurements', compact('settings', 'tasks', 'stats'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'interval_hours' => 'required|integer|min:1|max:168',
            'max_reminders' => 'required|integer|min:0|max:100',
            'escalate_after' => 'required|integer|min:0|lte:max_reminders',
            'window_start' => 'required|date_format:H:i',
            'window_end' => 'required|date_format:H:i',
            'expiry_hours' => 'required|integer|min:1|max:8760',
            'max_retries' => 'required|integer|min:0|max:6',
            'retry_minutes' => 'required|integer|min:1|max:360',
            'warehouse_first' => 'sometimes|boolean',
            'qty_auto_approve' => 'sometimes|boolean',
            'qty_auto_max_percent' => 'sometimes|integer|min:1|max:100',
            'qty_auto_max_units' => 'sometimes|integer|min:0|max:1000000',
        ]);
        DB::transaction(function () use ($data) {
            DB::table('procurement_settings')->where('id', 1)->update($data);
            AdminAction::record('procurement.settings', auth()->user(), 'Updated procurement reminders', $data);
        });

        return back()->with('success', __('procurement.saved'));
    }

    public function acknowledge(Request $request, int $id)
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_unless($vendor, 403);
        DB::transaction(function () use ($vendor, $id) {
            $task = Procurement::where('vendor_id', $vendor->id)->lockForUpdate()->findOrFail($id);
            $task->stop('acknowledged', auth()->id());
        });

        return back();
    }

    public function close(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'required|in:cancelled,expired,reassigned']);
        DB::transaction(function () use ($data, $id) {
            $task = Procurement::lockForUpdate()->findOrFail($id);
            $task->stop($data['reason'], auth()->id());
        });

        return back();
    }

    public function webhook(Request $request, ProcurementWhatsApp $whatsapp)
    {
        if ($request->isMethod('get')) {
            $token = config('procurement.whatsapp.verify');
            abort_unless($token && $request->query('hub_mode') === 'subscribe' &&
                hash_equals($token, $request->string('hub_verify_token')->toString()), 403);

            return response($request->string('hub_challenge')->toString(), 200, ['Content-Type' => 'text/plain']);
        }
        $secret = config('procurement.whatsapp.secret');
        abort_unless($secret && hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret),
            (string) $request->header('X-Hub-Signature-256')), 403);
        foreach (data_get($request->json()->all(), 'entry.*.changes.*.value.statuses.*', []) as $status) {
            if (isset($status['id'],$status['status'])) {
                $whatsapp->receipt($status['id'], $status['status'], (int) data_get($status,'errors.0.code',0));
            }
        }

        return response('OK');
    }
}
