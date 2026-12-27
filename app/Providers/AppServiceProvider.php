<?php

namespace App\Providers;

use App\Contracts\PushSender;
use App\Contracts\SmsSender;
use App\Services\Push\FcmPushSender;
use App\Services\Push\LogPushSender;
use App\Services\Sms\LogSmsSender;
use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Contract\Messaging;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, function () {
            return match (config('otp.driver')) {
                'log' => new LogSmsSender(),
                default => throw new \InvalidArgumentException('Unknown SMS driver: ' . config('otp.driver')),
            };
        });

        $this->app->bind(PushSender::class, function ($app) {
            return match (config('push.driver')) {
                'log' => new LogPushSender(),
                'fcm' => new FcmPushSender($app->make(Messaging::class)),
                default => throw new \InvalidArgumentException('Unknown push driver: ' . config('push.driver')),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
