<?php

namespace App\Support;

use App\Enums\Unit;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\User;

/**
 * Puts a recipe's ingredients on a list, grouped under the dish name.
 */
class RecipeToList
{
    /**
     * @param  list<int|string>  $indexes  Positions of the chosen lines in the recipe's ingredient list.
     * @return int How many items were added.
     */
    public static function add(Recipe $recipe, ShoppingList $list, User $user, array $indexes): int
    {
        $lines = $recipe->ingredientLines();
        $added = 0;

        foreach (array_unique(array_map('intval', $indexes)) as $index) {
            if (! isset($lines[$index]) || $lines[$index]['name'] === '') {
                continue;
            }

            $line = $lines[$index];

            $list->items()->create([
                'added_by' => $user->id,
                'name' => $line['name'],
                'group_name' => mb_substr($recipe->title, 0, 120),
                'quantity' => $line['quantity'],
                'unit' => Unit::tryFrom($line['unit'] ?? '') ?? Unit::Piece,
            ]);
            $added++;
        }

        return $added;
    }
}
