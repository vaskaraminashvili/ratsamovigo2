# Plan: default list, "new today" marker, and item timing

Status: Phase 1 on `feature/default-list`, phase 2 on `feature/recipe-add-to-list`, phase 3 on `feature/item-new-marker`. Phase 4 on `feature/item-timing`. All four phases are built. Intent and spec: skipped on request; the open questions below are the spec gaps.

## Goal

1. A signed-in user can add a dish's ingredients (or one item) from the public recipe page to their list.
2. Each user has one **default list**. Anything added without choosing a list goes there.
3. Items added today carry a small marker, so stale items stand out.
4. An item can say **when it is needed** (for example "tonight"). When that time passes, the item is flagged and can be deleted or marked bought in one tap.

## Today (verified in the code)

- `/recipes/{id-slug}` has no add action. Signed-in users only get a "ჩემს სიებზე" link (`resources/views/recipes/show.blade.php`).
- Adding a recipe's ingredients exists only inside a list: `Lists\Show::addRecipeLines()`. It needs `dish_check` on that list **and** a Pro list owner (`dishCheckEnabled()`).
- A list has no "default". `Lists\Index::readd()` guesses: the given list, else the saved item's list, else the only list.
- Free users can be in one list; more lists need Pro (`ProLimits::canHaveAnotherList`). So for most free users the default is their only list.
- `list_items` has `created_at` (so "added today" needs no new column) but no time field. `bought_at` marks bought items.
- `config('app.timezone')` is `UTC`. Georgia is UTC+4, so "today" and "evening" would be wrong by 4 hours without handling it.

## Decisions made (by the product owner, 2026-12-07)

- **All four features are Pro-only** (choosing a default list, adding from the recipe page, the new-today marker, item timing). This replaces open question 1 below. A free user still has one list, so their "default" is simply that list.
- **Timezone is `Asia/Tbilisi`** (open question 7 is closed).
- Questions 6 and 8 were not answered; the recommended answers are being built: overdue items stay until someone acts, and the marker comes with the age hint.

## Decisions and what is still open

1. **Who can add from the recipe page? Open.** Recommended: every signed-in user with a list, because it is the main path from search to an active user. The Pro-only part stays "flag what is already on the list" (dish check). Alternative: keep it Pro-only like `addRecipeLines`.
2. **What "default list" means. Recommended:** `users.default_list_id`, nullable, set to the first list a user creates or joins, changeable on the list settings ("ეს ჩემი მთავარი სიაა") and on the profile page. If the default list is deleted or the user leaves it, fall back to the user's first remaining list, else none.
3. **What if the user has no list? Recommended:** the recipe page offers "შექმენი სია და დაამატე", which creates a list named after the dish and makes it the default (free users are allowed their first list).
4. **How a user picks a different list. Recommended:** default selected, with a small "სხვა სია" choice when the user has more than one list. No extra step for the common case.
5. **"Time for items" model. Recommended:** one nullable `needed_by` timestamp per item, set from quick choices: "დღეს", "დღეს საღამოს", "ხვალ", or none. Not a calendar picker. Open: do you also want "this week"?
6. **What happens when the time passes. Recommended:** nothing is deleted automatically. The item moves to a "ვადა გავიდა" group at the top of the list with three actions: "ვიყიდე", "წაშლა", "გადავდე ხვალისთვის". Open: or should it auto-hide after a day, as an optional list setting?
7. **Timezone. Recommended:** store UTC, but decide "today" and the evening cutoff in the user's timezone. Simplest: one app-wide display timezone `Asia/Tbilisi` as a config value for now; per-user timezone later. Open: all users in Georgia?
8. **"New today" marker. Recommended:** a small dot plus "დღეს" on items created today. Older items show a quiet age hint only after 3 days ("3 დღის წინ"), so stale items stand out without clutter. Open: marker only for today, or also the age hint?

## Phases (each its own branch and PR, in this order)

### Phase 1: default list (foundation)

- Migration: `users.default_list_id` (nullable FK to `shopping_lists`, `nullOnDelete`). Backfill: users with exactly one list get it.
- `App\Support\DefaultList`: `for(User): ?ShoppingList` (default, else first list), `set(User, ShoppingList)`, and the fallback rules from decision 2.
- Call it when a list is created (`Lists\Index::createList`), joined (`JoinsPendingInvite`), left, or deleted.
- Use it in `Lists\Index::readd()` instead of the guessing logic.
- Settings: a "main list" choice on the list settings sheet.
- Tests first: first list becomes the default, deleting it falls back, leaving it falls back, `readd` uses it, and a user can only set a list they belong to.

### Phase 2: add from the recipe page

- Extract the line-adding logic from `Lists\Show::addRecipeLines()` and `createDishItem()` into `App\Support\AddsRecipeToList`, used by both places, so there is one implementation.
- A small Livewire component on `recipes/show.blade.php`, shown with `@auth`: the ingredient list becomes ticked checkboxes (all ticked), one primary button "სიაში დამატება", target = default list, with a "სხვა სია" selector only if the user has more than one list. Guests keep the sign-up call to action.
- Success: a toast and a link to the list. The items are grouped under the dish name, like `addRecipeLines` does today.
- Authorization: the user must be a member of the target list. Throttle like `add-dish`.
- Tests first: adds ticked lines to the default list, rejects a list the user is not in, guests cannot add, no list creates one and makes it the default, the Pro gate follows decision 1.
- Check: the page works in a real browser at phone width in night and one light palette. The public page must stay indexable and unchanged for guests (`RecipePagesTest` keeps passing).

### Phase 3: "new today" marker

- No migration. A `ListItem::isNewToday()` helper using the display timezone (decision 7), and the marker in `components/list-item.blade.php` (reuse the `ink-*` and palette tokens, 44px rules still apply).
- Tests first: item created today is marked; yesterday's is not; the age hint appears from day 3; the day boundary is in the display timezone, not UTC.
- Needs design work: run `frontend-design` before and `design-critique` after, and check all palettes, because the marker sits on the busiest component.

### Phase 4: item timing

- Migration: `list_items.needed_by` (nullable timestamp, indexed together with `shopping_list_id`).
- Add-item form and item edit sheet: the quick choices from decision 5. `addItem()` and `saveItem()` accept and validate the value.
- List page: a "ვადა გავიდა" group for open items whose `needed_by` has passed, with the three actions from decision 6, using the existing `toggleBought`, `deleteItem` and a new `postponeItem`. Items with a time show it as a small label.
- Tests first: item gets the right `needed_by` for each choice in the display timezone; an overdue open item lands in the group; bought items never do; "გადავდე" moves it to tomorrow; every member can act on it (same rule as delete today).
- Needs design work, same as Phase 3.

## Risks and areas of concern

- **Free-tier rules.** Letting free users add recipes to a list changes what Pro offers. Decision 1 needs your answer before Phase 2.
- **Timezone** affects phases 3 and 4. Wrong "today" would make the marker lie, so do it once, in one helper, with tests at the boundary.
- **Busy list page.** `list-item.blade.php` already carries claim, flip and priority. Two more markers (new, time) risk clutter; the design check in phases 3 and 4 decides whether the age hint stays.
- **Shared lists.** Overdue items belong to everyone on the list. Deleting someone else's overdue item is allowed today for any member, so no new permission is added.
- **No push or email reminders** in this plan. A reminder at the needed time would be a separate feature.
- **Public pages.** Phase 2 adds signed-in-only markup to a public, indexable page. It must not change what guests and crawlers see.

## Verification (every phase)

`vendor/bin/pint --dirty`, `vendor/bin/phpstan analyse` (0 errors), the new tests, then the full `php artisan test`, and a look in the browser for UI phases. `public/build` is committed, so CSS or JS changes need `npm run build`.

## Where the build differs from this plan

- Phase 4 offers **two** times, "დღეს" and "ხვალ" (plus none), not three. "Tonight" and "today" would both end at midnight, so they are one choice.
- The deadline is the **end of the chosen day** in Asia/Tbilisi, stored in UTC. An item becomes overdue after midnight.
- "გადავდე" is the button "ხვალისთვის": it moves an overdue item to the end of tomorrow. To keep an overdue item for today, edit it and pick "დღეს".
- The time picker is on the add form and the edit sheet, and hidden for dish ingredients.
- Free users see the picker with a Pro badge; tapping it shows the Pro toast. The overdue group and the "სჭირდება" labels are for Pro viewers only, even when the item was set by a Pro member of a shared list.
