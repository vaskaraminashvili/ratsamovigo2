<?php

namespace App\Support;

use App\Models\ShoppingList;
use App\Models\User;
use InvalidArgumentException;

/**
 * The list that receives anything a user adds without choosing a list.
 *
 * The default is stored on the user. When it is missing or the user is no longer in it (the list was
 * deleted, or they left), the list they have been in the longest is picked and remembered.
 */
class DefaultList
{
    public static function for(User $user): ?ShoppingList
    {
        if ($user->default_list_id !== null) {
            $current = $user->shoppingLists()->whereKey($user->default_list_id)->first();

            if ($current !== null) {
                return $current;
            }
        }

        $first = $user->shoppingLists()
            ->orderBy('shopping_list_user.created_at')
            ->orderBy('shopping_lists.id')
            ->first();

        $user->forceFill(['default_list_id' => $first?->id])->save();

        return $first;
    }

    public static function set(User $user, ShoppingList $list): void
    {
        if (! $user->shoppingLists()->whereKey($list->id)->exists()) {
            throw new InvalidArgumentException('The user is not a member of this list.');
        }

        $user->forceFill(['default_list_id' => $list->id])->save();
    }

    public static function isDefault(User $user, ShoppingList $list): bool
    {
        return self::for($user)?->is($list) ?? false;
    }
}
