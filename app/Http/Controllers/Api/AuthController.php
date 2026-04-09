<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'username' => 'nullable|string|unique:users|max:255',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'] ?? strtolower(explode('@', $validated['email'])[0]),
            'password' => Hash::make($validated['password']),
        ]);

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'success' => true,
            'message' => 'User registered successfully',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Login user.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!$token = JWTAuth::attempt($validated)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => JWTAuth::user(),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Get current authenticated user.
     */
    public function me()
    {
        return response()->json([
            'success' => true,
            'data' => auth('api')->user(),
        ]);
    }

    /**
     * Logout user.
     */
    public function logout()
    {
        JWTAuth::invalidate(JWTAuth::getToken());

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out',
        ]);
    }

    /**
     * Refresh token.
     */
    public function refresh()
    {
        $token = JWTAuth::refresh(JWTAuth::getToken());

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
            ],
        ]);
    }

    /**
     * Generate a handle (username) from name or email.
     */
    public function generateHandle(Request $request)
    {
        Log::info('Generating handle with input:', $request->all());
        $validated = $request->validate([
            'username' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
        ]);

        $input = $validated['username'] ?? $validated['email'] ?? null;

        if (!$input) {
            return response()->json([
                'success' => false,
                'message' => 'Username or email is required',
            ], 400);
        }

        // Generate handle from input
        $handle = $this->generateUniqueHandle($input);

        return response()->json([
            'success' => true,
            'data' => [
                'handle' => $handle,
                'suggestions' => $this->generateHandleSuggestions($input),
            ],
        ]);
    }

    /**
     * Generate a unique handle from a string.
     */
    private function generateUniqueHandle(string $input): string
    {
        // Convert to lowercase and remove special chars
        $handle = strtolower(trim($input));
        
        // If email, take part before @
        if (str_contains($handle, '@')) {
            $handle = explode('@', $handle)[0];
        }

        // Remove spaces and special characters
        $handle = preg_replace('/[^a-z0-9_-]/', '', $handle);
        $handle = preg_replace('/[-_]+/', '_', $handle);
        $handle = trim($handle, '_');

        // Ensure it's not empty
        if (empty($handle)) {
            $handle = 'user_' . uniqid();
        }

        // Check uniqueness
        $originalHandle = $handle;
        $counter = 1;
        while (User::where('username', $handle)->exists()) {
            $handle = $originalHandle . $counter;
            $counter++;
        }

        return "@" . $handle;
    }

    /**
     * Generate multiple handle suggestions.
     */
    private function generateHandleSuggestions(string $input, int $count = 5): array
    {
        $suggestions = [];
        $base = strtolower(trim($input));

        // If email, take part before @
        if (str_contains($base, '@')) {
            $base = explode('@', $base)[0];
        }

        // Remove special characters
        $base = preg_replace('/[^a-z0-9_-]/', '', $base);
        $base = preg_replace('/[-_]+/', '_', $base);
        $base = trim($base, '_');

        if (empty($base)) {
            $base = 'user';
        }

        // Generate variations
        $suggestions[] = $this->generateUniqueHandle($base);

        // Add variations
        $variations = [
            $base . '_official',
            $base . date('Y'),
            $base . '_' . rand(1000, 9999),
            'the_' . $base,
            $base . '_pro',
        ];

        foreach ($variations as $variation) {
            if (!User::where('username', $variation)->exists()) {
                $suggestions[] = $variation;
                if (count($suggestions) >= $count) {
                    break;
                }
            }
        }

        // Fill remaining with generic suggestions if needed
        while (count($suggestions) < $count) {
            $unique = $base . '_' . uniqid();
            if (!User::where('username', $unique)->exists()) {
                $suggestions[] = $unique;
            }
        }

        return array_slice($suggestions, 0, $count);
    }
}
