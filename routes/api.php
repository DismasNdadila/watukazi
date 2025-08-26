<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;



Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('register/service-provider', [AuthController::class, 'registerServiceProvider']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('resend-otp', [AuthController::class, 'resendOtp']);

    Route::middleware('jwt.verify')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});


Route::middleware('jwt.verify')->group(function () {

    Route::get('dashboard', function () {
        return response()->json([
            'success' => true,
            'message' => 'Welcome to the dashboard!',
            'user' => auth()->user()
        ]);
    });
});
