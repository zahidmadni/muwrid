<section class="mawrid-shell mawrid-section" aria-labelledby="compare-packages">
    <div class="mawrid-comparison-sheet">
        <header class="mawrid-compare-heading">
            <span class="mawrid-compare-mark"><x-icon name="grid" size="18"/></span>
            <h2 id="compare-packages">{{ $arabic ? 'مقارنة الباقات' : 'Compare packages' }}</h2>
        </header>
        <div class="mawrid-package-table" role="region" aria-labelledby="compare-packages" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ $arabic ? 'الميزة' : 'Feature' }}</th>
                        @foreach($plans as $key => $plan)
                            <th scope="col" @class(['mawrid-compare-featured' => $plan->featured])>{{ $arabic ? $plan->name_ar : $plan->name_en }}</th>
                        @endforeach
                    </tr>
                </thead>
                @foreach(collect($comparison)->groupBy(3) as $group => $rows)
                    <tbody>
                        <tr class="mawrid-compare-group">
                            <th scope="rowgroup" colspan="{{ count($plans) + 1 }}">
                                <div data-pricing-comparison-group>{{ config('pricing.comparison_groups.'.$group)[$arabic ? 1 : 0] }}</div>
                            </th>
                        </tr>
                        @foreach($rows as [$label, $labelAr, $values])
                            <tr id="pricing-{{ $group }}-{{ $loop->index }}" data-pricing-comparison-row>
                                <th scope="row">{{ $arabic ? $labelAr : $label }}</th>
                                @foreach($plans as $key => $plan)
                                    @php
                                        $value = $values[$key];
                                    @endphp
                                    <td @class(['mawrid-compare-featured' => $plan->featured])>
                                        @if(is_int($value))
                                            <strong><x-localized-number :value="$value"/></strong>
                                        @elseif($value === 'Yes' || $value === 'No')
                                            <span @class(['mawrid-compare-availability', 'mawrid-compare-available' => $value === 'Yes'])>
                                                @if($value === 'Yes')
                                                    <x-icon name="check" size="14"/>
                                                @else
                                                    <span aria-hidden="true">–</span>
                                                @endif
                                                {{ $arabic ? $valuesAr[$value] : $value }}
                                            </span>
                                        @else
                                            {{ $arabic ? $valuesAr[$value] : $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
        @if($plans->contains(fn ($plan) => $plan->user_limit === null || $plan->price_from))
            <p class="mawrid-compare-note">{{ $arabic ? '* يخضع عدد المستخدمين غير المحدود لاتفاقية الباقة وشروط الاستخدام العادل. يتحدد السعر النهائي وفق متطلبات الشركة، وتخضع التكاملات للتقييم الفني. قد تُسعّر الزيادات في المستخدمين والمواقع بشكل منفصل.' : '* Unlimited users are subject to the package agreement and fair-use terms. Final pricing depends on company requirements, and integrations require a technical assessment. Additional users and locations may be quoted separately.' }}</p>
        @endif
    </div>
</section>
