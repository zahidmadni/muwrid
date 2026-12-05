<section class="mawrid-shell mawrid-section" aria-labelledby="package-add-ons">
    <div class="mawrid-addon-sheet">
        <header class="mawrid-addon-heading">
            <h2 id="package-add-ons">{{ $arabic ? 'الخدمات الإضافية' : 'Optional add-ons' }}</h2>
        </header>
        <div class="mawrid-addon-groups">
            @foreach($addOnGroups as [$group, $groupAr, $icon, $items])
                <section class="mawrid-addon-group" aria-labelledby="addon-group-{{ $loop->index }}">
                    <h3 id="addon-group-{{ $loop->index }}">
                        <span class="mawrid-addon-icon"><x-icon :name="$icon" size="17"/></span>
                        {{ $arabic ? $groupAr : $group }}
                    </h3>
                    <dl>
                        @foreach($items as $item)
                            <div class="mawrid-addon-line">
                                <dt>{{ $arabic ? $item->name_ar : $item->name_en }}</dt>
                                <dd>
                                    @if($item->price_type === 'quote')
                                        <span class="mawrid-addon-quote">{{ $arabic ? 'عرض سعر مخصص' : 'Custom quotation' }}</span>
                                    @else
                                        @if($item->price_type === 'from')
                                            <span class="mawrid-addon-qualifier">{{ $arabic ? 'ابتداءً من' : 'From' }}</span>
                                        @endif
                                        <x-riyal-amount :amount="$item->price"/>
                                        @if($item->price_type === 'annual')
                                            <span class="mawrid-addon-qualifier">{{ __('site.year') }}</span>
                                        @endif
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
        <footer class="mawrid-addon-footer">
            <a href="{{ route('terms') }}">
                <x-icon name="file" size="16"/>
                {{ $arabic ? 'الشروط والأحكام' : 'Terms and conditions' }}
                <x-icon name="arrow" size="15"/>
            </a>
        </footer>
    </div>
</section>
