# Plan: Public Georgian dish pages for search

Status: Phase A built on `feature/recipe-landing-pages`. Phase B (add ingredients on arrival) is not built.

## Where the build differs from this plan

- `slug` is a plain nullable column, not unique. The id is part of the URL (`/recipes/12-khinkali`), so two recipes can share a slug without clashing.
- No pagination in v1: the index shows up to 200 published recipes. About 20 are planned.
- Page-level SEO (description, canonical, JSON-LD) is passed to the head partial with `view()->share('seo', ...)`, set by `RecipePageController`. The guest layout's `@include` line is untouched, so this does not collide with the join-page PR, which edits that line to add `robots`. The head partial's `robots` option is not added here; it comes with that PR.
- `recipes:publish` also has `--search=` to look up recipe ids by title and `--unpublish`.
- The call to action is sign-up only (guests) or "my lists" (logged in). Adding the recipe's ingredients to a list after sign-up is Phase B.
- `public/robots.txt` was removed and replaced by a `/robots.txt` route that adds the `Sitemap:` line.
- `public/build` is committed in this repo, so the rebuilt CSS is part of the change.
Intent and spec: skipped on request. Decision made: the pages are built from the existing `recipes.json` import.

## Goal

About 20 well-known Georgian dishes, each with a public, indexable page that lists the ingredients and sends the visitor into the app. Slow, steady organic sign-ups.

## Today (verified in the code)

- The `recipes` table is filled by `php artisan recipes:import`, which reads a `recipes.json` **scrape**. Each row has `source` and `url` (the original site), `title`, `categories`, `parts` (ingredients) and `preparation` (the method text).
- The local database currently has 0 recipes, so I could not see what is in production.
- Recipes are only used inside the app, in the "dish check" feature on a list, and that feature needs a Pro list owner (`dishCheckEnabled` in `Lists/Show.php`).
- No public recipe route, no sitemap, no per-page title/description/canonical (the head partial has one fixed description), no structured data. `robots.txt` allows everything.
- `App\Support\GeorgianLatin` exists and can help build URL slugs.

## Decisions and what is still open

1. **Content source: decided.** Pages use the recipes imported from `recipes.json`. The method text (`preparation`) is not published in this plan, only the title, categories and ingredient list, with a visible link to the original source as credit. Publishing the method text as well would copy other sites' writing in full; say so if you want it, and I will add it as a separate decision. I have not checked the terms of the sites in the file.
2. **Search demand: still open.** Before choosing the 20 dishes, check what Georgians search for (Search Console, Trends, autocomplete). A manual step outside the code.
3. **Call to action: assumed.** The CTA leads to sign-up and does not need Pro. Adding ingredients to a list stays as it is.

## Design

Nothing from the import becomes public by accident. A recipe is only visible after you pick it and set a publish date.

New columns on `recipes`: `slug` (nullable, unique), `published_at` (nullable), `intro` (nullable text, **original** copy written by you), `meta_description` (nullable).

- Public only if `published_at` is set. Everything else returns 404. `intro` is optional but recommended: a short original paragraph makes the page more than a copied ingredient list.
- Page content: title, intro if present, the ingredient list (reusing `Recipe::ingredientLines()`), category, and a visible link to the original `url` with the `source` name as credit. No method text.
- Slug: transliterated title through `GeorgianLatin` (or the reverse helper if needed), plus the id as a fallback so it never collides, for example `/recipes/12-khinkali`.

### Routes and controller
- `RecipePageController@index` at `/recipes` (published list, paginated) and `@show` at `/recipes/{recipe}` (route-model binding on slug, published scope). Outside the `guest` and `auth` groups so everyone can see them. Add `throttle`.
- Redirect a request with a wrong slug but right id to the canonical slug.

### SEO plumbing
- `head.blade.php`: accept `description`, `canonical`, `robots` and a `jsonLd` slot, falling back to today's defaults. The guest layout passes them through. (`robots` is shared with the join-page plan.)
- Per page: unique title and meta description, canonical URL, Open Graph tags (existing `og.png` as fallback image).
- JSON-LD `Recipe` with `name`, `recipeIngredient`, `recipeCategory`. Do **not** emit `recipeInstructions` (we do not publish a method). Google's rich results for recipes need an image and usually instructions, so expect plain listings, not rich cards, unless you add your own image and method.
- `GET /sitemap.xml`: home, `/recipes`, every published recipe with `lastmod`.
- `public/robots.txt` is a static file and cannot know the domain. Replace it with a route that returns the same allow-all rules plus `Sitemap: {url('/sitemap.xml')}`, and delete the static file.
- Link `/recipes` from the landing page footer so crawlers and people find it.

### Call to action
- Button "ინგრედიენტები ჩემს სიაში":
  - Guest: stores the recipe id in the session (`recipe_intent`) and goes to register. After registering and creating or joining a list, a banner offers "add these ingredients". Phase B, can ship after the pages.
  - Logged in: opens the existing add-lines flow for the user's list.
- Phase A (pages, SEO, sitemap) is useful alone. Phase B (the add-on-arrival flow) is a follow-up.

### Curating the 20 dishes
- Choosing the 20 is content work, not code. Provide an artisan command `recipes:publish {id} --slug= --intro=`, or a small file listing the 20 titles, so the choice is repeatable and reviewed in git. Intros and meta descriptions are written by you; without a meta description the page uses a short default built from the title.

## Files

| File | Change |
|---|---|
| `database/migrations/<new>_add_public_page_columns_to_recipes_table.php` | slug, published_at, intro, meta_description. |
| `app/Models/Recipe.php` | `scopePublished`, slug helper, casts. Keep new columns out of mass assignment where they are set by the command. |
| `app/Http/Controllers/RecipePageController.php`, `SitemapController.php`, `RobotsController.php` (new) | Pages, sitemap, robots. |
| `routes/web.php` | Public routes. |
| `resources/views/recipes/index.blade.php`, `show.blade.php` (new) | Pages. |
| `resources/views/layouts/partials/head.blade.php` and `layouts/guest.blade.php` | description, canonical, robots, JSON-LD. |
| `resources/views/welcome.blade.php` | Footer link to `/recipes`. |
| `app/Console/Commands/PublishRecipe.php` (new) | Curation helper. |
| `public/robots.txt` | Removed, replaced by the route. |

## Tests (Pest, written first)

Read `tests/Feature/MarketingTest.php` first and match it.
- An unpublished recipe returns 404. A published recipe without an `intro` still renders.
- A published recipe shows its title, ingredients and the source credit link, and does **not** contain any `preparation` text.
- Canonical, title, description and Open Graph tags are present and unique per page.
- JSON-LD parses as valid JSON, has `@type: Recipe`, and has no `recipeInstructions`.
- `/sitemap.xml` lists published recipes and nothing else; unpublished ones are absent.
- `/robots.txt` contains the `Sitemap:` line.
- A request with the wrong slug redirects to the right one.
- `/recipes` paginates and lists only published recipes.
- The CTA for a guest goes to register and sets the session intent (Phase B).

## Risks and areas of concern

- **Copyright and duplicate content.** The data is scraped from other sites. Publishing titles and ingredient lists with a credit link is the lower-risk end, and the method text stays out, but I cannot tell you it is safe. Duplicate content can also lower how well the pages rank. Treat this as your risk to accept.
- **Thin content.** An ingredient list alone is thin for Google. Original intros and meta descriptions help most. Twenty well-chosen pages beat publishing the whole import.
- **Search demand is unchecked.** I have not verified any volumes. The plan only makes the pages possible; whether they bring traffic is an open question.
- **Slow results.** Organic search takes weeks or months. Do not judge it early.
- **Service worker.** `public/sw.js` caches pages. Check that public recipe pages are not served stale after an edit.
- **Privacy page.** No new personal data is collected, so no change expected. Confirm.

## Order of work

1. Check search demand and pick the 20 dishes.
2. Failing tests, then migration and model scope.
3. Head partial options, routes, controllers, views.
4. Sitemap and robots route.
5. Curation command and the first dishes.
6. Frontend rules: `frontend-design:frontend-design` before the views, `design:design-critique` after. Check night and one light palette at 320-430px, and look at it in a real browser. UI copy in Georgian.
7. `vendor/bin/pint --dirty --format agent`, narrow tests, then the full suite.
8. Phase B (the add-on-arrival flow) as a separate change.
