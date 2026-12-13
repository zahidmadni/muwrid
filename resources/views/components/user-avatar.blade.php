@props(['user'])
@if ($url = $user->avatarUrl())<img src="{{ $url }}" alt="" class="user-avatar-image">@else{{ $user->initials() }}@endif
