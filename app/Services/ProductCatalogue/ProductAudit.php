<?php

namespace App\Services\ProductCatalogue;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ProductAudit
{
    public static function record(Product $product, array $before, array $after, ?User $actor, string $type, string $action, string $source, ?int $change = null, ?int $import = null): void
    {
        $entries = [];
        $at = now();
        foreach ($after as $field => $value) {
            $previous = $before[$field] ?? null;
            if ($previous === $value) {
                continue;
            }
            $entries[] = [
                'product_id' => $product->id, 'vendor_id' => $product->vendor_id, 'actor_id' => $actor?->id,
                'actor_type' => $type, 'action' => $action, 'source' => $source, 'field' => $field,
                'change_request_id' => $change, 'import_id' => $import, 'created_at' => $at,
                'old_value' => $previous === null ? null : json_encode($previous, JSON_THROW_ON_ERROR),
                'new_value' => $value === null ? null : json_encode($value, JSON_THROW_ON_ERROR),
            ];
        }
        if ($entries !== []) {
            DB::table('product_audit_entries')->insert($entries);
        }
    }
}
