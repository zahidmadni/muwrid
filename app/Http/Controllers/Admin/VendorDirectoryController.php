<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class VendorDirectoryController extends Controller
{
    private const STATUS_SQL = "CASE WHEN vendors.status <> 'active' THEN vendors.status WHEN vendors.portal_setup_pending = 1 THEN 'pending' ELSE vendors.status END";

    private const ACCESS_SQL = "CASE WHEN vendors.status <> 'active' THEN 'disabled' WHEN vendors.portal_setup_pending = 1 THEN 'setup_pending' WHEN users.is_active = 1 THEN 'enabled' ELSE 'disabled' END";

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        if (! $request->expectsJson()) {
            return response()->view('admin.vendors.index', ['config' => [
                'url' => route('admin.vendors.index'), 'csrf' => csrf_token(), 'filters' => $filters,
                'labels' => array_replace(__('buyer-directory'), __('vendor-directory'), ['add' => __('vendors.add')]),
                'createUrl' => route('admin.vendors.create'),
                'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA', 'timezone' => config('app.default_timezone'), 'vendor' => true, 'companies' => [],
            ]])->header('Cache-Control', 'private, no-store');
        }

        $counts = Vendor::query()->selectRaw(self::STATUS_SQL.' AS listing_status, COUNT(*) AS aggregate')
            ->groupBy('listing_status')->pluck('aggregate', 'listing_status')->map(fn ($count) => (int) $count)->all();
        $vendors = $this->listing($filters)->paginate($filters['per_page'] ?? 15)->through(fn (Vendor $vendor) => [
            'id' => $vendor->id, 'name' => $vendor->display_name, 'email' => $vendor->account_email,
            'initials' => collect(preg_split('/\s+/u', trim($vendor->display_name), flags: PREG_SPLIT_NO_EMPTY))->take(2)
                ->map(fn ($part) => mb_substr($part, 0, 1))->join(''),
            'company' => $vendor->contact_name, 'status' => $vendor->listing_status, 'businessStatus' => $vendor->business_status,
            'registered' => $vendor->created_at?->toIso8601String(), 'orders' => (int) $vendor->products_count,
            'access' => $vendor->portal_access, 'canManage' => true, 'canDelete' => false, 'canResend' => false,
            'summary' => route('admin.vendors.show', $vendor->id), 'edit' => route('admin.vendors.edit', $vendor->id),
        ]);

        return response()->json([
            'buyers' => $vendors,
            'counts' => ['total' => array_sum($counts)] + $counts + ['active' => 0, 'pending' => 0, 'inactive' => 0, 'suspended' => 0],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $selected = $request->validate(['ids' => 'sometimes|required|array|list|max:500', 'ids.*' => 'required|integer|min:1|distinct']);
        $query = $this->listing(isset($selected['ids']) ? [] : $filters);
        if (isset($selected['ids'])) {
            $query->whereKey($selected['ids']);
            abort_unless(Vendor::whereKey($selected['ids'])->count() === count($selected['ids']), 404);
        }

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                __('vendor-directory.buyer'), __('buyer-directory.email'), __('vendor-directory.company'), __('buyer-directory.mobile'),
                __('buyer-directory.status'), __('buyer-directory.registered'), __('vendor-directory.orders'), __('vendor-directory.spend'),
            ], escape: '');
            foreach ($query->lazy(250) as $vendor) {
                $fields = [
                    $vendor->display_name, $vendor->account_email, $vendor->contact_name, $vendor->mobile,
                    __('vendor-directory.'.$vendor->listing_status), $vendor->created_at?->timezone(config('app.default_timezone'))->toDateString(),
                    $vendor->products_count, __('vendor-directory.'.$vendor->portal_access),
                ];
                fputcsv($stream, array_map(fn ($value) => preg_match('/^\s*[=+@-]|^[\t\r\n]/', (string) $value) ? "'".$value : (string) $value, $fields), escape: '');
            }
            fclose($stream);
        }, 'mawrid-vendors.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function status(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|list|max:500', 'ids.*' => 'required|integer|min:1|distinct',
            'status' => ['required', Rule::in(Vendor::STATUSES)],
        ]);
        DB::transaction(function () use ($data) {
            $vendors = Vendor::whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();
            abort_unless($vendors->count() === count($data['ids']), 404);
            foreach ($vendors as $vendor) {
                $previous = $vendor->status;
                if ($previous === $data['status']) {
                    continue;
                }
                $vendor->update(['status' => $data['status']]);
                AdminAction::record('vendor.updated', $vendor, $vendor->name_en, [
                    'before' => ['status' => $previous], 'after' => ['status' => $vendor->status],
                ]);
            }
        }, 3);

        return response()->noContent();
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:120', 'status' => 'nullable|in:active,pending,inactive,suspended',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'sort' => 'nullable|in:buyer,company,status,registered,orders,spend', 'direction' => 'nullable|in:asc,desc',
            'page' => 'nullable|integer|between:1,100000', 'per_page' => 'nullable|integer|in:10,15,25,50,100',
        ]);
    }

    private function listing(array $filters): Builder
    {
        $nameColumn = app()->isLocale('ar') ? 'vendors.name_ar' : 'vendors.name_en';
        $query = Vendor::query()->leftJoin('users', 'users.id', '=', 'vendors.user_id')
            ->select(['vendors.id', 'vendors.mobile', 'vendors.created_at', 'vendors.portal_setup_pending', 'vendors.status as business_status',
                'users.email as account_email', 'users.name as contact_name'])
            ->selectRaw("$nameColumn AS display_name, ".self::STATUS_SQL.' AS listing_status, '.self::ACCESS_SQL.' AS portal_access')
            ->addSelect(['products_count' => Product::whereColumn('products.vendor_id', 'vendors.id')->selectRaw('COUNT(*)')]);
        if (! empty($filters['q'])) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $query) use ($term) {
                foreach (['vendors.name_en', 'vendors.name_ar', 'vendors.business_email', 'vendors.mobile', 'users.name', 'users.email'] as $column) {
                    $query->orWhereRaw("$column LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }
        $query->when($filters['status'] ?? null, fn ($query, $status) => $query->whereRaw('('.self::STATUS_SQL.') = ?', [$status]))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('vendors.created_at', '>=', Carbon::parse($date, config('app.default_timezone'))->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('vendors.created_at', '<=', Carbon::parse($date, config('app.default_timezone'))->endOfDay()->utc()));

        $column = match ($filters['sort'] ?? 'registered') {
            'buyer' => 'display_name', 'company' => 'users.name', 'status' => 'listing_status',
            'orders' => 'products_count', 'spend' => 'portal_access', default => 'vendors.created_at',
        };
        $direction = $filters['direction'] ?? 'desc';

        return $query->orderBy($column, $direction)->orderBy('vendors.id', $direction);
    }
}
