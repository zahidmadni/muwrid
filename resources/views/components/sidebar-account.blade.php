@props(['account', 'roleLabel', 'settingsUrl'])
  <div class="platform-sidebar-account">
   <a class="platform-sidebar-profile" href="{{ $settingsUrl }}" aria-label="{{ __('dashboard.settings') }} · {{ $account->name }}" title="{{ $account->name }}">
    <span class="platform-sidebar-avatar" aria-hidden="true"><x-user-avatar :user="$account"/></span>
    <span class="platform-sidebar-identity">
     <strong>{{ $account->name }}</strong>
     <small>{{ $roleLabel }}</small>
    </span>
   </a>
   <form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="icon-button platform-sidebar-logout" aria-label="{{ __('dashboard.sign_out') }}" title="{{ __('dashboard.sign_out') }}"><x-icon name="logout" size="16"/></button>
   </form>
  </div>
