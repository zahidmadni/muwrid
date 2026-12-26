{{-- Side panel with the latest activity. admin-customer-manage.js refreshes the list after a save or reset. --}}
<dialog id="customer-activity" class="customer-activity" aria-labelledby="customer-activity-title">
    <header>
        <div><h2 id="customer-activity-title" tabindex="-1" autofocus>{{ __('buyer-activity.button') }}</h2><p data-customer-live="activity-name"><bdi>{{ $member->name }}</bdi></p></div>
        <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" size="18"/></button>
    </header>
    <div class="customer-activity-list" data-customer-live="activity">
        @if($recentActivity->isEmpty())
            <p>{{ __('buyer-activity.none') }}</p>
        @else
            <ol>
                @foreach($recentActivity as $entry)
                    <li>
                        <strong>{{ __('buyer-activity.actions.'.str_replace('.', '_', $entry->action)) }}</strong>
                        @includeWhen($entry->action === 'user.price_changed', 'admin.users.price-change', ['changes' => $entry->changes])
                        <small><bdi>{{ $entry->actor?->name ?? ($entry->action === 'user.password_changed' ? $member->name : __('buyer-activity.system')) }}</bdi> · <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->translatedFormat('d M Y, g:i A') }}</time></small>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
    <footer><a class="btn btn-light" href="{{ route('admin.buyers.activity', ['buyer' => $member->id]) }}">{{ __('buyer-activity.see_all') }}</a></footer>
</dialog>
