<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Models\OtpCode;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    private object $sms;

    private OtpService $otp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new class implements SmsSender
        {
            public array $sent = [];

            public function send(string $phone, string $message): void
            {
                $this->sent[] = [$phone, $message];
            }
        };

        $this->app->instance(SmsSender::class, $this->sms);
        $this->otp = $this->app->make(OtpService::class);
    }

    public function test_sends_a_six_digit_code_and_stores_only_its_hash(): void
    {
        $code = $this->otp->send('0912345678');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertCount(1, $this->sms->sent);
        $this->assertSame('0912345678', $this->sms->sent[0][0]);
        $this->assertStringContainsString($code, $this->sms->sent[0][1]);

        $stored = OtpCode::where('phone', '0912345678')->first();
        $this->assertNotSame($code, $stored->code_hash);
    }

    public function test_correct_code_is_accepted_once(): void
    {
        $code = $this->otp->send('0912345678');

        $this->assertTrue($this->otp->verify('0912345678', $code));
        $this->assertFalse($this->otp->verify('0912345678', $code));
        $this->assertDatabaseCount('otp_codes', 0);
    }

    public function test_wrong_code_is_rejected_and_counted(): void
    {
        $code = $this->otp->send('0912345678');
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->assertFalse($this->otp->verify('0912345678', $wrong));
        $this->assertSame(1, OtpCode::where('phone', '0912345678')->first()->attempts);
    }

    public function test_code_for_another_phone_is_rejected(): void
    {
        $code = $this->otp->send('0912345678');

        $this->assertFalse($this->otp->verify('0999999999', $code));
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->otp->send('0912345678');

        $this->travel(6)->minutes();

        $this->assertFalse($this->otp->verify('0912345678', $code));
    }

    public function test_code_is_blocked_after_too_many_wrong_attempts(): void
    {
        $code = $this->otp->send('0912345678');
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->otp->verify('0912345678', $wrong);
        }

        $this->assertFalse($this->otp->verify('0912345678', $code));
    }

    public function test_sending_again_replaces_the_previous_code(): void
    {
        $first = $this->otp->send('0912345678');
        $second = $this->otp->send('0912345678');

        $this->assertDatabaseCount('otp_codes', 1);

        if ($first !== $second) {
            $this->assertFalse($this->otp->verify('0912345678', $first));
        }

        $this->assertTrue($this->otp->verify('0912345678', $second));
    }

    public function test_resend_is_blocked_for_the_first_minute(): void
    {
        $this->assertTrue($this->otp->canResend('0912345678'));

        $this->otp->send('0912345678');
        $this->assertFalse($this->otp->canResend('0912345678'));

        $this->travel(61)->seconds();
        $this->assertTrue($this->otp->canResend('0912345678'));
    }
    public function test_driver_config_defaults_to_log(): void
    {
        $this->assertSame('log', config('otp.driver'));
    }
}
