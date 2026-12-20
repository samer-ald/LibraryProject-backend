<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ReturnReminderService;
use Illuminate\Console\Command;

class SendReturnReminders extends Command
{
    protected $signature = 'app:send-return-reminders {--days=3 : Remind for items due within this many days}';

    protected $description = 'Send return reminders to borrowers (once per item)';

    public function handle(ReturnReminderService $service): int
    {
        $count = $service->send((int) $this->option('days'));

        $this->info("Reminders sent: {$count}");

        return self::SUCCESS;
    }
}
