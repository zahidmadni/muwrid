<?php

namespace App\Policies;

use App\Models\User;

class CatalogPolicy
{
    public function lookup(User $user, string $kind): bool
    {
        return $user->canAny([
            "catalog.{$kind}.view", "catalog.{$kind}.create", "catalog.{$kind}.edit",
            'catalog.products.view', 'catalog.products.create', 'catalog.products.edit',
        ]);
    }
}
