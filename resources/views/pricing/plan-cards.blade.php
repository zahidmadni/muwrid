<section class="mawrid-package-plans" id="plans" aria-labelledby="pricing-heading">
    <div class="mawrid-shell mawrid-section">
        <header class="mawrid-pricing-masthead">
            <div>
                <h1 id="pricing-heading">{{ $arabic ? 'باقات اشتراك مورد' : 'Mawrid subscription packages' }}</h1>
                <p>{{ $arabic ? 'الأسعار بالريال السعودي. الاشتراكات المدفوعة سنوية والأسعار لا تشمل ضريبة القيمة المضافة.' : 'Prices are in Saudi riyals. Paid subscriptions are annual and prices exclude VAT.' }}</p>
            </div>
            @if($plans->isNotEmpty())
            <nav class="mawrid-pricing-jump" aria-label="{{ $arabic ? 'أدوات اختيار الباقة' : 'Plan selection tools' }}">
                <a href="#compare-packages">
                    <span class="mawrid-pricing-jump-icon"><x-icon name="grid" size="17"/></span>
                    <span>{{ $arabic ? 'قارن الباقات' : 'Compare packages' }}</span>
                    <span class="mawrid-pricing-jump-direction" aria-hidden="true">↓</span>
                </a>
            </nav>
            @endif
        </header>
        <div class="mawrid-package-grid">
            @forelse($plans as $key => $plan)
                @php
                    $featured = $plan->featured;
                    $users = $comparison['users'][2][$key];
                    $locations = $plan->inventory_limit;
                @endphp
                <article class="mawrid-package" id="package-{{ $key }}" data-plan="{{ $key }}" @if($featured) data-featured @endif>
                    <div class="mawrid-package-heading">
                        <h2>{{ $arabic ? $plan->name_ar : $plan->name_en }}</h2>
                        @if($featured)
                            <span class="mawrid-package-recommendation" data-recommendation="default">
                                <span class="mawrid-package-recommendation-mark"><x-icon name="spark" size="14"/></span>
                                <span>{{ $arabic ? 'الباقة الموصى بها' : 'Recommended' }}</span>
                            </span>
                        @endif
                    </div>
                    <p>{{ $arabic ? $plan->audience_ar : $plan->audience_en }}</p>
                    <p class="mawrid-package-price">
                        @if($plan->price_from){{ $arabic ? 'ابتداءً من' : 'From' }}@endif
                        <x-package-price :amount="$plan->price"/>
                    </p>
                    <dl class="mawrid-package-limits">
                        <div>
                            <dt><x-icon name="users" size="15"/> {{ $arabic ? 'المستخدمون' : 'Users' }}</dt>
                            <dd>@if(is_int($users))<x-localized-number :value="$users"/>@else{{ $arabic ? $valuesAr[$users] : $users }}@endif</dd>
                        </div>
                        <div>
                            <dt><x-icon name="box" size="15"/> {{ $arabic ? 'مواقع المخزون' : 'Inventory locations' }}</dt>
                            <dd><x-localized-number :value="$locations"/></dd>
                        </div>
                    </dl>
                    <a class="mawrid-button {{ $featured ? '' : 'outline' }}" href="{{ route('contact', ['package' => $key]) }}#mawrid-inquiry-slot">
                        <span>{{ $arabic ? $plan->action_ar : $plan->action_en }}</span>
                        <x-icon name="arrow" size="17"/>
                    </a>
                    <ul class="mawrid-package-features" role="list">
                        @foreach($plan->features as $feature)
                            <li><x-icon name="check" size="15"/> <span>{{ $feature[$arabic ? 1 : 0] }}</span></li>
                        @endforeach
                    </ul>
                </article>
            @empty
                <p>{{ $arabic ? 'لا توجد باقات منشورة حاليًا.' : 'No packages are currently published.' }}</p>
            @endforelse
        </div>
    </div>
</section>
