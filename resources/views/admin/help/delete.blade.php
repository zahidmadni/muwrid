<details class="panel panel-body">
    <summary>{{ __('dashboard.delete') }}</summary>
    <form method="POST" action="{{ $url }}" class="form-stack">
        @csrf
        @method('DELETE')
        <p>{{ $description }}</p>
        <div><button class="btn btn-light" type="submit">{{ __('dashboard.confirm_deletion') }}</button></div>
    </form>
</details>
