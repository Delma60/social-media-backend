<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class UserController extends Controller
{
    /**
     * Get a user profile.
     */
    public function show(User $user)
    {
        $user->loadCount('followers', 'following', 'posts');

        if (auth('api')->check()) {
            $authUser = auth('api')->user();
            $user->is_following = $authUser->isFollowing($user);
        }

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    /**
     * Update user profile.
     */
    public function update(Request $request)
    {
        $user = auth('api')->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'bio' => 'nullable|string|max:500',
            'avatar_url' => 'nullable|string|url',
            'cover_url' => 'nullable|string|url',
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => $user,
        ]);
    }

    /**
     * Get user's posts.
     */
    public function posts(User $user, Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 15);

        $posts = $user->posts()
            ->with('user')
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $posts->items(),
            'pagination' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /**
     * Toggle follow a user.
     */
    public function toggleFollow(User $user)
    {
        $authUser = auth('api')->user();

        if ($authUser->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot follow yourself',
            ], 400);
        }

        $isFollowing = $authUser->isFollowing($user);

        if ($isFollowing) {
            $authUser->following()->detach($user->id);
            $isFollowing = false;
        } else {
            $authUser->following()->attach($user->id);
            $isFollowing = true;
        }

        return response()->json([
            'success' => true,
            'message' => $isFollowing ? 'User followed' : 'User unfollowed',
            'data' => [
                'is_following' => $isFollowing,
            ],
        ]);
    }

    /**
     * Get user's followers.
     */
    public function followers(User $user, Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 15);

        $followers = $user->followers()
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $followers->items(),
            'pagination' => [
                'current_page' => $followers->currentPage(),
                'last_page' => $followers->lastPage(),
                'per_page' => $followers->perPage(),
                'total' => $followers->total(),
            ],
        ]);
    }

    /**
     * Get user's following.
     */
    public function following(User $user, Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 15);

        $following = $user->following()
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $following->items(),
            'pagination' => [
                'current_page' => $following->currentPage(),
                'last_page' => $following->lastPage(),
                'per_page' => $following->perPage(),
                'total' => $following->total(),
            ],
        ]);
    }
}
