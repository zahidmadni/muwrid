<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PlatformAccess
{
    // Workspace IDs start at 1. Team 0 is reserved exclusively for platform administration.
    public const TEAM_ID = 0;

    public const ROLE = 'Admin';

    public const PRODUCTS = [
        'catalog.products.view', 'catalog.products.create', 'catalog.products.edit', 'catalog.products.delete',
    ];

    public const CATALOG = [
        ...self::PRODUCTS,
        'catalog.categories.view', 'catalog.categories.create', 'catalog.categories.edit', 'catalog.categories.delete',
        'catalog.brands.view', 'catalog.brands.create', 'catalog.brands.edit', 'catalog.brands.delete',
        'catalog.units.view', 'catalog.units.create', 'catalog.units.edit', 'catalog.units.delete',
    ];

    public const PRODUCT_WORKFLOW = [
        'catalogue.submit', 'catalogue.approve', 'catalogue.reject', 'catalogue.request-changes',
        'catalogue.vendor-cost', 'catalogue.selling-price', 'catalogue.stock', 'catalogue.publish',
        'catalogue.suspend', 'catalogue.import', 'catalogue.bulk-update', 'catalogue.import-history',
        'catalogue.download-import', 'catalogue.audit', 'catalogue.settings',
    ];

    public const SUBSCRIPTIONS = ['subscriptions.renew', 'subscriptions.change-plan'];

    /** Read-only order access, and moving approved orders through shipping and delivery only. */
    public const ORDERS = ['orders.view', 'orders.deliver'];

    /** Permission sets seeded for operations staff (vendor requirements §2). admin.access is added to each. */
    public const STAFF_ROLES = [
        'Product Admin' => ['Manages the catalogue and approves vendor products.', [...self::CATALOG, ...self::PRODUCT_WORKFLOW]],
        'Procurement Admin' => ['Handles orders, vendor procurement requests, changes and reassignment.', ['admin.orders']],
        'Pickup Admin' => ['Assigns vendor pickups to couriers and follows them up.', ['pickups.manage']],
        'Warehouse Manager' => ['Receives goods, manages quarantine and vendor returns, and sees stock.', ['warehouse.receive', 'catalog.products.view']],
        'Warehouse Staff' => ['Receives goods at the warehouse (GRN).', ['warehouse.receive']],
        'Delivery Admin' => ['Sees orders and marks them shipped and delivered.', ['orders.view', 'orders.deliver']],
        'Finance' => ['Read-only access to orders and their amounts.', ['orders.view']],
        'Customer Service' => ['Read-only access to order status for customer questions.', ['orders.view']],
    ];

    public const PERMISSIONS = [
        'admin.access', 'admin.view', 'admin.users', 'admin.products', 'admin.roles',
        'admin.orders', 'admin.subscriptions', 'permissions.manage', 'homepage.manage',
        'inquiries.manage', 'pickups.collect', 'pickups.manage', 'warehouse.receive', ...self::ORDERS, ...self::CATALOG, ...self::SUBSCRIPTIONS, ...self::PRODUCT_WORKFLOW,
    ];

    public const DELEGABLE = [
        'Website' => ['homepage.manage', 'inquiries.manage'],
        'Catalog' => [...self::CATALOG, ...self::PRODUCT_WORKFLOW],
        'Subscriptions' => self::SUBSCRIPTIONS,
        'platform-access.orders_group' => ['admin.orders', ...self::ORDERS],
        'pickups.title' => ['pickups.collect', 'pickups.manage'],
        'receiving.title' => ['warehouse.receive'],
    ];

    public function registerPermissions(array $permissions = self::PERMISSIONS): void
    {
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    public function grant(User $user): void
    {
        $previous = getPermissionsTeamId();
        try {
            setPermissionsTeamId(self::TEAM_ID);
            DB::transaction(function () use ($user) {
                $this->registerPermissions();
                $role = Role::firstOrCreate(['name' => self::ROLE, 'guard_name' => 'web', 'company_id' => self::TEAM_ID]);
                $role->syncPermissions(self::PERMISSIONS);
                $user->unsetRelation('roles')->unsetRelation('permissions')->assignRole($role);
            });
        } finally {
            setPermissionsTeamId($previous);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
