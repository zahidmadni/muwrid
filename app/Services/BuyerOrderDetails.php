<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class BuyerOrderDetails
{
    private const STAGES = ['placed', 'pending', 'approved', 'shipped', 'delivered'];

    private const ENDED = ['rejected', 'cancelled', 'revised'];

    public function forOrder(Order $order, User $buyer): array
    {
        $order->load(['user:id,name', 'items.product:id,sku,image_path,gallery_ids', 'items.product.galleryImages:id,product_id,path']);
        $events = AdminAction::whereMorphedTo('subject', $order)
            ->where('action', 'order.status_updated')
            ->with('actor:id,name,company_id')
            ->orderBy('id')
            ->get();

        $recorded = [];
        $reached = [$order->status];
        foreach ($events as $event) {
            $before = $event->changes['before'] ?? null;
            $after = $event->changes['after'] ?? null;
            if (is_string($before)) {
                $reached[] = $before;
            }
            if (is_string($after)) {
                $reached[] = $after;
                $recorded[$after] = $event;
            }
        }

        $decision = $events->last(fn (AdminAction $event) =>
            in_array($event->changes['after'] ?? null, ['approved', 'rejected'], true)
        );
        $approved = array_intersect($reached, ['approved', 'processing', 'shipped', 'delivered']) !== [];
        $approvalStatus = $order->status === 'rejected' ? 'rejected' : match (true) {
            $approved => 'approved',
            in_array($order->status, self::ENDED, true) => 'closed',
            $order->status === 'pending' => 'pending',
            default => 'unrecorded',
        };

        return [
            'labels' => array_replace(__('buyer-orders'), __('buyer-order-details'), [
                'product_count' => trans_choice('buyer-order-details.product_count', $order->items->count()),
            ]),
            'statuses' => array_replace(__('buyer-orders.statuses'), [
                'revised' => __('buyer-order-details.revised'),
                'closed' => __('buyer-order-details.closed'),
                'unrecorded' => __('buyer-orders.unrecorded'),
            ]),
            'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA',
            'currency' => asset('images/saudi-riyal.svg'),
            'allOrdersUrl' => route('orders'),
            'review' => $order->status === 'pending' && $buyer->can('approve orders') ? [
                'url' => route('orders.update', $order), 'token' => csrf_token(),
            ] : null,
            'order' => [
                'number' => $order->number,
                'status' => $order->status,
                'buyer' => $order->user?->name,
                'placed' => $this->date($order->created_at),
                'department' => $order->department,
                'address' => $order->delivery_address,
                'priority' => in_array($order->priority, ['normal', 'high', 'urgent'], true)
                    ? __('buyer-order-create.'.$order->priority)
                    : null,
                'requiredBy' => $order->required_delivery_date
                    ? Carbon::parse($order->required_delivery_date)->translatedFormat('d M Y')
                    : null,
                'notes' => $order->notes,
                'subtotal' => (int) $order->subtotal,
                'tax' => (int) $order->tax,
                'total' => (int) $order->total,
                'shipped' => $this->date(($recorded['shipped'] ?? null)?->created_at),
                'delivered' => $this->date(($recorded['delivered'] ?? null)?->created_at),
                'canTrack' => in_array($order->status, ['shipped', 'delivered'], true),
                'approval' => [
                    'status' => $approvalStatus,
                    'reviewer' => $decision?->actor === null ? null : (
                        $decision->actor->company_id === $order->company_id
                            ? $decision->actor->name
                            : __('buyer-order-details.mawrid_team')
                    ),
                    'date' => $this->date($decision?->created_at),
                ],
                'timeline' => $this->timeline($order, $reached, $recorded),
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->product?->sku,
                    'image' => $item->product?->catalogueThumbnailUrl(),
                    'quantity' => (int) $item->quantity,
                    'unitPrice' => (int) $item->price,
                    'total' => $item->lineTotal(),
                    'discount' => $item->discount_total,
                ])->values(),
            ],
        ];
    }

    private function timeline(Order $order, array $reached, array $recorded): array
    {
        $ended = in_array($order->status, self::ENDED, true);
        $latest = 1;
        foreach ($reached as $status) {
            $position = array_search($status === 'processing' ? 'approved' : $status, self::STAGES, true);
            if ($position !== false) {
                $latest = max($latest, $position);
            }
        }

        $stages = $ended ? [...array_slice(self::STAGES, 0, $latest + 1), $order->status] : self::STAGES;

        return array_map(function (string $status, int $position) use ($order, $recorded, $latest, $ended) {
            $current = $status === $order->status || ($status === 'approved' && $order->status === 'processing');
            $timestamp = $status === 'placed' ? $order->created_at : ($recorded[$status] ?? null)?->created_at;

            return [
                'status' => $status,
                'state' => match (true) {
                    $current => 'current',
                    $ended || $position <= $latest => 'completed',
                    default => 'upcoming',
                },
                'date' => $this->date($timestamp),
            ];
        }, $stages, array_keys($stages));
    }

    private function date(?CarbonInterface $date): ?array
    {
        return $date ? [
            'iso' => $date->toIso8601String(),
            'label' => $date->translatedFormat(app()->isLocale('ar') ? 'd M Y، h:i A' : 'd M Y, h:i A'),
            'shortLabel' => $date->translatedFormat(app()->isLocale('ar') ? 'd M، h:i A' : 'd M, h:i A'),
        ] : null;
    }
}
