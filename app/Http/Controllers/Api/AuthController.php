<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated())->refresh();

        // starts the one-code-per-minute window for this phone
        $this->otp->allowedToSend($user->phone);

        $code = $this->otp->send($user->phone);

        return response()->json([
            'message' => __('messages.registered_verify'),
            'user' => new UserResource($user),
            'requires_verification' => true,
        ] + $this->otp->debugPayload($code), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->validated('phone'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => __('messages.invalid_credentials')], 401);
        }

        if (! $user->hasVerifiedPhone()) {
            $code = $this->otp->allowedToSend($user->phone) ? $this->otp->send($user->phone) : null;

            return response()->json([
                'message' => __('messages.phone_not_verified'),
                'requires_verification' => true,
            ] + $this->otp->debugPayload($code), 403);
        }

        if ($request->filled('fcm_token')) {
            $user->claimFcmToken($request->validated('fcm_token'));
        }
        $user->updateLocale(app()->getLocale());
        return response()->json([
            'user' => new UserResource($user),
            'token' => $user->createToken('mobile')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        $request->user()->clearFcmToken();

        return response()->json(['message' => __('messages.logged_out')]);
    }
}
