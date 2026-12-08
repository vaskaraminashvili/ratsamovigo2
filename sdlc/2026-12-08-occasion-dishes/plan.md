# Plan: dishes for the day (occasions)

Status: plan approved, nothing built yet. Companion plan: see the other folder (`2026-12-08-occasion-dishes` and `2026-12-08-item-shop-picker`).

## Context

The app already has a recipe catalog (740 scraped Georgian recipes, 440 recipe.ge and 300 kulinaria.ge, all unpublished until a publish date is set), public recipe pages, and a Pro-only "add this recipe's ingredients to a list" button. It has no notion of an occasion, and no notion of a shop.

- Idea A: offer dishes that fit the day (17 Dec bean day: lobiani; New Year in Georgia; New Year in other countries, such as England), prepared in advance, and later point people to markets in Georgia where the ingredients can be bought.
- Idea B: when adding an item, choose which shop to buy it in (for example Magnit, because it is on the way or sells something others don't), so a spouse can add things for that shop.


## Verified today (from the code)

- `Recipe` (`app/Models/Recipe.php`): global catalog, columns `source`, `url`, `url_hash` (unique), `title`, JSON `categories` / `parts` / `preparation`, `slug`, `published_at`, `intro`, `meta_description`. Scope `published()`, method `publicUrl()`. No occasion, date or country field.
- Recipes are imported by `php artisan recipes:import` (`app/Console/Commands/ImportRecipes.php`, `updateOrCreate` on `url_hash`) and published by `php artisan recipes:publish` (`PublishRecipe.php`). No admin UI.
- Public pages: `RecipePageController` (`recipes.index`, `recipes.show`), views in `resources/views/recipes/`. Sitemap in `SitemapController`. Scraped preparation text is deliberately never published.
- Add-to-list: `app/Livewire/Recipes/AddToList.php` (Pro-only) calls `app/Support/RecipeToList::add()` and groups items under `group_name`. `DefaultList::for($user)` is the default target list.
- Titles with ლობიო / ლობიან exist (`აჭარული ლობიანი`, `წითელი ლობიო ტომატით`, `ლობიო ატრიით`, `ლობიოს ღვეზელი`). Nothing for New Year, and nothing from other countries.
- `ListItem` (`app/Models/ListItem.php`) has `claimed_by`, `needed_by`, `group_name`, and free-text `catalog_store_*` columns (a price snapshot from tarifebi.ge via `app/Support/ProductSearch.php`). No shop concept.
- `app/Livewire/Lists/Show.php` `addItem()` (line ~124) and `saveItem()` (~515); Alpine state in `resources/js/app.js` (`blank()`, `add()`, `saveItem()`); template component to copy: `resources/views/components/needed-picker.blade.php`; item row `resources/views/components/list-item.blade.php`.
- Pro gating: `User::isPro()`. Viewer-Pro pattern for `needed_by` (UI visible with `<x-pro-badge />`, toast `ProLimits::LOCKED_MESSAGE` on tap, value dropped server-side). Owner-Pro pattern for grouping (`$ownerPro`).
- Sync between members is Livewire polling (`wire:poll.visible.5s`), so a new field appears for everyone with no extra work.
- Rules: `.claude/rules/frontend.md` (use `frontend-design:frontend-design` before UI work and `design:design-critique` after; palette CSS variables only; reuse components; Georgian copy; mobile-first; check the `night` palette and one light palette). Pest with factories, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse`, `public/build` is committed (run `npm run build` after JS changes). New models need a factory and seeder. AGENTS.md says to ask before creating models: approval of this plan is that approval.

---

## Plan

### Decisions (confirmed with the user where marked)

1. Surface: public occasion pages plus a dismissible card in the app with one-tap add to list. (confirmed)
2. Data model: two new tables, not a column on `Recipe`, because one recipe belongs to several occasions and an occasion needs its own date, intro and country.
   - `occasions`: `id`, `slug` (unique), `name`, `country` (nullable, ISO 3166 code; null means Georgia), `kind` (`fixed_date` | `movable`), `month`, `day` (for fixed dates), `starts_on` (for movable dates, set each year), `show_days_before` (default 14), `intro`, `meta_description`, `published_at`.
   - `occasion_recipe`: `occasion_id`, `recipe_id`, `position`, `note` (short Georgian line, for example "traditional for the day").
3. International dishes: stored as normal `Recipe` rows with `source = 'ratsamovigo'` and a synthetic `url` / `url_hash` (the table needs both unique), written by us with our own wording (ingredients plus a short intro; no copied method text). They are not scraped, because the 740 scraped recipes are Georgian sites only.
4. Content is authored in versioned JSON files (`database/data/occasions/*.json`) and loaded by an `occasions:import` command that mirrors `recipes:import`. Publishing stays a command (`occasions:publish`), consistent with the repo (no admin UI).
5. The one-tap add reuses `RecipeToList` and stays Pro-only, exactly like the recipe page. Free users see the occasion page and the plain ingredient list.
6. Market / "where to buy it" is a later phase and depends on Plan B and on a data-source check.

### Phase 0: content calendar and preparation (no code, start now)

This is the long-lead part. Deliver `occasions-calendar.md` in the plan folder with one row per occasion: date, name, who it is for, the 4 to 6 dishes, status (recipe exists / needs writing / needs sourcing), publish-by date (4 weeks before).

Candidate occasions to confirm before building (dates and traditions to be checked with the user; I am not asserting them):
- 17 Dec, bean day (Barbaroba): lobiani, lobio, pkhali? (check). Content exists in the catalog, so it can be published with `recipes:publish` right away.
- 31 Dec / 1 Jan, New Year: Georgian table (gozinaki, churchkhela, satsivi, roast, salads).
- 7 Jan, Orthodox Christmas, and 14 Jan, Old New Year.
- Easter (movable), and other Georgian holidays the user wants.
- International: New Year in other countries (England and others). The dish lists need research and confirmation with the user before writing.

Process per occasion: pick from the catalog by searching titles, write the missing ones, write the intro and meta description, choose the publish date.

### Phase 1: data and import (one PR)

- Migrations, `Occasion` model, factory, seeder, pivot relation on `Recipe`.
- `occasions:import` and `occasions:publish` commands; scope `Occasion::upcoming()` (within `show_days_before` and not past).
- Tests: scope boundaries (year rollover, movable dates), import idempotence, publish gate.

### Phase 2: public occasion pages (one PR)

- Routes `recipes.occasions.index` and `recipes.occasions.show` under the existing `throttle:60,1` group, controller modeled on `RecipePageController` (301 to the canonical slug, 404 if unpublished).
- Views in `resources/views/recipes/occasions/`, JSON-LD `ItemList`, canonical and description via the same `seo` sharing.
- Add occasion URLs to `SitemapController`.
- Occasion page for international sets groups dishes by country.
- UI rules: `frontend-design` skill first, `design-critique` after, palette variables only, Georgian copy, mobile-first, check `night` plus a light palette.
- Tests like `RecipePagesTest.php`: 200, redirect, 404, sitemap contains it, unpublished hidden.

### Phase 3: in-app card with one-tap add (one PR)

- A card on the lists index showing the nearest upcoming occasion, with its dishes. Dismiss per user for that occasion (small `occasion_user_dismissals` table or a JSON column on `users`; choose in the plan folder).
- "Add all ingredients" and per-dish add reuse `RecipeToList`; Pro gate and toast exactly as in `AddToList`.
- Tests modeled on `RecipeAddToListTest.php` (Pro and free, default list target, dismissal).

### Phase 4: ingredients in markets (later, starts with a spike)

- Spike first (no build): check which Georgian chains and markets the existing tarifebi.ge `ProductSearch` already covers, and whether a market data source exists. Report coverage before designing anything.
- Then: for each recipe ingredient, show the shops that stock it, and prefill the shop on the item using Plan B's `shops`. The existing `catalog_store_name` snapshot can seed the shop name.
- Not committed until the spike result is reviewed.

### Risks (Plan A)

- Content is the bottleneck: 4 weeks of lead time per occasion is realistic only if Phase 0 starts now.
- Tradition and date accuracy: every occasion and dish list must be confirmed by the user before publishing (wrong holiday claims hurt trust).
- Copyright: scraped recipe text stays unpublished; our authored international recipes use original wording.
- Movable dates (Easter) need a yearly update of `starts_on`.
- Synthetic `url_hash` for authored recipes must not collide with scraped ones (use a fixed `ratsamovigo:` prefix).

### Suggested timeline (today is 8 Dec 2026)

- 17 Dec (9 days): no code. Publish 3 to 5 existing lobiani/lobio recipes with `recipes:publish`, and post them on Facebook.
- By about 20 Dec: Phases 0 to 2 for New Year (Georgian table; international as a stretch).
- January and later: Phase 3, then the Phase 4 spike.

### Verification (Plan A)

- `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse` (0 errors), the new tests, then the full `php artisan test --compact` (asked of the user per AGENTS.md).
- In the browser at `https://ratsamovigo2.test` (envkit): an occasion page, its sitemap entry, the in-app card, and the add-to-list flow as Pro and free user, on mobile width, in the `night` palette and one light palette.

---

## Suggested order

1. Now: Plan A Phase 0 (content calendar) and the 17 Dec lobiani publish, since they need no code.
2. Then Plan B Phase 1 (small, independent, immediately useful for you and your wife).
3. Plan A Phases 1 and 2 for New Year.
4. Plan B Phases 2 and 3, Plan A Phase 3, and the Plan A Phase 4 spike.


## Progress

- Phase 0: `occasions-calendar.md` drafted, waiting for the owner's confirmations.
- Phase 1 built on `feature/occasion-dishes-data` (11 tests, pint and phpstan clean). Where it differs from the plan:
  - Catalog dishes are referenced in the JSON by their source `url` (ids differ between environments); authored dishes use a `key` and are stored with `url = ratsamovigo:<key>`.
  - `occasions:publish` also refuses an occasion without an intro, so a page can never go live without original text.
  - Kind is an enum (`App\Enums\OccasionKind`); `Occasion::comingUp()` and `isComingUp()` implement the "upcoming" window, using `DisplayTime` so the day changes at midnight in Tbilisi.
- Phase 2 built on `feature/occasion-dishes-pages` (public pages, 12 new tests). Where it differs from the plan:
  - URLs are `/occasions` and `/occasions/{slug}` (route names `recipes.occasions.*`); the slug is the key, so there is no 301 step.
  - `occasions:publish` now also publishes the occasion's dishes that are still offline (with a slug), so a live occasion never links to a 404.
  - The occasion page lists only published dishes; with none it says the dishes are coming. The recipes index links to the occasions only once one is published. Sitemap lists the index and each published occasion.
  - Country names come from a small map in `Occasion` (Georgia, England); add a line there when a new country is used.
  - Checked in a real viewport at 360 px in the night and matsoni palettes. Critique fixes: month label contrast and a smaller date on the show page. `public/build` rebuilt.
- Lists-page card built on `feature/occasion-dishes-lists-card` (first slice of phase 3, requested by the owner): on `/lists`, published occasions inside two weeks show in front under the greeting (nearest first, at most 3, only with published dishes), and a ghost button at the end of the page links to all occasions once any is published.
  - `Occasion::comingUp()` and `isComingUp()` take a `maxDays` cap; the occasion's own `show_days_before` still applies if shorter. `daysAway()` was added.
  - Not built yet from phase 3: dismissing the card, and the one-tap "add ingredients to a list".
