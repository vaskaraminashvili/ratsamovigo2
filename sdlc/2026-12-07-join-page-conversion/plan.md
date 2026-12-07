# Plan: Make the invite (join) page sell the app

Status: built on `feature/join-page-conversion`, except step 3 (see below).

## Where the build differs from this plan

- **Step 3 (list invites count as referrals) was built afterwards** on `feature/list-invite-referral`, once the referral program was on `main`. A guest opening an invite page gets the list owner's referral code stored in the session unless a referral code is already there; `Register` already turns that into `referred_by`. The settings page copy says that invites to a list count too.
- The console command class is `ShowInviteFunnel` (signature still `invites:funnel`), so it does not share a name with `App\Support\InviteFunnel`.
- Added: visits from link-preview bots (user agents containing `bot`, `crawler`, `spider`, `facebookexternalhit`, `whatsapp/`) are not counted as `opened`. Viber's preview fetcher is not filtered, because matching "viber" would also drop real people opening links inside the Viber app, so `opened` can still be a little high.
- The first-item event is recorded from a `ListItem` `created` hook, which covers all four places items are created.
- The privacy page now mentions the invite counts and the install-bar dismissal.
- `public/build` is committed in this repo, so the rebuilt assets are part of the change.
Intent and spec: skipped on request. Decisions made: show item names in the preview; a list invite counts as a referral when a new user signs up through it.

## Goal

An invited person lands on `/join/{token}` and should (1) see who invited them and what is on the list, (2) understand in one line why the app is worth having, (3) be offered to install it after joining. We also need to see how many invitees get through each step.

## Today (verified in the code)

- `JoinListController::show` finds the list by `invite_token`, stores the token in the session for guests, and passes owner, members, remaining count, urgent count.
- `resources/views/join.blade.php` shows member avatars, the title "{owner}-მ მოგიწვია სიაში „{list}“", one sentence, three counts, and the register/login or join buttons.
- Registering or logging in calls `JoinsPendingInvite::joinPendingInvite`, which joins the list from the session token.
- `JoinListController::store` joins a logged-in user and redirects to `lists.index` with a status flash.
- There is a service worker (`public/sw.js`, registered in `resources/js/app.js`) and a manifest, but no `beforeinstallprompt` handling and no analytics of any kind.
- `layouts/partials/head.blade.php` has a fixed description and no robots or canonical tag. `public/robots.txt` allows everything.

## Changes

### 1. Show what is on the list
- `JoinListController::show`: also pass `preview`, up to 4 unbought item names, urgent items first. Names only, no quantities or who added them.
- `join.blade.php`: a short list under the counts. Urgent items use the existing urgent colour token. If the list is empty, show nothing extra rather than an empty box.
- Owner name and avatars are already shown. No change.

### 2. One line on why install
- One sentence under the intro, reusing wording the product already uses ("ვინც სახლშია, ამატებს, ვინც მაღაზიაშია, ყიდულობს."). No new claims, no numbers.
- Keep one primary action per state (register and join, or join, or open list). Do not add more buttons.

### 3. A list invite counts as a referral
- In `JoinListController::show`, for a guest, if the session has no `referral_code` yet, store the list owner's `referral_code` there. An explicit `?ref=` link opened earlier is not overwritten.
- `Register::register` already reads `referral_code` from the session and sets `referred_by`. `Referrals::reward` then pays the owner when the new user verifies their email. No change to the reward rules.
- Only brand-new accounts count. Someone who already has an account and logs in to join gets no referral, because `referred_by` is only set at registration.
- Self-referral cannot happen on this path: the owner already has an account.
- Update the referral section copy on the settings page to say that inviting someone to a list also counts, so users know about it.

### 4. Keep the join page out of search
- Add a `robots` option to `head.blade.php` (`noindex, nofollow`) and pass it from `join.blade.php`. The page shows a person's name and list contents, so it must not be indexed.
- This head change is shared with the recipe-pages plan. Whichever is built first adds it.

### 5. Install prompt after joining
- On a successful join (both `JoinListController::store` and `JoinsPendingInvite`, only when the user was newly attached) flash `joined_list` to the session.
- New Blade component `x-install-prompt`, rendered on `lists.index` only when `joined_list` is flashed:
  - Chrome and Android: `app.js` stores the `beforeinstallprompt` event; the button calls `prompt()`.
  - iOS Safari, which has no such event: show the "Share → Add to Home Screen" steps. The landing page already has this wording; reuse it.
  - Hidden when already running standalone (`display-mode: standalone`), and after dismiss (remember in `localStorage`).
- It is a dismissible bar, not a modal.

### 6. Measure the funnel: opened → registered → joined → first item
No analytics exists, so keep it server-side and small.
- New table `invite_events`: `id`, `shopping_list_id` (cascade delete), `user_id` (nullable, null on delete), `event` (`opened`, `registered`, `joined`, `first_item`), `created_at`. No IP, no user agent.
- Recording points:
  - `opened`: in `show()`, once per session per list (session key), only for guests and non-members.
  - `registered`: in `Register::register` when an `invite_token` was in the session.
  - `joined`: when `members()->syncWithoutDetaching` attaches a new member (both join paths).
  - `first_item`: when a member who joined through an invite adds their first item to that list (`ListItem.added_by`).
- New command `php artisan invites:funnel {--days=30}` prints counts per step and the conversion between steps.
- Mention in the privacy page that invite visits are counted without personal data. Check what the page says today first.

## Files

| File | Change |
|---|---|
| `app/Http/Controllers/JoinListController.php` | Preview items, store owner's referral code in the session, record events, flash `joined_list`. |
| `app/Livewire/Concerns/JoinsPendingInvite.php` | Record `joined`, flash `joined_list`. |
| `app/Livewire/Auth/Register.php` | Record `registered`. |
| `app/Livewire/Lists/Show.php` | Record `first_item` in the add-item path. |
| `resources/views/join.blade.php` | Preview list, value line, noindex. |
| `resources/views/layouts/partials/head.blade.php` | Optional `robots`. |
| `resources/views/components/install-prompt.blade.php` (new) and `resources/views/livewire/lists/index.blade.php` | The bar. |
| `resources/js/app.js` | Capture `beforeinstallprompt`. Run `npm run build` after. |
| `resources/views/livewire/settings/profile.blade.php` | One line in the referral section about list invites. |
| `database/migrations/<new>_create_invite_events_table.php`, `app/Models/InviteEvent.php`, `app/Enums/InviteEventType.php` (new) | The events. |
| `app/Support/InviteFunnel.php` (new) and `app/Console/Commands/InviteFunnel.php` (new) | Report. |

## Tests (Pest, written first)

Read `tests/Feature/JoinListTest.php` and `PwaTest.php` first and match them.
- The join page shows up to 4 unbought item names, urgent first, and never bought ones.
- The join page carries `noindex`.
- An unknown token still returns 404.
- `opened` is recorded once per session, not on every refresh, and not for members.
- Opening a join link as a guest stores the owner's referral code; an existing `ref` code in the session is not replaced.
- Registering through a join link sets `referred_by` to the list owner, and verifying the email gives the owner 30 days (reuse `verifiedFriendOf`-style helpers from `ReferralTest`).
- An existing user who logs in and joins through a link creates no referral.
- Register with an invite records `registered` and `joined`. Login with an invite records `joined` only.
- Joining twice records `joined` once.
- Adding the first item records `first_item`, the second does not.
- `joined_list` flash shows the install bar on `lists.index`; without the flash it is absent.
- `invites:funnel` prints the right counts for a seeded set of events.

## Risks and areas of concern

- **Privacy.** Item names are visible to anyone who has the link, including people it is forwarded to. You chose to show names. Mitigation in the plan: cap at 4 names, no quantities or who added them, and `noindex`. An owner switch to hide the preview is cheap to add later if people complain.
- **Referral farming.** Every list invite can now earn the owner Pro time. A person could create throwaway accounts through their own list. The protection is that the reward needs a verified email, and the cap of 5 friends gives permanent Pro, so abuse costs real effort. Watch the numbers after launch; a lifetime cap on referral months is the next step if needed.
- **Free limits.** An invitee who is already on another list cannot join on the free tier (`ProLimits::joinBlocker`). The page already shows that message after they click join. A friendlier warning earlier would be a separate change.
- **iOS install** cannot be triggered from code. The bar can only explain the steps.
- **Event table growth.** Small and append-only. Add a prune step later if needed.

## Order of work

1. Failing tests, then migration and event model.
2. Controller preview and recording points.
3. Join page view and head `robots`.
4. Install bar and `app.js`, then `npm run build`.
5. Funnel command.
6. Frontend rules: `frontend-design:frontend-design` before the views, `design:design-critique` after. Check night and one light palette at 320-430px, and look at it in a real browser.
7. `vendor/bin/pint --dirty --format agent`, narrow tests, then the full suite.
