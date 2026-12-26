{{-- Shown right after the customer is created. --}}
<section class="cf cf-done" aria-labelledby="cf-done-title">
    <div class="cf-done-body">
        <div class="cf-done-title">
            <span class="cf-emblem"><x-icon name="check" size="20"/></span>
            <div>
                <h2 id="cf-done-title">{{ __('buyer-directory.ready_title', ['name' => $member->name]) }}</h2>
                <p>{{ __('buyer-directory.credentials_hint') }}</p>
            </div>
        </div>
        <dl class="cf-credentials">
            <div><div><dt>{{ __('buyer-directory.email') }}</dt><dd><bdi dir="ltr">{{ $member->email }}</bdi></dd></div></div>
            <div>
                <div><dt>{{ __('buyer-directory.temporary_password') }}</dt><dd class="cf-secret"><bdi dir="ltr" id="temporary-password">{{ $member->temporary_password }}</bdi></dd></div>
                <button type="button" class="cf-copy" data-copy="#temporary-password" data-copied-label="{{ __('buyer-directory.copied') }}">{{ __('buyer-directory.copy') }}</button>
            </div>
        </dl>
    </div>
</section>
