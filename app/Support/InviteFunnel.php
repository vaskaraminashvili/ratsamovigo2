<?php

namespace App\Support;

use App\Enums\InviteEventType;
use App\Models\InviteEvent;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;

/**
 * Counts how invitees move through the invite link: opened, registered, joined, added a first item.
 */
class InviteFunnel
{
    public static function record(InviteEventType $type, ShoppingList $list, ?User $user = null): void
    {
        InviteEvent::create([
            'shopping_list_id' => $list->id,
            'user_id' => $user?->id,
            'event' => $type,
        ]);
    }

    /**
     * Only members who joined through an invite are tracked, and only their first item on that list.
     */
    public static function recordFirstItem(ListItem $item): void
    {
        $joined = InviteEvent::query()
            ->where('shopping_list_id', $item->shopping_list_id)
            ->where('user_id', $item->added_by)
            ->where('event', InviteEventType::Joined);

        if (! $joined->exists()) {
            return;
        }

        $alreadyRecorded = InviteEvent::query()
            ->where('shopping_list_id', $item->shopping_list_id)
            ->where('user_id', $item->added_by)
            ->where('event', InviteEventType::FirstItem)
            ->exists();

        if (! $alreadyRecorded) {
            InviteEvent::create([
                'shopping_list_id' => $item->shopping_list_id,
                'user_id' => $item->added_by,
                'event' => InviteEventType::FirstItem,
            ]);
        }
    }

    /**
     * Events per step over the last N days, in funnel order.
     *
     * @return array<string, int>
     */
    public static function counts(int $days): array
    {
        $rows = InviteEvent::query()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('event, count(*) as total')
            ->groupBy('event')
            ->pluck('total', 'event');

        $counts = [];

        foreach (InviteEventType::cases() as $type) {
            $counts[$type->value] = (int) ($rows[$type->value] ?? 0);
        }

        return $counts;
    }
}
