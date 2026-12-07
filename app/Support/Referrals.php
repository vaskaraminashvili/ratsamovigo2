<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Referral rewards: Pro time for every friend who verifies their email, permanent Pro at five.
 */
class Referrals
{
    public const DAYS_PER_REFERRAL = 30;

    public const FOR_PERMANENT_PRO = 5;

    /**
     * Pay the sender once for a friend whose email has just been verified.
     */
    public static function reward(User $friend): void
    {
        if ($friend->referred_by === null || $friend->referral_rewarded_at !== null || $friend->referred_by === $friend->id) {
            return;
        }

        DB::transaction(function () use ($friend) {
            $sender = User::query()->whereKey($friend->referred_by)->lockForUpdate()->first();
            $friendRow = User::query()->whereKey($friend->id)->lockForUpdate()->first();

            if ($sender === null || $friendRow === null || $friendRow->referral_rewarded_at !== null) {
                return;
            }

            $friendRow->forceFill(['referral_rewarded_at' => now()])->save();

            $start = $sender->pro_until?->isFuture() ? $sender->pro_until : now();
            $sender->forceFill(['pro_until' => $start->copy()->addDays(self::DAYS_PER_REFERRAL)]);

            if (self::verifiedCount($sender) >= self::FOR_PERMANENT_PRO) {
                $sender->is_pro = true;
            }

            $sender->save();
        });
    }

    public static function verifiedCount(User $sender): int
    {
        return $sender->referrals()->whereNotNull('referral_rewarded_at')->count();
    }

    public static function linkFor(User $user): string
    {
        return route('register', ['ref' => $user->referral_code]);
    }
}
