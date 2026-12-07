<?php

namespace App\Models;

use App\Enums\InviteEventType;
use Database\Factories\InviteEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One step of an invitee's path: opened the invite page, registered, joined the list, added a first item.
 * Holds no IP address and no browser data.
 *
 * @property int $id
 * @property int $shopping_list_id
 * @property int|null $user_id
 * @property InviteEventType $event
 * @property Carbon $created_at
 */
#[Fillable(['shopping_list_id', 'user_id', 'event'])]
class InviteEvent extends Model
{
    /** @use HasFactory<InviteEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['event' => InviteEventType::class];
    }
}
