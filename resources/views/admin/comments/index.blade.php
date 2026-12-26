@extends('admin.layout')

@section('title', 'Bình luận')

@section('content')
<div class="card max-w-5xl mx-auto p-6">
    <h2 class="text-2xl font-bold mb-6">Bình luận mới nhất</h2>
    @forelse ($comments as $comment)
        <div class="flex items-start gap-4 border-t py-3">
            @if (isset(\App\Models\Comment::STICKERS[$comment->sticker]))
                <img src="{{ asset("stickers/{$comment->sticker}.svg") }}" alt="{{ \App\Models\Comment::STICKERS[$comment->sticker] }}" class="w-14">
            @endif
            <div class="flex-1 min-w-0">
                <p class="text-sm text-gray-600">
                    <b class="text-gray-900">{{ $comment->name }}</b>{{ $comment->user_id ? '' : ' (khách)' }}{{ $comment->replyTo ? ' trả lời ' . $comment->replyTo->name : '' }}
                    ở <a href="{{ route('comments.show', $comment) }}" class="text-blue-700 underline">{{ $comment->manga->title }}</a>{{ $comment->chapter ? ', chương ' . $comment->chapter->number : '' }},
                    {{ $comment->created_at->locale('vi')->diffForHumans() }}
                    @if ($comment->user_id !== auth()->id() && (!$seenAt || $comment->created_at->gt($seenAt)))
                        <span class="chip chip-new">Mới</span>
                    @endif
                </p>
                <p class="whitespace-pre-line break-words">{{ $comment->body }}</p>
                <a href="{{ route('comments.show', $comment) }}" class="text-sm text-blue-700 underline">Mở để trả lời</a>
            </div>
            <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST" onsubmit="return confirm('{{ $comment->parent_id ? 'Xoá câu trả lời này?' : 'Xoá bình luận này và mọi câu trả lời bên dưới?' }}')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Xoá</button>
            </form>
        </div>
    @empty
        <p>Chưa có bình luận nào.</p>
    @endforelse
    <div class="mt-6">{{ $comments->links() }}</div>
</div>
@endsection
