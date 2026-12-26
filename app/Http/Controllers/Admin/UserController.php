<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingPlan;
use App\Models\Product;
use App\Models\SubscriptionPackageChallenge;
use App\Models\User;
use App\Services\BuyerList;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use App\Support\TemporaryPassword;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const DEFAULT_ACCESS_DAYS = 14;

    public function index(Request $request)
    {
        $query = User::with('platformRoles')->whereHas('platformRoles');

        return $this->directory($request, $query, false);
    }

    public function buyers(Request $request)
    {
        $query = User::with('company', 'assignedRoles')->whereNotNull('company_id')
            ->whereDoesntHave('vendor')->whereDoesntHave('vendorMembership');
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }

        return $this->directory($request, $query, true);
    }

    private function directory(Request $request, Builder $query, bool $buyers)
    {
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if (in_array($request->query('active'), ['0', '1'], true)) {
            $query->where('is_active', $request->boolean('active'));
        }

        return view('admin.users.index', ['users' => $query->latest()->paginate(15)->withQueryString(), 'buyers' => $buyers]);
    }

    private function form(User $user)
    {
        return view('admin.users.form', ['member' => $user, 'workspaceRoles' => Role::where('company_id', '>', 0)->orderBy('name')->get()]);
    }

    public function create()
    {
        return response()->view('admin.users.customer-form', [
            'packages' => PricingPlan::withActiveStatus()->orderBy('position')->orderBy('id')->get(),
            'freePackage' => PricingPlan::free()?->code,
            'expiresOn' => now()->addDays(self::DEFAULT_ACCESS_DAYS)->toDateString(),
        ])
            ->header('Cache-Control', 'no-store, private');
    }

    private function staffRoles()
    {
        return Role::where('company_id', PlatformAccess::TEAM_ID)->where('guard_name', 'web')
            ->where('name', '!=', PlatformAccess::ROLE)->orderBy('name')->get();
    }

    public function createStaff()
    {
        return view('admin.users.staff-form', ['roles' => $this->staffRoles()]);
    }

    public function storeStaff(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users',
            'mobile' => 'nullable|string|max:32', 'address' => 'nullable|string|max:2000',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'role' => ['required', 'integer', Rule::exists('roles', 'id')->where('company_id', PlatformAccess::TEAM_ID)
                ->where('guard_name', 'web')->whereNot('name', PlatformAccess::ROLE)],
        ]);
        $role = Role::findOrFail($data['role']);
        Gate::authorize('manage-platform-role', $role);
        $user = DB::transaction(function () use ($data, $role) {
            $user = User::create(collect($data)->only(['name', 'email', 'password', 'mobile', 'address'])->all());
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($role);
            AdminAction::record('user.created', $user, 'Created staff user '.$user->email.'.');
            AdminAction::record('platform_role.assigned', $role, $role->name, ['user_id' => $user->id]);

            return $user;
        });

        return redirect()->route('admin.users.index')->with('success', __('platform-access.staff_created', ['name' => $user->name]));
    }

    public function edit(Request $request, User $user)
    {
        if ($user->company_id !== null && ! $user->platformRoles()->exists()) {
            return redirect()->route('admin.buyers.show', $user);
        }

        $canReceivePlatformRole = $user->isEligibleForPlatformRole();
        $platformRoles = $canReceivePlatformRole && $request->user()->can('permissions.manage')
            ? Role::where('company_id', PlatformAccess::TEAM_ID)->where('guard_name', 'web')
                ->where('name', '!=', PlatformAccess::ROLE)->orderBy('name')->get()
            : collect();

        $user->load('assignedRoles', 'company', 'platformRoles');

        return $this->form($user)->with(compact('platformRoles', 'canReceivePlatformRole'));
    }

    public function showBuyer(Request $request, User $user)
    {
        abort_unless($user->company_id !== null && ! $user->vendor()->exists() && ! $user->vendorMembership()->exists(), 404);

        $orders = Order::where('company_id', $user->company_id)->where('user_id', $user->id);
        $statuses = array_keys(Order::TRANSITIONS);
        $search = $request->query('q');
        $status = $request->query('status');
        $filters = [
            'q' => is_string($search) ? Str::limit(trim($search), 80, '') : '',
            'status' => in_array($status, $statuses, true) ? $status : '',
        ];
        $history = (clone $orders)
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where('number', 'like', '%'.$filters['q'].'%'))
            ->when($filters['status'] !== '', fn (Builder $query) => $query->where('status', $filters['status']))
            ->latest('id')->simplePaginate(10, ['id', 'number', 'status', 'total', 'created_at'])
            ->appends(array_filter($filters, fn ($value) => $value !== ''))->fragment('buyer-orders');
        $activity = compact('history', 'statuses', 'filters') + ['member' => $user];

        if ($request->header('X-Buyer-Orders') === '1') {
            return response()->view('admin.users.buyer-orders', $activity)->setVary('X-Buyer-Orders');
        }

        $openRfqs = DB::table('website_inquiries')->where('type', 'quote')->where('email', $user->email)
            ->whereIn('status', ['new', 'in_progress']);

        $user->load('company', 'assignedRoles');
        $subscriptionHistory = $request->user()->can('view-platform-subscriptions')
            ? AdminAction::subscriptionHistory($user->company)->limit(3)->get()
            : null;

        $canManage = $user->id !== $request->user()->id && ! $user->canAccessPlatform();

        return response()->view('admin.users.buyer-show', $activity + [
            'justCreated' => $canManage && $user->hasTemporaryPassword() && $request->session()->get('new_customer') === $user->id,
            'canManage' => $canManage,
            'hasTemporaryPassword' => $user->hasTemporaryPassword(),
            'recentActivity' => AdminAction::customerActivity($user, $request->user()->can('view-platform-subscriptions'))
                // Views are in the full log; here they would crowd out the actual changes.
                ->where('action', '!=', 'user.temporary_password_viewed')->limit(10)->get(),
            'buyerPurchases' => $this->buyerPurchases((clone $orders)->where('status', 'delivered')),
            'myList' => app(BuyerList::class)->preview($user),
            'recentRfqs' => $openRfqs->latest('id')->limit(5)->get(['id', 'status', 'created_at']),
            'subscriptionHistory' => $subscriptionHistory,
            'plans' => PricingPlan::packages(),
            'packageChallenge' => $request->user()->canAny(['subscriptions.renew', 'subscriptions.change-plan'])
                ? SubscriptionPackageChallenge::forWorkspace($request->user(), $user->company)->first()
                : null,
        ])->setVary('X-Buyer-Orders')->header('Cache-Control', 'private, no-store');
    }

    private function buyerPurchases(Builder $delivered): ?array
    {
        $sale = (clone $delivered)->withCount('items')
            ->latest('updated_at')->latest('id')->first();
        if (! $sale) {
            return null;
        }

        $saleItems = $sale->items()->orderBy('id')->limit(4)->get();
        $mostPurchased = OrderItem::whereIn('order_id', $delivered->select('id'))
            ->selectRaw('product_id, MAX(name) as name, SUM(quantity) as quantity')
            ->groupBy('product_id')->orderByDesc('quantity')->orderBy('product_id')->limit(4)->get();
        $products = Product::whereIn('id', $saleItems->pluck('product_id')->merge($mostPurchased->pluck('product_id'))->unique())
            ->get(['id', 'name', 'translations', 'image_path', 'illustration'])->keyBy('id');

        return compact('sale', 'saleItems', 'mostPurchased', 'products');
    }

    public function store(Request $request, WorkspaceService $workspaces)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users',
            'company' => 'required|string|max:150', 'mobile' => 'nullable|string|max:32', 'address' => 'nullable|string|max:2000',
            'package' => ['nullable', 'string', Rule::exists('pricing_plans', 'code')->where('active', true)->where('published', true)],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        // The same permissions that guard changing a package and extending access later.
        abort_if(! empty($data['package']) && ! $request->user()->can('subscriptions.change-plan'), 403);
        abort_if(! empty($data['expires_on']) && ! $request->user()->can('subscriptions.renew'), 403);
        $package = $data['package'] ?? PricingPlan::free()?->code
            ?? throw ValidationException::withMessages(['package' => __('buyer-directory.choose_package')]);
        $expires = (isset($data['expires_on']) ? Carbon::parse($data['expires_on']) : now()->addDays(self::DEFAULT_ACCESS_DAYS))->setTime(23, 59, 59);
        // Always generated here, never taken from the request.
        $data['password'] = TemporaryPassword::generate();
        $customer = DB::transaction(function () use ($data, $workspaces, $package, $expires) {
            // The same account a sign-up gets: its own company, with this customer as a Buyer.
            $user = $workspaces->create($data, role: 'Buyer');
            $user->forceFill([
                'mobile' => $data['mobile'] ?? null, 'address' => $data['address'] ?? null,
                'temporary_password' => $data['password'], 'password_change_required' => true,
            ])->save();
            // The expiry date replaces the automatic trial.
            $user->company->update(['plan' => $package, 'trial_ends_at' => now(), 'access_granted_until' => $expires]);
            AdminAction::record('user.created', $user, 'Created user '.$user->email.'.', [
                'customer' => $user->email, 'company' => $data['company'], 'package' => $package, 'expires_on' => $expires->toDateString(),
            ]);

            return $user;
        });

        return to_route('admin.buyers.show', $customer)->with('success', __('buyer-directory.created'))
            ->with('new_customer', $customer->id);
    }

    public function update(Request $request, User $user)
    {
        $rules = ['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)], 'mobile' => 'nullable|string|max:32', 'address' => 'nullable|string|max:2000', 'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()], 'is_active' => 'required|boolean'];
        if ($user->company_id) {
            $rules['role'] = ['required', Rule::exists('roles', 'id')->where('company_id', $user->company_id)->where('guard_name', 'web')];
        } else {
            $rules['role'] = 'prohibited';
        }
        $data = $request->validate($rules);
        if ($user->isPlatformAdmin() && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => __('Platform administrator accounts cannot be deactivated here.')]);
        }
        DB::transaction(function () use ($request, $user, $data) {
            // Lock the company to serialize owner reassignment and keep at least one Owner.
            if ($user->company_id) {
                Company::whereKey($user->company_id)->lockForUpdate()->firstOrFail();
                $role = Role::findOrFail($data['role']);
                $isOwner = $user->assignedRoles()->where('roles.company_id', $user->company_id)->where('name', 'Owner')->exists();
                if ($isOwner && $role->name !== 'Owner') {
                    $otherOwner = User::where('company_id', $user->company_id)->where('id', '!=', $user->id)->where('is_active', true)->whereHas('assignedRoles', fn ($q) => $q->where('roles.company_id', $user->company_id)->where('name', 'Owner'))->exists();
                    if (! $otherOwner) {
                        throw ValidationException::withMessages(['role' => __('Assign another active workspace Owner before changing this owner’s role.')]);
                    }
                }
                $this->withWorkspace($user->company_id, fn () => $user->unsetRelation('roles')->syncRoles($role));
            }
            $before = $user->only(['name', 'email', 'is_active']);
                $user->fill(collect($data)->only(['name', 'email', 'mobile', 'address'])->all());
            $user->forceFill(['is_active' => (bool) $data['is_active']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            if (! $data['is_active'] || ! empty($data['password'])) {
                $user->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $user->save();
            if ($user->id === $request->user()->id && ! empty($data['password'])) {
                $request->session()->regenerate(true);
            }
            AdminAction::record('user.updated', $user, 'Updated user '.$user->email.'.', ['before' => $before, 'after' => $user->only(['name', 'email', 'is_active']), 'role_id' => $data['role'] ?? null, 'password_reset' => ! empty($data['password'])]);
        });

        return redirect()->route($user->platformRoles()->exists() ? 'admin.users.index' : 'admin.buyers.index')->with('success', __('User details and access updated.'));
    }

    public function destroy(User $user)
    {
        if ($user->isPlatformAdmin() || $user->assignedRoles()->where('name', 'Owner')->exists() || $user->id === auth()->id()) {
            return back()->with('error', __('Administrators and workspace owners are protected from deletion.'));
        }
        if ($user->company && $user->company->orders()->where('user_id', $user->id)->exists()) {
            return back()->with('error', __('This user has order history. Deactivate their account to retain purchasing records.'));
        }
        DB::transaction(function () use ($user) {
            AdminAction::record('user.deleted', $user, 'Deleted user '.$user->email.'.', $user->company_id ? ['customer' => $user->email, 'company' => $user->company?->name] : []);
            // Detach all team memberships explicitly: model deletion scopes must not leave other teams behind.
            DB::table('model_has_roles')->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete();
            DB::table('model_has_permissions')->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return back()->with('success', __('User deleted.'));
    }

    private function withWorkspace(int $companyId, callable $callback)
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($companyId);
        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previous);
        }
    }
}
