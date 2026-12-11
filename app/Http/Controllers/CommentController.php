<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index()
    {
        $comments = Comment::with('user:id,name')
            ->latest()
            ->get()
            ->map(fn (Comment $comment) => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at,
                'user' => ['name' => $comment->user->name],
            ]);

        return response()->json(['comments' => $comments]);
    }

// public function index()
// {
//     $comments = \App\Models\Comment::latest()->get();

//     return view('comments.index', compact('comments'));
// }

    public function store(Request $request)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $comment = $request->user()->comments()->create($data);
        $comment->load('user:id,name');

        return response()->json([
            'comment' => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at,
                'user' => ['name' => $comment->user->name],
            ],
        ], 201);
    }
}
