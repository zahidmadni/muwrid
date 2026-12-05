@canany(['subscriptions.renew', 'subscriptions.change-plan'])
    <div class="subscription-actions">
        <button type="button" class="btn btn-primary btn-small" data-dialog-open="subscription-manage">
            @if(isset($manageActionLabel))
                <x-icon name="card" size="16"/> {{ $manageActionLabel }}
            @else
                <x-icon name="arrow" size="16"/> {{ __('dashboard.manage_subscription') }}
            @endif
        </button>

        <dialog id="subscription-manage" class="subscription-action-dialog" aria-labelledby="subscription-manage-title"
            @if(session('open_subscription_package') || $errors->hasAny(['package', 'package_reason', 'package_code', 'renew_until'])) data-dialog-auto-open @endif>
            <header>
                <div class="subscription-dialog-heading">
                    <span class="subscription-dialog-icon"><x-icon name="card" size="21"/></span>
                    <div>
                        <h2 id="subscription-manage-title">
                            <span class="subscription-edit-title">{{ __('dashboard.manage_subscription') }}</span>
                            <span class="subscription-verify-title">{{ __('subscriptions.verify_package') }}</span>
                        </h2>
                        <p><bdi>{{ $company->name }}</bdi></p>
                    </div>
                </div>
                <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" size="18"/></button>
            </header>
            @include('admin.subscriptions.change-package')
        </dialog>
    </div>
@endcanany
