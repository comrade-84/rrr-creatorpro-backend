<?php

use Illuminate\Http\Request;
use function Pest\Laravel\json;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Authcontroller;
use Illuminate\Container\Attributes\Auth;
use App\Http\Controllers\Creatorcontroller;
use App\Http\Controllers\PaystackController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\PlatformPriceController;
use App\Http\Controllers\TaskerController;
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
Route::post('/reset-password', [Authcontroller::class, 'resetP  assword']);
Route::middleware('auth:sanctum')->post('/email/resend', [Authcontroller::class, 'resendVerification']);
Route::middleware('auth:sanctum')->post('/update-profile',[Authcontroller::class, 'updateProfile']);

Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback']);

Route::middleware('auth:sanctum')->post('/paystack/initialize', [PaystackController::class, 'initialize']);
Route::get('/paystack/callback', [PaystackController::class, 'callback'])->name('paystack.callback');

Route::middleware('auth:sanctum')->get('/wallet/stats', [WalletController::class, 'getWalletStats']) ;

// Platform Prices Routes
Route::middleware(['auth:sanctum'])->group(function() {
    Route::get('/platform-prices', [PlatformPriceController::class, 'getAllPrices']);
    Route::post('/platform-prices', [PlatformPriceController::class, 'createPrice']);
    Route::put('/platform-prices/{platformPrice}', [PlatformPriceController::class, 'updatePrice']);
});

// Tasker Routes
Route::middleware('auth:sanctum')->group(function() {
    Route::get('/tasker/campaigns', [TaskerController::class, 'getAvailableCampaigns']);
    Route::post('/tasker/campaigns/{campaign}/claim', [TaskerController::class, 'claimTask']);
    Route::post('/tasker/campaigns/{campaign}/submit-proof', [TaskerController::class, 'submitTaskProof']);
});

// Creator Routes
Route::middleware('auth:sanctum')->group(function() {
    Route::post('/creator/campaigns', [Creatorcontroller::class, 'createCampaign']);
    Route::get('/creator/campaigns', [Creatorcontroller::class, 'myCampaigns']);
    Route::get('/creator/analytics', [Creatorcontroller::class, 'getAnalytics']);
    Route::get('/transactions', [WalletController::class, 'transactionHistory']);
    Route::post('/withdraw', [WalletController::class, 'requestWithdrawal']);
});

Route::get('/user', function (Request $request) {
    $user = $request->user();
    $userData = $user->toArray();
    $userData['avatar'] = $user->avatar ? url(asset('storage/' . $user->avatar)) : null;
    return response()->json($userData);
})->middleware('auth:sanctum');
