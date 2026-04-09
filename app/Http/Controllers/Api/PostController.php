<?php

namespace App\Http\Controllers\Api;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PostController extends Controller
{
    /**
     * Get all posts with pagination.
     */
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 15);

        $posts = Post::with('user')
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        // Add is_liked attribute to each post
        if (auth('api')->check()) {
            $user = auth('api')->user();
            $posts->getCollection()->transform(function ($post) use ($user) {
                $post->is_liked = $post->isLikedBy($user);
                return $post;
            });
        }

        return response()->json([
            'success' => true,
            'data' => $posts->items(),
            'pagination' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
                'from' => $posts->firstItem(),
                'to' => $posts->lastItem(),
            ],
        ]);
    }

    /**
     * Store a newly created post.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string|max:5000',
            'image_url' => 'nullable|string|url',
        ]);

        $post = auth('api')->user()->posts()->create($validated);
        $post->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Post created successfully',
            'data' => $post,
        ], 201);
    }

    /**
     * Get a single post.
     */
    public function show(Post $post)
    {
        $post->load('user', 'comments.user');

        if (auth('api')->check()) {
            $user = auth('api')->user();
            $post->is_liked = $post->isLikedBy($user);
        }

        return response()->json([
            'success' => true,
            'data' => $post,
        ]);
    }

    /**
     * Update a post.
     */
    public function update(Request $request, Post $post)
    {
        // Check authorization
        if ($post->user_id !== auth('api')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:5000',
        ]);

        $post->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Post updated successfully',
            'data' => $post,
        ]);
    }

    /**
     * Delete a post.
     */
    public function destroy(Post $post)
    {
        // Check authorization
        if ($post->user_id !== auth('api')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post deleted successfully',
        ]);
    }

    /**
     * Toggle like on a post.
     */
    public function toggleLike(Post $post)
    {
        $user = auth('api')->user();
        $isLiked = $post->toggleLike($user);

        return response()->json([
            'success' => true,
            'message' => $isLiked ? 'Post liked' : 'Post unliked',
            'data' => [
                'is_liked' => $isLiked,
                'likes_count' => $post->likes_count,
            ],
        ]);
    }

    /**
     * Get comments for a post.
     */
    public function comments(Post $post)
    {
        $comments = $post->comments()
            ->with('user')
            ->latest()
            ->get();

        // Add is_liked attribute
        if (auth('api')->check()) {
            $user = auth('api')->user();
            $comments->transform(function ($comment) use ($user) {
                $comment->is_liked = $comment->isLikedBy($user);
                return $comment;
            });
        }

        return response()->json([
            'success' => true,
            'data' => $comments,
        ]);
    }

    /**
     * Store a comment on a post.
     */
    public function storeComment(Request $request, Post $post)
    {
        $validated = $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $comment = $post->comments()->create([
            'user_id' => auth('api')->id(),
            'content' => $validated['content'],
        ]);

        $comment->load('user');
        $post->increment('comments_count');

        return response()->json([
            'success' => true,
            'message' => 'Comment added successfully',
            'data' => $comment,
        ], 201);
    }
}
