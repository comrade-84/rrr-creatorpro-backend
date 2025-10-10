<?php

use Illuminate\Http\Request;
use function Pest\Laravel\json;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Authcontroller;
use Illuminate\Container\Attributes\Auth;

use App\Http\Controllers\SocialAuthController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

Route::post('/register', [Authcontroller::class, 'register']);
Route::post('/login', [Authcontroller::class, 'login']);
Route::post('/check-emailverification', [Authcontroller::class, 'checkEmailVerification']);
Route::middleware('auth:sanctum')->get('/admin-dashboard', function (Request $request) {
    if ($request->user()->role !== 'admin') {
        return response()->json(['message' => 'Access denied.'], 403);
    }
    return response()->json([
        "message" => "welcome to you route admin"
    ]);
});

Route::get('/email/verify/{id}/{hash}', [Authcontroller::class, 'verifyEmail'])
    ->name('verification.verify');
// Route::post('/logout',[Authcontroller::class, 'logout']);
Route::middleware('auth:sanctum')->post('/logout', [Authcontroller::class, 'logout']);
Route::middleware('auth:sanctum')->post('/change-password',[Authcontroller::class, 'changePassword']);


Route::post('/forgot-password', [Authcontroller::class, 'forgotPassword']);
Route::post('/reset-password', [Authcontroller::class, 'resetPassword']);
Route::middleware('auth:sanctum')->post('/email/resend', [Authcontroller::class, 'resendVerification']);
Route::middleware('auth:sanctum')->put('/update-profile',[Authcontroller::class, 'updateProfile']);

Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
