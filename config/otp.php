<?php

return [
    // how long a code stays valid
    'ttl_minutes' => 5,

    // wrong guesses allowed before the code is blocked
    'max_attempts' => 5,

    // minimum wait before a new code can be requested for the same phone
    'resend_seconds' => 60,

    // development only: lets the API return the code in the response
    'debug' => env('OTP_DEBUG', false),

    // which SMS sender to use: log (development) or a real provider later
    'driver' => env('SMS_DRIVER', 'log'),
];
