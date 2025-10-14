<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Hash;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class Authcontroller extends Controller
{
    //

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|confirmed|max:20|min:8',

        ]);

        $user = User::Create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role ?? 'tasker',
        ]);

        $user->sendEmailVerificationNotification();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(
            ['user' => $user, 'auth_token' => $token, 'message' => 'user created successfully']
        );
    }


    // public function verifyEmail(EmailVerificationRequest $request){
    //     $request->fulfill();
    //     return response()->json([
    //          "message" => "email verified successfully"
    //     ]);

    // }




    public function verifyEmail(Request $request)
    {
        $user = User::find($request->route('id'));

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            return response()->json(['message' => 'Invalid verification link'], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified']);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return response()->json(['message' => 'Email verified successfully']);
    }


    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.'], 400);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification email resent.']);
    }






    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:8'
        ]);
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(
                [
                    'message' => 'Invalid Credentials'
                ],
                401
            );
        }

        // Check if email is verified
        if (!$user->email_verified_at) {
            return response()->json(
                [
                    'message' => 'Please verify your email address before logging in'
                ],
                403
            );
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'auth_token' => $token,
            'message' => 'logged in successfully'
        ]);
    }


    // public function logout(Request $request){
    //     $request->User()->tokens()->delete();
    //     return response()->json([
    //         'message' => 'Logged out successfully'
    //     ]);
    // }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }


    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'string|min:8|required',
            'new_password' => 'required|min:8|string|confirmed'
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {

            return response()->json([
                'message' => 'current password is incorrect'
            ], 400);
            # code...
        };

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        $user->tokens()->delete();

        $new_token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'password changed successfully',
            'token' => $new_token,
        ], 200);
    }


    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $status = Password::sendResetLink($request->only('email'));


        return $status === Password::RESET_LINK_SENT
            ? response()->json([
                'message' => "password rest link sent to your email successfully"
            ]) : response()->json([
                'message' => "Unable to send reset link"
            ], 500);
    }


    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|string|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json([
                'message' => 'password changed successfully'
            ]) : response()->json([
                'message' => 'invalid token or email'
            ]);
    }

    public function checkEmailVerification(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'User not found',
                'is_verified' => false
            ], 404);
        }

        return response()->json([
            'is_verified' => !is_null($user->email_verified_at),
            'email' => $user->email,
            'verified_at' => $user->email_verified_at,
            'message' => $user->email_verified_at 
                ? 'Email is verified' 
                : 'Email is not verified'
        ]);
    }


    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|confirmed|min:8',
            'avatar' => 'sometimes|file|image|max:2048',
        ]);

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            if (!$file->isValid()) {
                return response()->json(['message' => 'Invalid file upload'], 400);
            }
            $avatarPath = $file->store('avatars', 'public');
            if (!$avatarPath) {
                return response()->json(['message' => 'Failed to upload avatar'], 500);
            }
            $user->avatar = $avatarPath;
        }

        // Handle password change
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
            $user->tokens()->delete();
        }

        // Update other fields
        $user->fill($request->only('name', 'email'));
        $user->save();

        // Always return full avatar URL with app domain or null
        $avatarUrl = $user->avatar ? url(asset('storage/' . $user->avatar)) : null;

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $avatarUrl,
            ],
        ]);
    }
}
