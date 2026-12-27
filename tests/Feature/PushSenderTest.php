<?php

namespace Tests\Feature;

use App\Contracts\PushSender;
use App\Services\Push\FcmPushSender;
use App\Services\Push\LogPushSender;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Mockery;
use Tests\TestCase;

class PushSenderTest extends TestCase
{
    public function test_default_driver_is_the_log_sender(): void
    {
        $this->assertInstanceOf(LogPushSender::class, app(PushSender::class));
    }

    public function test_unknown_driver_is_rejected(): void
    {
        config(['push.driver' => 'banana']);

        $this->expectException(\InvalidArgumentException::class);

        app(PushSender::class);
    }

    public function test_fcm_driver_sends_the_message_through_firebase(): void
    {
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->withArgs(
            fn($message) => $message instanceof CloudMessage
        );
        $this->app->instance(Messaging::class, $messaging);
        config(['push.driver' => 'fcm']);

        $sent = app(PushSender::class)->send('device-token', 'Title', 'Body', ['order_id' => '5']);

        $this->assertInstanceOf(FcmPushSender::class, app(PushSender::class));
        $this->assertTrue($sent);
    }

    public function test_an_unknown_device_token_returns_false(): void
    {
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->andThrow(new NotFound('unknown token'));

        $this->assertFalse((new FcmPushSender($messaging))->send('old-token', 'T', 'B'));
    }

    public function test_a_firebase_failure_does_not_throw(): void
    {
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->andThrow(new \RuntimeException('network down'));

        $this->assertTrue((new FcmPushSender($messaging))->send('token', 'T', 'B'));
    }
}
