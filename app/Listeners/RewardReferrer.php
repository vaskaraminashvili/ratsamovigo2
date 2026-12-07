<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\Referrals;
use Illuminate\Auth\Events\Verified;

class RewardReferrer
{
    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            Referrals::reward($event->user);
        }
    }
}
