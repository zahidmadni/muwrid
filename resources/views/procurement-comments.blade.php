{{-- Comments and files on a procurement request. Needs $task, $commentRoute, $fileRoute, $bag. --}}
@php($commentErrors = $errors->getBag($bag))
<div class="pa-thread">
    <h3><x-icon name="message"/>{{ __('procurement-actions.conversation') }}</h3>
    @forelse($task->comments as $comment)
        <article @class(['pa-comment', 'pa-comment-'.$comment->side])>
            <header>
                <strong>{{ __('procurement-actions.side_'.$comment->side) }}</strong>
                @if($comment->author)<span>{{ $comment->author->name }}</span>@endif
                <time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->translatedFormat('d M · H:i') }}</time>
            </header>
            @if($comment->body)<p>{{ $comment->body }}</p>@endif
            @if($comment->file_path)
                <a class="pa-file" href="{{ route($fileRoute, [$task->id, $comment->id]) }}"><x-icon name="file"/><bdi>{{ $comment->file_name }}</bdi></a>
            @endif
        </article>
    @empty
        <p class="pa-muted">{{ __('procurement-actions.no_comments') }}</p>
    @endforelse
    <form class="pa-comment-form" method="post" enctype="multipart/form-data" action="{{ route($commentRoute, $task->id) }}">
        @csrf
        <label class="pa-sr" for="comment-body-{{ $task->id }}">{{ __('procurement-actions.comment_placeholder') }}</label>
        <textarea id="comment-body-{{ $task->id }}" name="body" rows="2" maxlength="2000" placeholder="{{ __('procurement-actions.comment_placeholder') }}">{{ $commentErrors->any() ? old('body') : '' }}</textarea>
        <div class="pa-comment-actions">
            <label class="pa-attach"><x-icon name="file"/><span>{{ __('procurement-actions.attach') }}</span>
                <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.xlsx,.xls,.csv,.docx,.doc">
            </label>
            <small class="pa-muted">{{ __('procurement-actions.attach_hint') }}</small>
            <button class="btn btn-small btn-primary">{{ __('procurement-actions.send') }}</button>
        </div>
        @foreach($commentErrors->all() as $message)<p class="pa-error">{{ $message }}</p>@endforeach
    </form>
</div>
