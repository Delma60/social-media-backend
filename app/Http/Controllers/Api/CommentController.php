<?php

namespace App\Http\Controllers\Api;

use App\Models\Comment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CommentController extends Controller
{
    /**
     * Toggle like on a comment.
     */
    public function toggleLike(Comment $comment)
    {
        $user = auth('api')->user();
        $isLiked = $comment->toggleLike($user);

        return response()->json([
            'success' => true,
            'message' => $isLiked ? 'Comment liked' : 'Comment unliked',
            'data' => [
                'is_liked' => $isLiked,
                'likes_count' => $comment->likes_count,
            ],
        ]);
    }

    /**
     * Update a comment.
     */
    public function update(Request $request, Comment $comment)
    {
        // Check authorization
        if ($comment->user_id !== auth('api')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $comment->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Comment updated successfully',
            'data' => $comment,
        ]);
    }

    /**
     * Delete a comment.
     */
    public function destroy(Comment $comment)
    {
        // Check authorization
        if ($comment->user_id !== auth('api')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $comment->post->decrement('comments_count');
        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully',
        ]);
    }
}
