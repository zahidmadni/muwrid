<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Procurement;

/**
 * What a vendor is told about a procurement request, for WhatsApp template parameters and the in-app inbox.
 * Never includes the customer's name, phone or address.
 */
class ProcurementMessage
{
    /** Keys a WhatsApp template parameter list may use (config procurement.whatsapp.parameters). */
    public const KEYS = ['order_number', 'procurement_number', 'products', 'total_quantity', 'ready_by', 'link'];

    /** @return array<string, string> */
    public function values(Procurement $task, string $locale): array
    {
        $items = OrderItem::forVendor($task->vendor)->where('order_id', $task->order_id)->with('product:id,sku')->orderBy('id')->get();
        $first = $items->first();
        $products = $first ? trim($first->name.($first->product?->sku ? ' ('.$first->product->sku.')' : '')).' × '.$first->requestedQuantity() : '—';
        if ($items->count() > 1) {
            $products .= ' '.__('procurement.more_products', ['count' => $items->count() - 1], $locale);
        }
        $ready = $task->expected_ready_on ?? $task->requested_fulfillment_date;

        return [
            'order_number' => (string) $task->order->number,
            'procurement_number' => (string) ($task->number ?? Procurement::formatNumber($task->id)),
            'products' => $products,
            'total_quantity' => (string) $items->sum(fn (OrderItem $item) => $item->requestedQuantity()),
            'ready_by' => $ready ? $ready->locale($locale)->translatedFormat('d M Y') : '—',
            'link' => route('orders.show', ['siteLocale' => $locale, 'order' => $task->order_id]),
        ];
    }

    /** Template body parameters in the configured order. */
    public function parameters(Procurement $task): array
    {
        $locale = str_starts_with((string) config('procurement.whatsapp.language'), 'en') ? 'en' : 'ar';
        $values = $this->values($task, $locale);

        return array_map(fn (string $key) => ['type' => 'text', 'text' => mb_substr($values[$key] ?? '—', 0, 1000)], $this->keys());
    }

    /** @return list<string> */
    public function keys(): array
    {
        $keys = config('procurement.whatsapp.parameters');
        $keys = is_string($keys) ? explode(',', $keys) : (array) $keys;
        $keys = array_values(array_filter(array_map('trim', $keys), fn ($key) => in_array($key, self::KEYS, true)));

        return $keys ?: ['order_number'];
    }
}
