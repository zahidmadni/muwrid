<?php

namespace App\Support;

final class AdminSidebarSections
{
    public const SETTINGS = [
        'warehouse' => 'box',
        'locations' => 'pin',
        'cities' => 'building',
        'shipping-companies' => 'truck',
        'sms-settings' => 'message',
        'whatsapp-settings' => 'phone',
        'mail-settings' => 'mail',
        'tags' => 'tag',
    ];

    public const MODULES = [
        'purchases' => ['bag', [
            'create-purchase' => 'plus',
            'all-purchases' => 'file',
            'purchase-returns' => 'return',
            'purchase-settings' => 'settings',
        ]],
        'expenses' => ['wallet', [
            'all-expenses' => 'file',
            'expense-heads' => 'layers',
        ]],
        'sale-invoices' => ['file', [
            'all-invoices' => 'file',
            'debit-credit-notes' => 'transfer',
            'sales-settings' => 'settings',
            'point-of-sale-settings' => 'card',
            'sales-invoice-templates' => 'layers',
        ]],
        'finance' => ['chart', [
            'receivable-aging' => 'clock',
            'payments' => 'card',
            'entry-voucher' => 'file',
            'receive-voucher' => 'inbound',
            'opening-balance' => 'wallet',
            'chart-of-accounts' => 'layers',
            'cost-center' => 'building',
            'automatic-entry' => 'spark',
            'financial-year' => 'calendar',
        ]],
        'partners' => ['users', [
            'customers' => 'users',
            'vendors-suppliers' => 'building',
        ]],
        'employee' => ['users', [
            'employees' => 'users',
            'payroll' => 'wallet',
            'department' => 'building',
            'deduction' => 'adjustments',
            'vacation' => 'calendar',
            'jobs' => 'file',
            'management' => 'settings',
        ]],
    ];
}
