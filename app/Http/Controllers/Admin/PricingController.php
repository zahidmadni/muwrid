<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\PricingAddOn;
use App\Models\PricingPlan;
use App\Services\PublicPricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PricingController extends Controller
{
    public function index(Request $request, PublicPricing $pricing): View
    {
        if (! Schema::hasTable('pricing_plans') || ! Schema::hasTable('pricing_add_ons')) {
            return view('admin.pricing.setup');
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'published', 'disabled'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = match ($filters['status'] ?? null) {
            'published' => 'active',
            'disabled' => 'inactive',
            default => $filters['status'] ?? null,
        };
        $plans = PricingPlan::query()->orderBy('position')->orderBy('id');

        if ($search !== '') {
            $plans->where(fn ($query) => $query
                ->where('name_en', 'like', '%'.$search.'%')
                ->orWhere('name_ar', 'like', '%'.$search.'%')
                ->orWhere('code', 'like', '%'.$search.'%'));
        }
        if ($status !== null) {
            $plans->withActiveStatus($status === 'active');
        }

        $comparisonPlans = $pricing->plans();

        return view('admin.pricing.index', [
            'plans' => $plans->paginate(15, pageName: 'plans')->withQueryString(),
            'addOns' => PricingAddOn::orderBy('group_id')->orderBy('position')->orderBy('id')->paginate(15, pageName: 'add_ons')->withQueryString(),
            'comparisonPlans' => $comparisonPlans,
            'comparisonRows' => $pricing->comparison($comparisonPlans),
            'totalPlans' => PricingPlan::count(),
            'featuredPlans' => PricingPlan::where('featured', true)->count(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function planForm(Request $request, ?PricingPlan $plan = null): View
    {
        $changes = $plan === null ? null : AdminAction::query()
            ->whereMorphedTo('subject', $plan)
            ->where('action', 'pricing.plan.saved')
            ->with('actor:id,name')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'history_page')->fragment('plan-history');

        $template = $changes !== null && $request->header('X-Plan-History') === '1'
            ? 'admin.pricing.plan-history'
            : 'admin.pricing.plan';

        return view($template, [
            'plan' => $plan ?? new PricingPlan(['published' => true, 'active' => true, 'position' => 100]),
            'arabic' => app()->isLocale('ar'),
            'languages' => ['en' => __('English'), 'ar' => __('Arabic')],
            'changes' => $changes,
            'rows' => collect(config('pricing.comparison'))->except(['users', 'locations']),
            'values' => config('pricing.values_ar'),
        ]);
    }

    public function savePlan(Request $request, ?PricingPlan $plan = null): RedirectResponse
    {
        $editing = $plan !== null;
        $plan ??= new PricingPlan;
        $rules = [
            'price' => 'required|integer|between:0,9999999',
            'price_from' => 'required|boolean',
            'credit_limit' => 'sometimes|required|numeric|decimal:0,2|between:0,9999999999.99',
            'featured' => 'required|boolean',
            'active' => 'required_without:published|boolean',
            'published' => 'sometimes|boolean',
            'position' => 'required|integer|between:0,999999',
            'user_limit' => 'nullable|integer|between:1,999999',
            'inventory_limit' => 'required|integer|between:0,999999',
            'comparison' => 'required|array',
        ];
        if (! $plan->exists) {
            $rules['code'] = ['required', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:pricing_plans,code'];
        }
        foreach (['en', 'ar'] as $locale) {
            $rules += [
                "name_$locale" => 'required|string|max:120',
                "audience_$locale" => 'required|string|max:200',
                "action_$locale" => 'required|string|max:80',
                "features_$locale" => 'required|string|max:5000',
            ];
        }

        $comparisonKeys = collect(config('pricing.comparison'))->except(['users', 'locations'])->keys()->all();
        foreach ($comparisonKeys as $key) {
            $rules["comparison.$key"] = ['required', Rule::in(array_keys(config('pricing.values_ar')))];
        }

        $data = $request->validate($rules);
        $features = [];
        foreach (['en', 'ar'] as $locale) {
            $features[$locale] = collect(preg_split('/\R/u', $data["features_$locale"]))
                ->map('trim')->filter(fn (string $line) => $line !== '')->values();
            unset($data["features_$locale"]);
        }
        if ($features['en']->isEmpty() || $features['en']->count() !== $features['ar']->count()) {
            throw ValidationException::withMessages(['features_ar' => __('Enter the same number of feature lines in English and Arabic.')]);
        }

        $data['active'] = (bool) ($data['active'] ?? $data['published']);
        $data['published'] = $data['active'];
        $data['features'] = $features['en']->zip($features['ar'])->map->all()->all();
        $data['comparison'] = array_intersect_key($data['comparison'], array_flip($comparisonKeys));
        $data['price_from'] = (int) $data['price'] > 0 && (bool) $data['price_from'];
        $this->save($plan, $data, 'pricing.plan');

        if ($editing) {
            return to_route('admin.pricing.plans.edit', $plan)->with('success', __('dashboard.pricing_plan_updated'));
        }

        return to_route('admin.pricing.index')->with('success', __('Pricing plan saved.'));
    }

    public function addOnForm(?PricingAddOn $addOn = null): View
    {
        return view('admin.pricing.add-on', [
            'addOn' => $addOn ?? new PricingAddOn(['published' => true, 'position' => 100, 'price_type' => 'annual']),
            'groups' => config('pricing.add_ons'),
        ]);
    }

    public function saveAddOn(Request $request, ?PricingAddOn $addOn = null): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => 'required|string|max:160',
            'name_ar' => 'required|string|max:160',
            'group_id' => ['required', Rule::in(array_keys(config('pricing.add_ons')))],
            'price_type' => ['required', Rule::in(['annual', 'fixed', 'from', 'quote'])],
            'price' => 'exclude_if:price_type,quote|required|integer|between:0,9999999',
            'published' => 'required|boolean',
            'position' => 'required|integer|between:0,999999',
        ]);
        $data['price'] ??= null;
        $this->save($addOn ?? new PricingAddOn, $data, 'pricing.add_on');

        return to_route('admin.pricing.index')->with('success', __('Pricing add-on saved.'));
    }

    public function deletePlan(PricingPlan $plan): RedirectResponse
    {
        return $this->delete($plan, 'pricing.plan');
    }

    public function deleteAddOn(PricingAddOn $addOn): RedirectResponse
    {
        return $this->delete($addOn, 'pricing.add_on');
    }

    private function save(Model $entry, array $data, string $action): void
    {
        DB::transaction(function () use ($entry, $data, $action) {
            if ($entry instanceof PricingPlan && ! empty($data['featured'])) {
                $previous = PricingPlan::where('featured', true);
                if ($entry->exists) {
                    $previous->whereKeyNot($entry->getKey());
                }
                $previousPlan = $previous->lockForUpdate()->first();
                if ($previousPlan !== null) {
                    $previousPlan->update(['featured' => false]);
                    AdminAction::record('pricing.plan.saved', $previousPlan, 'Updated public pricing.', [
                        'before' => ['featured' => true],
                        'after' => ['featured' => false],
                    ]);
                }
            }

            $record = $entry->exists ? $entry->newQuery()->lockForUpdate()->findOrFail($entry->getKey()) : $entry;
            $before = $record->exists ? $record->only(array_keys($data)) : [];
            $record->fill($data)->save();
            AdminAction::record($action.'.saved', $record, 'Updated public pricing.', [
                'before' => $before,
                'after' => $record->only(array_keys($data)),
            ]);
        }, 3);
    }

    private function delete(Model $entry, string $action): RedirectResponse
    {
        DB::transaction(function () use ($entry, $action) {
            $record = $entry->newQuery()->lockForUpdate()->findOrFail($entry->getKey());
            AdminAction::record($action.'.deleted', $record, 'Deleted public pricing entry.', ['before' => $record->toArray()]);
            $record->delete();
        });

        return to_route('admin.pricing.index')->with('success', __('Pricing entry deleted.'));
    }
}
