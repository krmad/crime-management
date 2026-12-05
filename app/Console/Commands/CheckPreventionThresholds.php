<?php

namespace App\Console\Commands;

use App\ThresholdMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('prevention:check-thresholds')]
#[Description('Create in-app alerts for areas whose incident count exceeds a configured threshold.')]
class CheckPreventionThresholds extends Command
{
    public function __construct(private readonly ThresholdMonitor $monitor)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $alerts = $this->monitor->check();

        $this->info(sprintf('Created %d threshold alert(s).', count($alerts)));

        return self::SUCCESS;
    }
}
