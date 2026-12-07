<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckEscalationsCommand extends Command
{
    protected $signature = 'clinic:check-escalations';
    protected $description = 'Process pending nurse call-in escalations';

    public function handle(NotificationService $notificationService)
    {
        $count = $notificationService->processPendingEscalations();
        $this->info("Processed {$count} escalation(s).");

        return 0;
    }
}
