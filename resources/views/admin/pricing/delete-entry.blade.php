<details class="panel panel-body">
    <summary>{{ __('Delete this pricing entry') }}</summary>
    <form method="POST" action="{{ $deleteUrl }}" class="form-stack">
        @csrf
        @method('DELETE')
        <p>{{ __('Deleting removes this entry from public pricing. To hide it temporarily, disable it instead.') }}</p>
        <div><button type="submit" class="btn btn-light">{{ __('Confirm deletion') }}</button></div>
    </form>
</details>
