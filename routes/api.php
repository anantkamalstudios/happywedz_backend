<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\VendorAuthController;
use App\Http\Controllers\Auth\AdminAuthController;
// use App\Helpers\MailHelper;

// Route::get('/test-mail', function () {
//     MailHelper::sendOtpEmail('prince.anantkamalstudios@gmail.com', rand(100000, 999999));
//     return 'Mail attempted';
// });

Route::get('/users', [UserController::class, 'index']);


// Customer OTP Signup
Route::post('/customer/signup', [CustomerAuthController::class, 'signup']);
Route::post('/customer/verify-otp', [CustomerAuthController::class, 'verifyOtp']);

// Vendor OTP Signup
Route::post('/vendor/signup', [VendorAuthController::class, 'signup']);
Route::post('/vendor/verify-otp', [VendorAuthController::class, 'verifyOtp']);

// Admin OTP login
Route::post('/admin/send-otp', [AdminAuthController::class, 'sendOtp']);
Route::post('/admin/verify-otp', [AdminAuthController::class, 'verifyOtp']);
