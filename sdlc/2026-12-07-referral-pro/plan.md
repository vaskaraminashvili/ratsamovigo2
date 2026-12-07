# Plan: Referral program that grants Pro

Branch: `feature/referral-pro`
Status: draft, waiting for engineer approval. Replaces the shelved `2026-12-07-free-pro-early-access` plan.
Intent and spec: skipped on request. Pro is a flag, not payment code, so the risk is abuse, not money.

## Rules (agreed)

- Every user has a referral link: `/register?ref=CODE`.
- A friend registers with the link. Nothing is granted yet.
- When the friend **verifies their email**, the sender gets **+30 days of Pro**. Days stack on top of any time already left.
- At **5 verified friends** the sender becomes Pro permanently.
- Using your own link does not count.
- The "Pro is granted once your friend confirms their email" rule is shown clearly on the referral section.

## Today

- Pro is `users.is_pro`, with no expiry. `User::isPro()` returns it. No payment code exists.
- Registration already keeps a session token and applies it after sign-up (`JoinsPendingInvite`). The referral code follows the same pattern.
- Email is verified in `EmailVerificationController::verify`, which calls `$request->fulfill()` and fires `Illuminate\Auth\Events\Verified`.
- Changing email on the profile page clears `email_verified_at`, so `Verified` can fire again for the same user. The reward must be guarded against this.

## Changes

| File | Change |
|---|---|
| `database/migrations/<new>_add_referrals_to_users_table.php` | `referral_code` (string, unique, backfilled for existing users), `referred_by` (nullable FK to users, null on delete), `referral_rewarded_at` (nullable timestamp), `pro_until` (nullable timestamp). |
| `app/Models/User.php` | Generate `referral_code` on create. `isPro()` becomes `is_pro || pro_until in the future`. Add `referrer()` and `referrals()` relations and casts. None of the new columns are fillable. |
| `app/Support/Referrals.php` (new) | `DAYS_PER_REFERRAL = 30`, `FOR_PERMANENT_PRO = 5`, `reward(User $friend)`. |
| `app/Livewire/Auth/Register.php` | Store the `ref` code in the session. On create, set `referred_by` if the code exists and is not the user's own. |
| `app/Listeners/RewardReferrer.php` (new) | Listens to `Verified`. Calls `Referrals::reward()`. Auto-discovered, no provider change. |
| `app/Livewire/Settings/Profile.php` and its view | New "მოიწვიე მეგობარი" section: link, copy button, verified count out of 5, Pro end date. |

## Reward logic (`Referrals::reward`)

Run in one transaction, with a row lock on the sender.

1. Stop if the friend has no `referred_by`, or `referral_rewarded_at` is already set, or the referrer no longer exists.
2. Stop if the referrer is the friend (self-referral).
3. Set the friend's `referral_rewarded_at = now()`.
4. Extend the sender: `pro_until = max(now, pro_until) + 30 days`.
5. Count the sender's referrals with `referral_rewarded_at` set. At 5 or more, set `is_pro = true`.
6. Optional: a notification to the sender, using the existing notification setup.

## Self-referral

- Own code: ignored at registration.
- Second account made by the same person: the main defence is that the reward needs a verified email. A stricter check (same IP as the sender's registration) would need a stored IP, which affects the privacy page. **Not included. Decide before building.**

## UI

- New section on `/settings/profile`, same style as the notifications section (`ink-*` tokens, `text-lg font-bold` heading, `<x-pro-badge />`).
- Draft Georgian copy:
  - `მოიწვიე მეგობარი`
  - `ყოველი მეგობრისთვის, რომელიც ელფოსტას დაადასტურებს, 1 თვე Pro. 5 მეგობარი = Pro სამუდამოდ.`
  - Progress: `დადასტურებული: 2 / 5`
  - Pro end date: `Pro აქტიურია: {date}-მდე`
- The "friend must confirm their email" line sits directly under the heading, so it is not missed.
- Before building, invoke `frontend-design:frontend-design`. After, invoke `design:design-critique`. Check night and one light palette at 320-430px.

## Tests (Pest, written first)

- Registering with a valid `ref` sets `referred_by`. An unknown or own code does not.
- Verifying the friend's email gives the sender +30 days. Registering alone gives nothing.
- A second reward for the same friend (verify again after an email change) gives nothing.
- Days stack: a sender with 10 days left ends with about 40. A sender with expired Pro starts from now.
- The 5th verified friend sets `is_pro = true`. The 4th does not.
- `isPro()` is false once `pro_until` has passed, using `travel()`.
- A paid-Pro or permanent user is unaffected.
- Settings page shows the link, the count and the rule text.

## Risks

- **Fake accounts.** Throwaway verified emails can still farm months. Registration is already limited to 5 per 10 minutes per IP. Consider a lifetime cap on referral months if abuse shows up.
- **Existing users** need a backfilled `referral_code`. The migration does this.
- **Expiry** has no job. `isPro()` checks the date, so it is correct the moment `pro_until` passes.
- **Account deletion** nulls `referred_by` on the friend and does not take back the sender's reward.

## Order of work

1. Failing tests, committed.
2. Migration, `User`, `Referrals`.
3. `Register` and the `Verified` listener.
4. Settings section, then the frontend skills.
5. `vendor/bin/pint --dirty --format agent`, narrow tests, then you run the full suite.
6. Check the real flow in a browser: register with a link, verify, see the sender's date change.
