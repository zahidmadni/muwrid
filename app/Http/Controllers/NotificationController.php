<?php

namespace App\Http\Controllers;

use App\Models\Procurement;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $vendor = $request->attributes->get('catalogueVendor');
        $admin = ! $vendor && $user->canAccessPlatform() && $user->can('admin.orders');
        $unread = $user->unreadNotifications()->count();
        $personal = $user->notifications()->paginate(10, ['*'], 'personal')->withQueryString();
        $tasks = null;
        $pending = 0;
        $counts = [];
        $filter = 'all';
        $search = trim($request->string('q')->limit(100, '')->toString());

        if ($vendor || $admin) {
            $query = Procurement::with('order');
            if ($vendor) {
                $query->where('vendor_id', $vendor->id)->with(['notices' => fn ($q) => $q->latest('sequence')])
                    ->orderByRaw('CASE WHEN closed_at IS NULL THEN 0 ELSE 1 END')->latest('last_notice_at');
            } else {
                $query->whereNull('closed_at')->whereNotNull('escalated_at')->with('vendor')->latest('escalated_at');
            }

            // Same number the header bell adds to the unread personal count.
            $pending = (clone $query)->whereNull('closed_at')->count();

            if ($search !== '') {
                $query->whereHas('order', fn ($order) => $order->where('number', 'like', '%'.$search.'%'));
            }
            if ($vendor) {
                $total = (clone $query)->count();
                $open = (clone $query)->whereNull('closed_at')->count();
                $counts = ['all' => $total, 'open' => $open, 'closed' => $total - $open];
                if (in_array($request->query('filter'), ['open', 'closed'], true)) {
                    $filter = $request->query('filter');
                    $filter === 'open' ? $query->whereNull('closed_at') : $query->whereNotNull('closed_at');
                }
            }
            $tasks = $query->latest('id')->paginate(10)->withQueryString();
        }

        return response()->view('notifications', compact('personal', 'unread', 'pending', 'tasks', 'admin', 'counts', 'filter', 'search'))
            ->header('Cache-Control', 'private, no-store');
    }

    /** Where a personal notification leads when opened, if anywhere. */
    public static function destination(array $data, bool $admin): ?string
    {
        return self::present($data, $admin)['url'];
    }

    /**
     * Plain-language title, message and link for a personal notification.
     *
     * @return array{title: string, message: ?string, url: ?string}
     */
    public static function present(array $data, bool $admin): array
    {
        $event = $data['event'] ?? '';
        $route = fn (string $name, mixed $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : null;

        if (isset($data['procurement_id'])) {
            $known = in_array($event, ['cancelled', 'proposal', 'auto_approved', 'comment', 'approved', 'rejected', 'assigned', 'order_changed'], true) ? $event : 'comment';
            $vendor = app()->isLocale('ar') ? ($data['vendor_ar'] ?? $data['vendor'] ?? '') : ($data['vendor'] ?? '');

            return [
                'title' => __('procurement-actions.notify.'.$known.'_title', ['number' => $data['title'] ?? '', 'vendor' => $vendor]),
                'message' => __('procurement-actions.notify.'.$known),
                'url' => $admin ? $route('admin.orders.show', $data['order_id'] ?? 0) : $route('orders.show', $data['order_id'] ?? 0),
            ];
        }

        if (isset($data['vendor_return_id'])) {
            $known = in_array($event, ['sent', 'approved', 'rejected', 'returned_to_vendor', 'replacement_requested', 'replacement_ready'], true) ? $event : 'sent';
            $vendor = app()->isLocale('ar') ? ($data['vendor_ar'] ?? $data['vendor'] ?? '') : ($data['vendor'] ?? '');

            return [
                'title' => __('returns.notify.'.$known.'_title', ['number' => $data['title'] ?? '', 'vendor' => $vendor]),
                'message' => __('returns.notify.'.$known),
                'url' => $admin ? $route('admin.returns.show', $data['vendor_return_id']) : $route('vendor-returns.show', $data['vendor_return_id']),
            ];
        }

        if (isset($data['receiving_note_id'])) {
            $parts = collect(['damaged', 'incorrect', 'missing', 'excess'])->filter(fn ($k) => ($data[$k] ?? 0) > 0)
                ->map(fn ($k) => __('receiving.counts.'.$k).': '.$data[$k])->implode(' · ');

            return [
                'title' => __('receiving.notify_title', ['number' => $data['title'] ?? '', 'pickup' => $data['pickup'] ?? '—']),
                'message' => $parts ?: null,
                'url' => $admin ? $route('admin.inbound.receiving-notes.show', $data['receiving_note_id']) : null,
            ];
        }

        if (isset($data['pickup_id']) && in_array($event, ['rejected', 'exception', 'reassign_requested', 'picked_up', 'delivered'], true)) {
            $reason = $data['pickup_reason'] ?? null;
            $why = $reason ? __(($event === 'rejected' ? 'pickups.reject_reasons.' : 'pickups.problems.').$reason) : null;

            return [
                'title' => __('pickups.notify.'.$event.'_title', ['number' => $data['title'] ?? '']),
                'message' => trim(($why ? $why.' · ' : '').__('pickups.notify.'.$event)),
                'url' => $admin ? $route('pickups.show', $data['pickup_id']) : null,
            ];
        }

        if (isset($data['pickup_id'])) {
            return [
                'title' => __('inbox.say.pickup_title', ['number' => $data['title'] ?? '']),
                'message' => __('inbox.say.pickup_message'),
                'url' => $admin ? $route('pickups.show', $data['pickup_id']) : null,
            ];
        }

        if (isset($data['import_id'])) {
            $known = in_array($event, ['ready', 'validation_failed', 'applied', 'failed', 'cancelled'], true);

            return [
                'title' => __('inbox.say.import_'.($known ? $event : 'other'), ['file' => $data['sku'] ?? '']),
                'message' => $event === 'applied'
                    ? __('inbox.say.import_counts', ['ok' => $data['successful'] ?? 0, 'failed' => $data['failed'] ?? 0])
                    : null,
                'url' => $route('admin.catalogue.imports.show', $data['import_id']) ?? $route($data['route'] ?? ''),
            ];
        }

        if (isset($data['product_id'])) {
            $edit = ($data['kind'] ?? null) === 'update';
            $key = match ($event) {
                'submitted' => $edit ? 'product_changes_submitted' : 'product_submitted',
                'approved', 'rejected', 'changes_requested', 'suspended' => 'product_'.$event,
                default => 'product_other',
            };
            $url = $event === 'submitted'
                ? $route($edit ? 'admin.catalogue.changes' : 'admin.catalogue.approvals')
                : $route($data['route'] ?? '');

            return [
                'title' => __('inbox.say.'.$key.'_title', ['sku' => $data['sku'] ?? '']),
                'message' => $key === 'product_other' ? null : __('inbox.say.'.$key),
                'url' => $url,
            ];
        }

        return [
            'title' => $data['title'] ?? $data['sku'] ?? __('inbox.title'),
            'message' => $data['message'] ?? (\Illuminate\Support\Str::headline($event) ?: null),
            'url' => isset($data['route']) ? $route($data['route']) : null,
        ];
    }

    /** Opening a notification counts as reading it, so the badge and bell drop. */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        $vendor = $request->attributes->get('catalogueVendor');
        $admin = ! $vendor && $request->user()->canAccessPlatform() && $request->user()->can('admin.orders');

        return redirect(self::destination($notification->data, $admin) ?? route('notifications'));
    }

    public function read(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back();
    }
}
