<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\PricingPlan;
use App\Models\User;
use App\Services\BuyerRegistrationOtp;
use App\Services\PlatformAccess;
use App\Support\TemporaryPassword;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class BuyerDirectoryController extends Controller
{
    private const STATUS_SQL = 'CASE WHEN users.is_active = 0 THEN 2 WHEN users.registration_verification_required = 1 AND users.email_verified_at IS NULL THEN 1 ELSE 0 END';

    private const SORTS = [
        'buyer' => 'users.name', 'company' => 'companies.name', 'status' => null,
        'registered' => 'users.created_at', 'orders' => 'orders_count', 'spend' => 'total_spend',
    ];

    private const ACTIVITY = [
        'created' => ['user.created'], 'updated' => ['user.updated', 'user.verification_resent'], 'password' => ['user.password_changed', 'user.password_reset', 'user.temporary_password_viewed'],
        'subscription' => ['subscription.updated', 'subscription.renewed', 'subscription.plan_changed', 'subscription.portal_opened'],
        'price' => ['user.price_changed'], 'deleted' => ['user.deleted'],
    ];

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        if (! $request->expectsJson()) {
            return response()->view('admin.users.buyer-directory', ['config' => [
                'url' => route('admin.buyers.index'), 'createUrl' => route('admin.buyers.create'), 'activityUrl' => route('admin.buyers.activity'), 'csrf' => csrf_token(), 'filters' => $filters,
                'labels' => __('buyer-directory'), 'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA', 'timezone' => config('app.timezone'),
                'companies' => Company::whereIn('id', $this->buyers()->select('company_id'))->orderBy('name')->orderBy('id')->get(['id', 'name']),
            ]])->header('Cache-Control', 'private, no-store');
        }

        $status = self::STATUS_SQL;
        $counts = $this->buyers()->selectRaw(
            "COUNT(*) AS total, COUNT(DISTINCT users.company_id) AS companies, SUM(CASE WHEN ($status) = 0 THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN ($status) = 1 THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN ($status) = 2 THEN 1 ELSE 0 END) AS inactive"
        )->firstOrFail();
        $buyers = $this->listing($filters)->paginate($filters['per_page'] ?? 15)->through(fn (User $buyer) => $this->row($buyer, $request->user()));

        return response()->json(['buyers' => $buyers, 'counts' => array_map('intval', $counts->getAttributes())])
            ->header('Cache-Control', 'private, no-store');
    }

    /** Who did what to customer accounts, newest first. Package entries follow the subscription permissions. */
    public function activity(Request $request)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(self::ACTIVITY))],
            'buyer' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:120',
        ]);
        $users = (new User)->getMorphClass();
        $companies = (new Company)->getMorphClass();
        $customers = $this->buyers()
            ->when($filters['buyer'] ?? null, fn (Builder $query, $id) => $query->whereKey($id))
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.$term.'%';
                $query->where(fn (Builder $search) => $search->whereLike('users.name', $like)->orWhereLike('users.email', $like)
                    ->orWhereHas('company', fn (Builder $company) => $company->whereLike('name', $like)));
            });
        $entries = AdminAction::query()
            ->where(function (Builder $query) use ($request, $customers, $filters, $users, $companies) {
                $query->where(fn (Builder $entry) => $entry->where('subject_type', $users)->where('action', 'like', 'user.%')
                    ->whereIn('subject_id', (clone $customers)->select('users.id')));
                if (empty($filters['buyer'])) {
                    // Deleted customers no longer have an account to match, only what the entry kept.
                    $query->orWhere(fn (Builder $entry) => $entry->where('subject_type', $users)->where('action', 'user.deleted')
                        ->whereNotNull('changes->customer')
                        ->when($filters['q'] ?? null, fn (Builder $deleted, string $term) => $deleted->where(fn (Builder $search) => $search
                            ->whereLike('changes->customer', '%'.$term.'%')->orWhereLike('changes->company', '%'.$term.'%'))));
                }
                if ($request->user()->can('view-platform-subscriptions')) {
                    $query->orWhere(fn (Builder $entry) => $entry->where('subject_type', $companies)->where('action', 'like', 'subscription.%')
                        ->whereIn('subject_id', (clone $customers)->select('users.company_id')));
                }
            })
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->whereIn('action', self::ACTIVITY[$type]))
            ->with(['actor:id,name', 'subject'])->latest('id')->paginate(25)->withQueryString();

        return response()->view('admin.users.buyer-activity', [
            'entries' => $entries, 'filters' => $filters, 'types' => array_keys(self::ACTIVITY), 'packages' => PricingPlan::packages(),
            'showPackages' => $request->user()->can('view-platform-subscriptions'),
            'buyer' => isset($filters['buyer']) ? $this->buyers()->findOrFail($filters['buyer']) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $selection = $request->validate(['ids' => 'sometimes|required|array|list|min:1|max:500', 'ids.*' => 'required|integer|distinct|min:1']);
        $query = $this->listing(isset($selection['ids']) ? [] : $filters);
        if (isset($selection['ids'])) {
            $query->whereKey($selection['ids']);
            abort_unless($this->buyers()->whereKey($selection['ids'])->count() === count($selection['ids']), 404);
        }

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, array_map(fn ($key) => __('buyer-directory.'.$key), ['buyer', 'email', 'mobile', 'company', 'status', 'registered', 'orders', 'spend']), escape: '');
            foreach ($query->lazy(250) as $buyer) {
                $row = [$buyer->name, $buyer->email, $buyer->mobile, $buyer->company_name,
                    __('buyer-directory.'.$this->status($buyer)), $buyer->created_at?->toDateString(),
                    (int) $buyer->orders_count, number_format((int) $buyer->total_spend / 100, 2, '.', '')];
                fputcsv($file, array_map($this->csvCell(...), $row), escape: '');
            }
            fclose($file);
        }, 'mawrid-buyers.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** The email is the sign-in name, so staff see it but cannot change it here. */
    public function update(Request $request, int $buyer)
    {
        $fields = $request->validate([
            'name' => 'required|string|max:100',
            'mobile' => 'nullable|string|max:32', 'address' => 'nullable|string|max:2000',
            'company' => 'sometimes|required|string|max:150',
        ]);
        $changed = DB::transaction(function () use ($request, $buyer, $fields) {
            $user = $this->buyers()->lockForUpdate()->findOrFail($buyer);
            abort_if($user->id === $request->user()->id || $user->canAccessPlatform(), 403);
            $current = $user->only(['name', 'mobile', 'address']) + ['company' => $user->company->name];
            // Browsers send line breaks as CRLF and empty fields as null; neither is an edit.
            $text = fn (?string $value) => str_replace("\r\n", "\n", (string) $value);
            $after = array_filter($fields, fn (?string $value, string $field) => $text($value) !== $text($current[$field]), ARRAY_FILTER_USE_BOTH);
            if ($after === []) {
                return false;
            }
            $user->update(Arr::except($after, 'company'));
            if (isset($after['company'])) {
                $user->company->update(['name' => $after['company']]);
            }
            AdminAction::record('user.updated', $user, 'Updated buyer details.', ['before' => Arr::only($current, array_keys($after)), 'after' => $after]);

            return true;
        }, 3);

        $message = __($changed ? 'buyer-directory.saved' : 'buyer-directory.no_changes');

        return $request->expectsJson() ? response()->json(['message' => $message])
            : to_route('admin.buyers.show', $buyer)->with('success', $message);
    }

    /** Gives the customer a new temporary password, which signs them out everywhere. */
    public function resetPassword(Request $request, int $buyer)
    {
        $password = DB::transaction(function () use ($request, $buyer) {
            $user = $this->buyers()->lockForUpdate()->findOrFail($buyer);
            abort_if($user->id === $request->user()->id || $user->canAccessPlatform(), 403);
            $password = TemporaryPassword::generate();
            $user->forceFill(['password' => $password, 'temporary_password' => $password, 'password_change_required' => true]);
            $this->revokeSessions($user);
            $user->save();
            AdminAction::record('user.password_reset', $user, 'Reset the password to a temporary one.');

            return $password;
        }, 3);

        return response()->json(['password' => $password])->header('Cache-Control', 'private, no-store');
    }

    /** The password staff gave the customer, available only until the customer replaces it. */
    public function temporaryPassword(Request $request, int $buyer)
    {
        $user = $this->buyers()->findOrFail($buyer);
        abort_if($user->id === $request->user()->id || $user->canAccessPlatform(), 403);
        abort_unless($user->hasTemporaryPassword(), 404, __('buyer-directory.temporary_password_used'));
        AdminAction::record('user.temporary_password_viewed', $user, 'Viewed the temporary password.');

        return response()->json(['password' => $user->temporary_password])->header('Cache-Control', 'private, no-store');
    }

    public function statusUpdates(Request $request)
    {
        $data = $request->validate($this->idRules() + ['active' => 'required|boolean']);
        $active = (bool) $data['active'];
        DB::transaction(function () use ($request, $data, $active) {
            $rows = $this->locked($data['ids']);
            foreach ($rows as $buyer) {
                if ($buyer->id === $request->user()->id || $buyer->canAccessPlatform()) {
                    $this->protectedAccount();
                }
            }
            foreach ($rows as $buyer) {
                if ($buyer->is_active === $active) {
                    continue;
                }
                $before = $buyer->is_active;
                if (! $active) {
                    $this->revokeSessions($buyer);
                }
                $buyer->forceFill(['is_active' => $active])->save();
                AdminAction::record('user.updated', $buyer, 'Updated buyer account access.', [
                    'before' => ['is_active' => $before], 'after' => ['is_active' => $active],
                ]);
            }
        }, 3);

        return response()->noContent();
    }

    public function resend(Request $request, int $buyer, BuyerRegistrationOtp $otp)
    {
        $user = $this->buyers()->findOrFail($buyer);
        abort_if($user->canAccessPlatform(), 403);
        abort_unless($user->is_active && $user->needsRegistrationVerification(), 422, __('buyer-directory.not_pending'));
        $result = $otp->issue($user);
        if ($result === 'resend_limited') {
            abort(429, __('buyer-directory.resend_limited'));
        }
        abort_unless($result === 'sent', 503, __('buyer-directory.delivery_failed'));
        AdminAction::record('user.verification_resent', $user, 'Resent buyer email verification.');

        return response()->noContent();
    }

    public function deleteSelected(Request $request)
    {
        $ids = $request->validate($this->idRules())['ids'];
        try {
            DB::transaction(function () use ($request, $ids) {
                $rows = $this->locked($ids);
                foreach ($rows as $buyer) {
                    if ($buyer->id === $request->user()->id || $buyer->canAccessPlatform()
                        || $buyer->assignedRoles()->where('roles.name', 'Owner')->exists()) {
                        $this->protectedAccount();
                    }
                }
                if (Order::whereIn('user_id', $ids)->exists()) {
                    throw ValidationException::withMessages(['ids' => __('buyer-directory.history_protected')]);
                }
                foreach ($rows as $buyer) {
                    AdminAction::record('user.deleted', $buyer, 'Deleted buyer account.', ['customer' => $buyer->email, 'company' => $buyer->company?->name]);
                    foreach (['model_has_roles', 'model_has_permissions'] as $table) {
                        DB::table($table)->where('model_type', $buyer->getMorphClass())->where('model_id', $buyer->id)->delete();
                    }
                    $this->revokeSessions($buyer);
                    $buyer->delete();
                }
            }, 3);
        } catch (ForeignKeyConstraintViolationException) {
            throw ValidationException::withMessages(['ids' => __('buyer-directory.history_protected')]);
        }

        return response()->noContent();
    }

    private function buyers(): Builder
    {
        return User::query()->whereNotNull('users.company_id')
            ->whereDoesntHave('vendor')->whereDoesntHave('vendorMembership');
    }

    private function listing(array $filters): Builder
    {
        $orders = Order::whereColumn('orders.user_id', 'users.id')->whereColumn('orders.company_id', 'users.company_id');
        $status = self::STATUS_SQL;
        $query = $this->buyers()->join('companies', 'companies.id', '=', 'users.company_id')
            ->select(['users.id', 'users.name', 'users.email', 'users.mobile', 'users.address', 'users.company_id', 'users.created_at', 'users.avatar_path',
                'users.is_active', 'users.email_verified_at', 'users.registration_verification_required', 'companies.name as company_name'])
            ->addSelect([
                'orders_count' => (clone $orders)->selectRaw('COUNT(*)'),
                'total_spend' => (clone $orders)->where('status', 'delivered')->selectRaw('COALESCE(SUM(total), 0)'),
                'has_history' => Order::whereColumn('orders.user_id', 'users.id')->selectRaw('1')->limit(1),
            ])
            ->withExists([
                'assignedRoles as protected_owner' => fn (Builder $roles) => $roles->where('roles.name', 'Owner'),
                'platformRoles as protected_platform' => fn (Builder $roles) => $roles->where('roles.company_id', PlatformAccess::TEAM_ID),
            ]);

        if (! empty($filters['q'])) {
            $like = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("users.email LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("users.mobile LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("companies.name LIKE ? ESCAPE '!'", [$like]));
        }
        if (isset($filters['status'])) {
            $query->whereRaw("($status) = ?", [array_search($filters['status'], ['active', 'pending', 'inactive'], true)]);
        }
        $query->when($filters['company_id'] ?? null, fn ($query, $id) => $query->where('users.company_id', $id))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('users.created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('users.created_at', '<=', Carbon::parse($date)->endOfDay()));
        $sort = $filters['sort'] ?? 'registered';
        $direction = $filters['direction'] ?? 'desc';
        if ($sort === 'status') {
            $query->orderByRaw("$status $direction");
        } else {
            $query->orderBy(self::SORTS[$sort], $direction);
        }

        return $query->orderBy('users.id', $direction);
    }

    private function row(User $buyer, User $actor): array
    {
        $managed = ! $buyer->protected_platform && $buyer->id !== $actor->id;

        return [
            'id' => $buyer->id, 'name' => $buyer->name, 'email' => $buyer->email, 'initials' => $buyer->initials(), 'avatar' => $buyer->avatarUrl(),
            'mobile' => $buyer->mobile, 'address' => $buyer->address, 'company' => $buyer->company_name,
            'status' => $this->status($buyer), 'registered' => $buyer->created_at?->toIso8601String(),
            'orders' => (int) $buyer->orders_count, 'spend' => (int) $buyer->total_spend,
            'summary' => route('admin.buyers.show', $buyer->id),
            'canManage' => $managed, 'canDelete' => $managed && ! $buyer->protected_owner && ! $buyer->has_history,
            'canResend' => $managed && $buyer->is_active && $buyer->needsRegistrationVerification(),
        ];
    }

    private function status(User $buyer): string
    {
        return ! $buyer->is_active ? 'inactive' : ($buyer->needsRegistrationVerification() ? 'pending' : 'active');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:120', 'status' => 'nullable|in:active,pending,inactive',
            'company_id' => 'nullable|integer|min:1', 'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))], 'direction' => 'nullable|in:asc,desc',
            'page' => 'nullable|integer|between:1,100000', 'per_page' => 'nullable|integer|in:10,15,25,50,100',
        ]);
    }

    private function idRules(): array
    {
        return ['ids' => 'required|array|list|min:1|max:500', 'ids.*' => 'required|integer|distinct|min:1'];
    }

    private function locked(array $ids)
    {
        $rows = $this->buyers()->whereKey($ids)->orderBy('users.id')->lockForUpdate()->get();
        abort_unless($rows->count() === count($ids), 404);

        return $rows;
    }

    private function protectedAccount(): never
    {
        throw ValidationException::withMessages(['ids' => __('buyer-directory.protected')]);
    }

    private function revokeSessions(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    private function csvCell($value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+@-]|^[\t\r\n]/', $value) ? "'".$value : $value;
    }
}
