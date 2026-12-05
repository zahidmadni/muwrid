<details class="panel panel-body">
    <summary>{{ __('dashboard.delete_this_pricing_entry') }}</summary>
    <form method="POST" action="{{ $deleteUrl }}" class="form-stack">
        @csrf
        @method('DELETE')
        <p>{{ __('dashboard.deleting_removes_this_entry_from_public_pricing_to_hide_it_temporarily_disable_it_instead') }}</p>
        <div><button type="submit" class="btn btn-light">{{ __('dashboard.confirm_deletion') }}</button></div>
    </form>
</details>
