# Backend API Configuration

This is a guide for configuring your Laravel backend to work with the frontend API client.

## CORS Configuration

Make sure your `config/cors.php` is properly configured to allow frontend requests:

```php
// config/cors.php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    
    'allowed_methods' => ['*'],
    
    'allowed_origins' => [
        'http://localhost:8081',   // Expo web
        'http://localhost:19000',  // Expo development
        'http://localhost:19001',  // Expo development
        'http://127.0.0.1:8081',
        'http://127.0.0.1:19000',
        'http://127.0.0.1:19001',
        // Add your production frontend URL
    ],
    
    'allowed_origins_patterns' => [],
    
    'allowed_headers' => ['*'],
    
    'exposed_headers' => [],
    
    'max_age' => 0,
    
    'supports_credentials' => true,
];
```

## API Endpoints

The frontend expects these endpoints (adjust to your actual routes):

### Authentication
```
POST /api/login
POST /api/register
POST /api/logout
POST /api/refresh
GET  /api/user (current authenticated user)
```

### Users
```
GET    /api/users/{id}
GET    /api/users/{id}/posts
PUT    /api/user (update current user)
POST   /api/users/{id}/follow
POST   /api/users/{id}/unfollow
```

### Posts
```
GET    /api/posts
POST   /api/posts
DELETE /api/posts/{id}
POST   /api/posts/{id}/like
POST   /api/posts/{id}/unlike
GET    /api/posts/{id}/comments
POST   /api/posts/{id}/comments
```

## Example Laravel Routes

Add these to your `routes/api.php`:

```php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::get('/user', [AuthController::class, 'user']);
    
    // User routes
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/users/{user}/posts', [UserController::class, 'posts']);
    Route::put('/user', [UserController::class, 'update']);
    Route::post('/users/{user}/follow', [UserController::class, 'follow']);
    Route::post('/users/{user}/unfollow', [UserController::class, 'unfollow']);
    
    // Post routes
    Route::apiResource('posts', PostController::class);
    Route::post('/posts/{post}/like', [PostController::class, 'like']);
    Route::post('/posts/{post}/unlike', [PostController::class, 'unlike']);
    Route::get('/posts/{post}/comments', [PostController::class, 'comments']);
    Route::post('/posts/{post}/comments', [PostController::class, 'storeComment']);
});
```

## Setup Sanctum for API Authentication

If you're using Sanctum (Laravel's default API auth):

1. **Install Sanctum** (usually pre-installed in Laravel 11):
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

2. **Update User model**:
```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    // ...
}
```

3. **Update config/auth.php**:
```php
'guards' => [
    'api' => [
        'driver' => 'sanctum',
        'provider' => 'users',
    ],
],
```

## Example Authentication Controller

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken('auth-token')->plainTextToken,
            'user' => $user,
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|min:8',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'token' => $user->createToken('auth-token')->plainTextToken,
            'user' => $user,
        ], 201);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    public function user(Request $request)
    {
        return response()->json($request->user());
    }

    public function refresh(Request $request)
    {
        return response()->json([
            'token' => $request->user()->createToken('auth-token')->plainTextToken,
        ]);
    }
}
```

## Testing Your API

Use a tool like Postman or the REST Client VS Code extension to test your endpoints before using them from the frontend.

Example test request:
```
POST http://localhost:8000/api/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

## Production Setup

Before deploying to production:

1. Update `EXPO_PUBLIC_API_URL` with your production API URL
2. Update CORS origins in Laravel config
3. Use HTTPS for all API calls
4. Set up proper environment variables for both frontend and backend
5. Configure Laravel's APP_DEBUG to false
