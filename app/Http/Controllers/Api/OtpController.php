<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResendOtpRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class OtpController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->validated('phone'))->first();

        // same error for an unknown phone, a wrong code and an expired code
        if (! $user || ! $this->otp->verify($user->phone, $request->validated('code'))) {
            throw ValidationException::withMessages(['code' => __('messages.invalid_otp')]);
        }

        $user->markPhoneAsVerified();

        if ($request->filled('fcm_token')) {
            $user->claimFcmToken($request->validated('fcm_token'));
        }
        $user->updateLocale(app()->getLocale());

        return response()->json([
            'user' => new UserResource($user->fresh()),
            'token' => $user->createToken('mobile')->plainTextToken,
        ]);
    }

    public function resend(ResendOtpRequest $request): JsonResponse
    {
        $phone = $request->validated('phone');

        if (! $this->otp->allowedToSend($phone)) {
            return response()->json([
                'message' => __('messages.otp_wait', ['seconds' => config('otp.resend_seconds')]),
            ], 429);
        }

        $user = User::where('phone', $phone)->first();
        $code = $user && ! $user->hasVerifiedPhone() ? $this->otp->send($phone) : null;

        // the same answer for every phone: do not reveal which numbers are registered
        return response()->json([
            'message' => __('messages.otp_resent'),
        ] + $this->otp->debugPayload($code));
    }
}
