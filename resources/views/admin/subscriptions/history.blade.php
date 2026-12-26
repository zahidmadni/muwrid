<section class="subscription-history" @if($showHistoryHeading ?? true) aria-labelledby="subscription-history-title" @else aria-label="{{ __('buyers.subscription_history') }}" @endif>
    @if($showHistoryHeading ?? true)
    <h3 id="subscription-history-title"><x-icon name="clock" size="16"/> {{ __('buyers.subscription_history') }}</h3>
    @endif
    @if($subscriptionHistory->isEmpty())
        <p>{{ __('buyers.no_subscription_history') }}</p>
    @else
        @php
            $packages = \App\Models\PricingPlan::packages();
        @endphp
        <ol>
            @foreach($subscriptionHistory as $change)
                @php
                    $before = data_get($change->changes, 'before.plan');
                    $after = data_get($change->changes, 'after.plan');
                    $extendedUntil = data_get($change->changes, 'after.access_granted_until');
                @endphp
                <li>
                    <div>
                        <strong>
                            @if($before && $after && $before !== $after)
                                {{ __('buyers.plan_changed', [
                                    'before' => __($packages[$before]['name'] ?? $before),
                                    'after' => __($packages[$after]['name'] ?? $after),
                                ]) }}
                            @elseif($change->action === 'subscription.renewed' && $extendedUntil)
                                {{ __('subscriptions.extended_until', ['date' => \Illuminate\Support\Carbon::parse($extendedUntil)->translatedFormat('d M Y')]) }}
                            @else
                                {{ __('buyers.subscription_access_updated') }}
                            @endif
                        </strong>
                        <time datetime="{{ $change->created_at->toIso8601String() }}">{{ $change->created_at->translatedFormat('d M Y, H:i') }}</time>
                    </div>
                    @if($before && $after && $before !== $after && $extendedUntil)
                        <p>{{ __('subscriptions.extended_until', ['date' => \Illuminate\Support\Carbon::parse($extendedUntil)->translatedFormat('d M Y')]) }}</p>
                    @endif
                    <p>{{ __('subscriptions.changed_by', ['name' => $change->actor?->name ?? __('subscriptions.actor_unavailable')]) }}</p>
                    @if(data_get($change->changes, 'reason'))
                        <p>{{ data_get($change->changes, 'reason') }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
