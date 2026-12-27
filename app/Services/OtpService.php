<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class OtpService
{
    public function __construct(
        private readonly SmsSender $sms,
    ) {}

    /** Creates a fresh code for the phone, sends it by SMS and returns it. */
    public function send(string $phone): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::updateOrCreate(
            ['phone' => $phone],
            [
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(config('otp.ttl_minutes')),
            ]
        );

        $this->sms->send($phone, __('messages.otp_sms', [
            'code' => $code,
            'minutes' => config('otp.ttl_minutes'),
        ]));

        return $code;
    }

    /** True when a new code may be requested for this phone. */
    /** One code per minute for each phone, whether the phone is registered or not. */
    public function allowedToSend(string $phone): bool
    {
        $key = 'otp-send:' . $phone;

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return false;
        }

        RateLimiter::hit($key, config('otp.resend_seconds'));

        return true;
    }

    /** The code is added to the response only in development (OTP_DEBUG=true). */
    public function debugPayload(?string $code): array
    {
        return config('otp.debug') && $code !== null ? ['debug_code' => $code] : [];
    }

    /** Checks the code. A correct code is used once and deleted. */
    public function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= config('otp.max_attempts')) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->delete();

        return true;
    }
}
