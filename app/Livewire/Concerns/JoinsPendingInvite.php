<?php

namespace App\Livewire\Concerns;

use App\Enums\InviteEventType;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\InviteFunnel;
use App\Support\ProLimits;

trait JoinsPendingInvite
{
    /**
     * Join the list from an invite link the guest opened before logging in or registering.
     */
    protected function joinPendingInvite(User $user, bool $justRegistered = false): void
    {
        $token = session()->pull('invite_token');

        if (! $token) {
            return;
        }

        $list = ShoppingList::query()->where('invite_token', $token)->first();

        if ($list === null) {
            return;
        }

        if ($justRegistered) {
            InviteFunnel::record(InviteEventType::Registered, $list, $user);
        }

        if ($blocker = ProLimits::joinBlocker($user, $list)) {
            session()->flash('status', $blocker);

            return;
        }

        $changes = $list->members()->syncWithoutDetaching([$user->id]);

        if ($changes['attached'] !== []) {
            $list->notifyMembers($user, "{$user->name} შეუერთდა სიას");
            InviteFunnel::record(InviteEventType::Joined, $list, $user);
            session()->flash('joined_list', true);
        }
    }
}
