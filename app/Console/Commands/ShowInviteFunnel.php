<?php

namespace App\Console\Commands;

use App\Support\InviteFunnel;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invites:funnel {--days=30 : How many days back to count}')]
#[Description('Show how invitees move from opening an invite link to adding their first item')]
class ShowInviteFunnel extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $counts = InviteFunnel::counts($days);

        if (array_sum($counts) === 0) {
            $this->info("No invite activity in the last {$days} days.");

            return self::SUCCESS;
        }

        $this->info("Invite funnel, last {$days} days");

        $previous = null;

        foreach ($counts as $step => $total) {
            $conversion = $previous === null || $previous === 0
                ? ''
                : '  ('.round($total / $previous * 100).'% of the step before)';

            $this->line(sprintf('%-12s %6d%s', $step, $total, $conversion));
            $previous = $total;
        }

        return self::SUCCESS;
    }
}
