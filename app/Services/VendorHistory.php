<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\PickupTask;
use App\Models\Procurement;
use App\Models\ProcurementNotice;
use App\Models\Vendor;
use App\Models\VendorReturn;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Paginated history tabs on the admin vendor page. */
class VendorHistory
{
    public const TABS = ['procurements', 'cancellations', 'pickups', 'returns', 'notifications', 'changes'];

    public function page(Vendor $vendor, string $tab): LengthAwarePaginator
    {
        $query = match ($tab) {
            'procurements' => Procurement::where('vendor_id', $vendor->id)->with('order:id,number,status'),
            'cancellations' => Procurement::where('vendor_id', $vendor->id)->whereNotNull('cancelled_at')->with('order:id,number', 'canceller:id,name'),
            'pickups' => PickupTask::where(fn ($pickups) => $pickups->whereIn('procurement_id', Procurement::where('vendor_id', $vendor->id)->select('id'))
                ->orWhereIn('vendor_return_id', VendorReturn::where('vendor_id', $vendor->id)->select('id')))
                ->with('procurement.order:id,number', 'vendorReturn:id,number', 'courier:id,name'),
            'returns' => VendorReturn::where('vendor_id', $vendor->id)->withSum('lines', 'quantity'),
            'notifications' => ProcurementNotice::whereIn('procurement_id', Procurement::where('vendor_id', $vendor->id)->select('id'))
                ->with('procurement:id,number,order_id', 'procurement.order:id,number', 'attemptsLog'),
            'changes' => AdminAction::where('subject_type', $vendor->getMorphClass())->where('subject_id', $vendor->id)
                ->with('actor:id,name'),
        };

        return $query->latest('id')->paginate(10, ['*'], 'history_page')
            ->appends(['history' => $tab])->fragment('vendor-history');
    }

    /**
     * Field-level rows for an audit entry: [field, old, new]. Unchanged fields are left out.
     *
     * @return list<array{0: string, 1: mixed, 2: mixed}>
     */
    public static function diff(AdminAction $action): array
    {
        $changes = $action->changes ?? [];
        if (isset($changes['before']) || isset($changes['after'])) {
            $before = (array) ($changes['before'] ?? []);
            $after = (array) ($changes['after'] ?? []);
            $rows = [];
            foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $field) {
                $old = $before[$field] ?? null;
                $new = $after[$field] ?? null;
                if (json_encode($old) !== json_encode($new)) {
                    $rows[] = [$field, $old, $new];
                }
            }
            if (! empty($changes['password_set'])) {
                $rows[] = ['password', null, '••••'];
            }

            return $rows;
        }

        return array_map(fn ($field) => [$field, null, $changes[$field]], array_keys(array_filter($changes, fn ($value) => ! is_array($value))));
    }

    public static function show(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => '—',
            is_bool($value) => $value ? __('vendors.log.yes') : __('vendors.log.no'),
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }
}
