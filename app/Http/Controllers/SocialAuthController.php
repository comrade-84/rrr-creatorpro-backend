<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }
public function handleGoogleCallback()
{
    $googleUser = Socialite::driver('google')->stateless()->user();

    // First try to find the user
    $user = User::where('email', $googleUser->getEmail())->first();

    if ($user) {
        // Check if the user's email is verified
        if (!$user->email_verified_at) {
            return redirect(config('app.frontend_url') . '/login?error=Please verify your email address first');
        }

        // Update existing user without changing their role
        $user->update([
            'name' => $googleUser->getName(),
            'google_id' => $googleUser->getId(),
            'avatar' => $googleUser->getAvatar(),
        ]);
    } else {
        // Create new user with default role
        // Google OAuth users are automatically verified since they logged in through Google
        $user = User::create([
            'email' => $googleUser->getEmail(),
            'name' => $googleUser->getName(),
            'google_id' => $googleUser->getId(),
            'avatar' => $googleUser->getAvatar(),
            'password' => Hash::make(Str::random(24)),
            'email_verified_at' => now(),  // Auto verify Google users
            'role' => 'tasker', // Only set role for new users
        ]);
    }


    Log::info('Google user data:', [
        'name' => $googleUser->getName(),
        'email' => $googleUser->getEmail(),
        'avatar' => $googleUser->getAvatar(),
        'id' => $googleUser->getId(),
    ]);

    
    $token = $user->createToken('auth_token')->plainTextToken;
    
    // ✅ Determine redirect path based on user role
    $frontendUrl = config('app.frontend_url') ?? 'http://localhost:5173';
    
    $redirectPath = match ($user->role) {
        'admin' => '/admin-dashboard',
        'creator' => '/creator-dashboard',
        'tasker' => '/tasker-dashboard',
        default => '/dashboard',
    };
    
    // dd($user);
    return redirect("{$frontendUrl}{$redirectPath}?token={$token}");
}


}
