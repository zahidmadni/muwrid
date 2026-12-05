@php
    $fieldLabels = [
        'code' => __('dashboard.package_code'),
        'position' => __('dashboard.display_order'),
        'price' => __('dashboard.annual_price_in_saudi_riyals'),
        'credit_limit' => __('dashboard.package_credit_limit_sar'),
        'price_from' => __('dashboard.display_as_a_starting_price'),
        'active' => __('dashboard.active'),
        'featured' => __('dashboard.recommend_this_plan'),
        'user_limit' => __('dashboard.user_limit'),
        'inventory_limit' => __('dashboard.inventory_location_limit'),
        'features' => __('dashboard.plan_benefits'),
    ];

    foreach ($languages as $locale => $language) {
        $fieldLabels['name_'.$locale] = __('dashboard.name').' · '.$language;
        $fieldLabels['audience_'.$locale] = __('dashboard.audience').' · '.$language;
        $fieldLabels['action_'.$locale] = __('dashboard.button_label').' · '.$language;
    }

    foreach ($rows as $key => [$label, $labelAr]) {
        $fieldLabels['comparison.'.$key] = $arabic ? $labelAr : $label;
    }

    $historyValues = static function (array $snapshot): array {
        if (array_key_exists('published', $snapshot)) {
            $snapshot['active'] = (bool) ($snapshot['active'] ?? true) && (bool) $snapshot['published'];
            unset($snapshot['published']);
        }

        foreach ($snapshot['comparison'] ?? [] as $key => $value) {
            $snapshot['comparison.'.$key] = $value;
        }

        unset($snapshot['comparison']);

        return $snapshot;
    };
@endphp

<section id="plan-history" class="pricing-editor-section plan-form-panel" aria-labelledby="plan-history-heading">
    <h2 id="plan-history-heading" tabindex="-1">{{ __('dashboard.plan_recent_changes') }}</h2>
    <p>{{ __('dashboard.plan_recent_changes_description') }}</p>
    @if($changes->isNotEmpty())
        <ul class="plan-history">
            @foreach($changes as $change)
                @php
                    $before = $historyValues($change->changes['before'] ?? []);
                    $after = $historyValues($change->changes['after'] ?? []);
                    $version = $changes->total() - $changes->firstItem() + 1 - $loop->index;
                    $changedFields = array_filter($fieldLabels, static fn ($label, $field) =>
                        array_key_exists($field, $after)
                        && (!array_key_exists($field, $before) || $before[$field] !== $after[$field]),
                        ARRAY_FILTER_USE_BOTH
                    );
                @endphp
                <li>
                    <details class="plan-history-entry" @if($changes->onFirstPage() && $loop->first) open @endif>
                        <summary>
                            <span class="plan-history-actor">
                                <strong>{{ $change->actor?->name ?? __('dashboard.plan_history_system_actor') }}</strong>
                                <time datetime="{{ $change->created_at->toIso8601String() }}"><bdi>{{ $change->created_at->format('Y-m-d H:i') }}</bdi></time>
                            </span>
                            <span class="pricing-editor-count">{{ __('dashboard.plan_history_version', ['version' => $version]) }}</span>
                            <x-icon name="chevron" size="15" class="pricing-editor-directional"/>
                        </summary>
                        @if($changedFields)
                            <div class="table-wrap plan-history-values" tabindex="0" role="region" aria-label="{{ __('dashboard.plan_history_version', ['version' => $version]) }}">
                                <table class="pricing-editor-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">{{ __('dashboard.plan_history_field') }}</th>
                                            <th scope="col">{{ __('dashboard.plan_history_before') }}</th>
                                            <th scope="col">{{ __('dashboard.plan_history_after') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($changedFields as $field => $label)
                                            <tr>
                                                <th scope="row">{{ $label }}</th>
                                                @foreach([$before, $after] as $snapshot)
                                                    <td>
                                                        @php($value = $snapshot[$field] ?? null)
                                                        @if($value === null)
                                                            —
                                                        @elseif(is_bool($value))
                                                            {{ $value ? __('dashboard.plan_history_yes') : __('dashboard.plan_history_no') }}
                                                        @elseif($field === 'features')
                                                            <ul class="plan-history-benefits">
                                                                @foreach($value as [$english, $arabicBenefit])
                                                                    <li><bdi lang="en">{{ $english }}</bdi><bdi lang="ar">{{ $arabicBenefit }}</bdi></li>
                                                                @endforeach
                                                            </ul>
                                                        @elseif(is_int($value))
                                                            <x-localized-number :value="$value"/>
                                                        @else
                                                            <bdi>{{ $arabic && str_starts_with($field, 'comparison.') ? ($values[$value] ?? $value) : $value }}</bdi>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="plan-history-no-changes">{{ __('dashboard.plan_history_no_changes') }}</p>
                        @endif
                    </details>
                </li>
            @endforeach
        </ul>
    @else
        <p>{{ __('dashboard.plan_history_empty') }}</p>
    @endif
    <p class="plan-history-error" role="alert" hidden>{{ __('dashboard.plan_history_load_failed') }}</p>
    @if($changes->hasPages())
        <div class="plan-history-pagination">{{ $changes->links() }}</div>
    @endif
</section>
