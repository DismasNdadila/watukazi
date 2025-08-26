<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ServiceProvider;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use JWTAuth;
use Carbon\Carbon;

class AuthController extends Controller
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|max:20|unique:users',
            'email' => 'nullable|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'firstName' => 'required|string|max:100',
            'lastName' => 'required|string|max:100',
            'dateOfBirth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'role' => 'required|in:client,provider',
            'referralCode' => 'nullable|string|exists:users,referralCode',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $referredBy = null;
            if ($request->referralCode) {
                $referrer = User::where('referralCode', $request->referralCode)->first();
                $referredBy = $referrer ? $referrer->id : null;
            }

            $user = User::create([
                'phone' => $request->phone,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'firstName' => $request->firstName,
                'lastName' => $request->lastName,
                'dateOfBirth' => $request->dateOfBirth,
                'gender' => $request->gender,
                'role' => $request->role,
                'referredBy' => $referredBy,
            ]);

            // Generate and send OTP
            $otp = $this->otpService->generateOtp($user->id, 'phone');
            $this->otpService->sendOtpSms($user->phone, $otp->code);

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully. Please verify your phone number.',
                'data' => [
                    'userId' => $user->id,
                    'phone' => $user->phone,
                    'needsVerification' => true
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function registerServiceProvider(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|max:20|unique:users',
            'email' => 'nullable|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'firstName' => 'required|string|max:100',
            'lastName' => 'required|string|max:100',
            'businessName' => 'required|string|max:255',
            'profile' => 'nullable|string',
            'bio' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postalCode' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::create([
                'phone' => $request->phone,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'firstName' => $request->firstName,
                'lastName' => $request->lastName,
                'role' => 'provider',
            ]);

            ServiceProvider::create([
                'userId' => $user->id,
                'businessName' => $request->businessName,
                'profile' => $request->profile,
                'bio' => $request->bio,
                'location' => $request->location,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country,
                'postalCode' => $request->postalCode,
            ]);

            // Generate and send OTP
            $otp = $this->otpService->generateOtp($user->id, 'phone');
            $this->otpService->sendOtpSms($user->phone, $otp->code);

            return response()->json([
                'success' => true,
                'message' => 'Service provider registered successfully. Please verify your phone number.',
                'data' => [
                    'userId' => $user->id,
                    'phone' => $user->phone,
                    'needsVerification' => true
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::where('phone', $request->phone)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            if (!$user->isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'Account is deactivated'
                ], 403);
            }

            // Generate and send OTP
            $otp = $this->otpService->generateOtp($user->id, 'phone');
            $this->otpService->sendOtpSms($user->phone, $otp->code);

            return response()->json([
                'success' => true,
                'message' => 'OTP sent to your phone number',
                'data' => [
                    'userId' => $user->id,
                    'phone' => $user->phone,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'userId' => 'required|integer|exists:users,id',
            'code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $isValid = $this->otpService->verifyOtp($request->userId, $request->code, 'phone');

            if (!$isValid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired OTP'
                ], 400);
            }

            $user = User::find($request->userId);

            // Update user verification and last login
            $user->update([
                'isVerified' => true,
                'lastLoginAt' => Carbon::now()
            ]);

            // Generate JWT token
            $token = JWTAuth::fromUser($user);

            return response()->json([
                'success' => true,
                'message' => 'OTP verified successfully',
                'data' => [
                    'access_token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 60,
                    'user' => [
                        'id' => $user->id,
                        'phone' => $user->phone,
                        'email' => $user->email,
                        'firstName' => $user->firstName,
                        'lastName' => $user->lastName,
                        'role' => $user->role,
                        'isVerified' => $user->isVerified,
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'OTP verification failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function resendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'userId' => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::find($request->userId);

            $otp = $this->otpService->generateOtp($user->id, 'phone');
            $this->otpService->sendOtpSms($user->phone, $otp->code);

            return response()->json([
                'success' => true,
                'message' => 'OTP resent successfully',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to resend OTP',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to logout',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function me(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user->load('serviceProvider')
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
    }
}
