@props(['uploadUrl', 'removeUrl'])
@php($user = auth()->user())
<div class="avatar-upload">
    <span class="avatar avatar-large" aria-hidden="true"><x-user-avatar :user="$user"/></span>
    <div class="avatar-upload-body">
        <strong>{{ __('dashboard.profile_photo') }}</strong>
        <small>{{ __('dashboard.profile_photo_hint') }}</small>
        <div class="avatar-upload-actions">
            <form method="POST" action="{{ $uploadUrl }}" enctype="multipart/form-data">
                @csrf
                <label class="btn btn-light btn-small avatar-upload-pick">
                    {{ __('dashboard.upload_photo') }}
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" required onchange="this.form.submit()">
                </label>
            </form>
            @if ($user->avatar_path)
                <form method="POST" action="{{ $removeUrl }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-light btn-small">{{ __('dashboard.remove_photo') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
