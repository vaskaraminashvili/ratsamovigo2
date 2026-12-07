<?php

namespace Database\Factories;

use App\Enums\InviteEventType;
use App\Models\InviteEvent;
use App\Models\ShoppingList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InviteEvent>
 */
class InviteEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shopping_list_id' => ShoppingList::factory(),
            'user_id' => null,
            'event' => InviteEventType::Opened,
        ];
    }
}
