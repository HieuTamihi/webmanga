<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $seenAt = $user->comments_seen_at;
        $user->forceFill(['comments_seen_at' => now()])->save();

        return view('admin.comments.index', [
            'comments' => Comment::with('manga', 'replyTo:id,name', 'chapter:id,manga_id,number')->latest('id')->paginate(30),
            'seenAt' => $seenAt,
        ]);
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->with('success', 'Đã xoá bình luận');
    }
}
