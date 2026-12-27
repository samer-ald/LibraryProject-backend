<?php

return [
    // log: only writes the push message to the log (development and tests)
    // fcm: sends it through Firebase Cloud Messaging
    'driver' => env('PUSH_DRIVER', 'log'),
];
