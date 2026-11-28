@foreach($groups as $group => $permissions)
    <fieldset>
        <legend>{{ __($group) }}</legend>
        @foreach($permissions as $permission)
            <label class="check-row">
                <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked($selected->contains($permission))>
                <span>{{ __('platform-access.permissions.'.$permission) }}</span>
            </label>
        @endforeach
    </fieldset>
@endforeach
