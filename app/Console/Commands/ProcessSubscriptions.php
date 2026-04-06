<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ProcessSubscriptions extends Command
{
    protected $signature = 'subscriptions:process';

    protected $description = 'Process expired trials, grace-period expirations, and due renewals';

    public function handle(SubscriptionService $subscriptions): int
    {
        $trials = $subscriptions->processExpiredTrials();
        $grace = $subscriptions->processGracePeriods();
        $renewals = $subscriptions->processRenewals();

        $this->info(sprintf(
            'Trials closed: %d | Grace cancellations: %d | Renewal attempts: %d',
            $trials,
            $grace,
            $renewals
        ));

        return self::SUCCESS;
    }
}
