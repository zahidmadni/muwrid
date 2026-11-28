<div class="mawrid-package-grid">
    @foreach($pricingPlans as $plan)
        <article class="mawrid-plan">
            <h3>{{ app()->isLocale('ar') ? $plan->name_ar : $plan->name_en }}</h3>
            <p class="mawrid-plan-price">
                @if($plan->price_from){{ app()->isLocale('ar') ? 'ابتداءً من' : 'From' }}@endif
                <x-package-price :amount="$plan->price"/>
            </p>
        </article>
    @endforeach
</div>
