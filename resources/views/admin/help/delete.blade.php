<details class="panel panel-body">
    <summary>{{ __('Delete') }}</summary>
    <form method="POST" action="{{ $url }}" class="form-stack">
        @csrf
        @method('DELETE')
        <p>{{ $description }}</p>
        <div><button class="btn btn-light" type="submit">{{ __('Confirm deletion') }}</button></div>
    </form>
</details>
