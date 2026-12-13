<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Product;
use App\Models\ProductChangeRequest;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorUser;
use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class VendorController extends Controller
{
    public function index(Request $request, VendorDirectoryController $directory)
    {
        return $directory->index($request);
    }

    public function show(Request $request, Vendor $vendor)
    {
        $vendor->load('account')->loadCount('members');
        $products = null;
        $productCounts = null;
        $recentRequests = null;

        if ($request->user()->can('catalog.products.view')) {
            $query = Product::where('vendor_id', $vendor->id);
            $productCounts = (clone $query)->selectRaw('approval_status, COUNT(*) AS aggregate')
                ->groupBy('approval_status')->pluck('aggregate', 'approval_status');
            $products = $query->with('primaryCategory')->latest('id')->paginate(10)->fragment('vendor-products');
            $recentRequests = ProductChangeRequest::where('vendor_id', $vendor->id)
                ->with('product')->latest('id')->limit(5)->get();
        }

        $days = $request->integer('days');
        $performance = app(\App\Services\VendorPerformance::class)->summary($vendor, in_array($days, [30, 90], true) ? $days : 0);
        $historyTab = in_array($request->query('history'), \App\Services\VendorHistory::TABS, true) ? $request->query('history') : 'procurements';
        $history = app(\App\Services\VendorHistory::class)->page($vendor, $historyTab);

        return view('admin.vendors.show', compact('vendor', 'performance', 'products', 'productCounts', 'recentRequests', 'historyTab', 'history'));
    }

    public function create()
    {
        return $this->form(new Vendor);
    }

    public function edit(Vendor $vendor)
    {
        return $this->form($vendor->load(['account', 'members.account']));
    }

    private function form(Vendor $vendor)
    {
        $defaultCountryId = $vendor->country_id;
        if (! $vendor->exists) {
            $countryIds = DB::table('countries')->limit(2)->pluck('id');
            $defaultCountryId = $countryIds->count() === 1 ? $countryIds->first() : null;
        }
        $countryId = filter_var(old('country_id', $defaultCountryId), FILTER_VALIDATE_INT);
        $cityId = filter_var(old('city_id', $vendor->city_id), FILTER_VALIDATE_INT);
        $country = $countryId ? DB::table('countries')->where('id', $countryId)->first() : null;
        $city = $country && $cityId
            ? DB::table('cities')->where('country_id', $country->id)->where('id', $cityId)->first()
            : null;

        return view($vendor->exists ? 'admin.vendors.form' : 'admin.vendors.create', compact('vendor', 'country', 'city'));
    }

    public function locations(Request $request)
    {
        $filters = $request->validate([
            'country_id' => 'sometimes|required|integer|exists:countries,id',
            'search' => 'nullable|string|max:100',
        ]);
        $countryId = $filters['country_id'] ?? null;
        $locale = app()->isLocale('ar') ? 'ar' : 'en';
        $labelColumn = 'name_'.$locale;
        $query = $countryId === null ? DB::table('countries') : DB::table('cities')->where('country_id', $countryId);
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->where(fn ($query) => $query->whereLike('name_en', '%'.$search.'%')->orWhereLike('name_ar', '%'.$search.'%'));
        }

        $columns = ['id', $labelColumn.' as label'];
        if ($countryId !== null) {
            $columns[] = 'region_'.$locale.' as region';
        }

        return response()->json($query->orderBy($labelColumn)->orderBy('id')->limit(30)->get($columns));
    }

    public function store(Request $request)
    {
        return $this->save($request, new Vendor);
    }

    public function update(Request $request, Vendor $vendor)
    {
        return $this->save($request, $vendor);
    }

    public function download(Vendor $vendor, string $attachment)
    {
        abort_unless(in_array($attachment, Vendor::ATTACHMENTS, true), 404);
        $path = $vendor->{$attachment};
        abort_unless($path, 404);
        [$disk, $key] = UploadStorage::privateLocation($path);
        abort_unless($disk->exists($key), 404);

        return $disk->download($key);
    }

    public function storeMember(Request $request, Vendor $vendor)
    {
        return $this->saveMember($request, $vendor, new VendorUser);
    }

    public function updateMember(Request $request, Vendor $vendor, VendorUser $member)
    {
        abort_unless((int) $member->vendor_id === (int) $vendor->id, 404);

        return $this->saveMember($request, $vendor, $member);
    }

    private function saveMember(Request $request, Vendor $vendor, VendorUser $member)
    {
        $account = $member->exists ? $member->account : new User;
        $data = $request->validateWithBag('vendor-member-'.($member->id ?? 'new'), [
            'member_name' => 'required|string|max:100',
            'member_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account)],
            'member_role' => ['required', Rule::in(VendorUser::ROLES)],
            'member_active' => 'required|boolean',
            'password' => [$member->exists ? 'nullable' : 'required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        DB::transaction(function () use ($data, $vendor, $member, $account) {
            $this->saveAccount($account, $data['member_name'], $data['member_email'], (bool) $data['member_active'], $data['password'] ?? null);
            $member->fill(['role' => $data['member_role']])->account()->associate($account);
            $vendor->members()->save($member);

            AdminAction::record('vendor.member.saved', $vendor, $vendor->name_en, [
                'user_id' => $account->id,
                'role' => $member->role,
                'portal_enabled' => $account->is_active,
            ]);
        });

        return to_route('admin.vendors.edit', $vendor)->with('success', __('vendors.member_saved'));
    }

    private function saveAccount(User $account, string $name, string $email, bool $active, ?string $password): void
    {
        $account->fill(['name' => $name, 'email' => $email]);
        $account->is_active = $active;
        if ($password !== null) {
            $account->password = $password;
            $account->setRememberToken(null);
        }
        $account->save();
    }

    private function save(Request $request, Vendor $vendor)
    {
        $account = $vendor->exists ? $vendor->account : new User;
        $countryId = filter_var($request->input('country_id'), FILTER_VALIDATE_INT) ?: null;
        $data = $request->validate([
            'name_en' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'contact_name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account)],
            'mobile' => 'required|string|max:32',
            'commercial_registration' => 'nullable|string|max:255',
            'vat_number' => 'nullable|string|max:255',
            'country_id' => 'nullable|required_with:city_id|integer|exists:countries,id',
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('country_id', $countryId)],
            'address' => 'nullable|string|max:2000',
            'contact_role' => 'nullable|string|max:100',
            'whatsapp' => 'nullable|string|max:32',
            'business_email' => 'nullable|email|max:255',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90|decimal:0,6',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180|decimal:0,6',
            'cr_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'premises_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status' => ['sometimes', 'required', Rule::in(Vendor::STATUSES)],
            'pickup_sla_minutes' => 'nullable|integer|min:1|max:525600',
            'internal_notes' => 'nullable|string|max:5000',
            'is_active' => 'required|boolean',
            'password' => [
                Rule::requiredIf($request->boolean('is_active') && (! $vendor->exists || $vendor->portal_setup_pending)),
                'nullable', 'confirmed', Password::min(8)->mixedCase()->numbers(),
            ],
        ]);

        $uploads = [];
        $replaced = [];
        try {
            foreach (Vendor::ATTACHMENTS as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $path = $field === 'cr_document'
                        ? UploadStorage::storeFile($file, 'vendors/'.$field)
                        : UploadStorage::storePrivate($file, 'vendors/'.$field);
                    abort_if($path === false, 500);
                    $uploads[$field] = $path;
                }
            }

            DB::transaction(function () use ($account, $data, $vendor, $uploads, &$replaced) {
                $creating = ! $vendor->exists;
                $record = $creating ? $vendor : Vendor::lockForUpdate()->findOrFail($vendor->id);
                $account = $creating ? $account : $record->account;
                $profile = $uploads + Arr::except($data, [...Vendor::ATTACHMENTS, 'contact_name', 'email', 'is_active', 'password']);
                if (array_key_exists('country_id', $data) || array_key_exists('city_id', $data)) {
                    $countryId = isset($data['country_id']) ? (int) $data['country_id'] : null;
                    $cityId = isset($data['city_id']) ? (int) $data['city_id'] : null;
                    $sameCountry = $countryId === ($record->country_id === null ? null : (int) $record->country_id);

                    $profile['country_id'] = $countryId;
                    $profile['city_id'] = $cityId;
                    $profile['country'] = $countryId === null
                        ? ($sameCountry ? $record->country : null)
                        : DB::table('countries')->where('id', $countryId)->value('name_en');
                    $profile['city'] = $cityId === null
                        ? ($sameCountry && $record->city_id === null ? $record->city : null)
                        : DB::table('cities')->where('id', $cityId)->value('name_en');
                }

                $before = $creating ? [] : $record->only(array_keys($profile));
                $replaced = array_filter(Arr::only($before, array_keys($uploads)));
                if (! $creating) {
                    $before += ['contact_name' => $account->name, 'email' => $account->email, 'portal_enabled' => $account->is_active];
                }

                $password = $data['password'] ?? null;
                $enabled = (bool) $data['is_active'];
                $pending = $password === null && ($creating || $record->portal_setup_pending);
                if ($enabled && $pending) {
                    throw ValidationException::withMessages(['password' => __('vendors.portal_password_required')]);
                }

                $this->saveAccount($account, $data['contact_name'], $data['email'], $enabled, $password ?? ($creating ? Str::random(64) : null));
                $record->fill($profile)->account()->associate($account);
                $record->portal_setup_pending = $pending;
                $record->save();

                AdminAction::record($creating ? 'vendor.created' : 'vendor.updated', $record, $record->name_en, [
                    'before' => $before,
                    'after' => $record->only(array_keys($profile)) + [
                        'contact_name' => $account->name,
                        'email' => $account->email,
                        'portal_enabled' => $account->is_active,
                    ],
                    'portal_enabled' => $account->is_active,
                    'password_set' => ! empty($data['password']),
                ]);
            });
        } catch (\Throwable $exception) {
            foreach ($uploads as $path) {
                UploadStorage::deletePrivate($path);
            }
            throw $exception;
        }

        foreach ($replaced as $path) {
            UploadStorage::deletePrivate($path);
        }

        return redirect()->route('admin.vendors.index')->with('success', __('vendors.saved'));
    }
}
