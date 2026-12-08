<?php

use App\Models\Occasion;
use App\Models\Recipe;
use Carbon\CarbonImmutable;

function day(string $date): CarbonImmutable
{
    return CarbonImmutable::parse($date, config('app.display_timezone'));
}

function occasionFile(array $data): string
{
    $dir = sys_get_temp_dir().'/occasions-'.bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents($dir.'/one.json', json_encode($data, JSON_UNESCAPED_UNICODE));

    return $dir;
}

test('a fixed-date occasion falls on this year until the day has passed, then on next year', function () {
    $occasion = Occasion::factory()->on(12, 17)->create();

    expect($occasion->nextOccurrence(day('2026-12-08'))?->toDateString())->toBe('2026-12-17')
        ->and($occasion->nextOccurrence(day('2026-12-17'))?->toDateString())->toBe('2026-12-17')
        ->and($occasion->nextOccurrence(day('2026-12-18'))?->toDateString())->toBe('2027-12-17');
});

test('a movable occasion uses the date set for the year and is over once it has passed', function () {
    $occasion = Occasion::factory()->movable('2027-05-02')->create();

    expect($occasion->nextOccurrence(day('2027-04-01'))?->toDateString())->toBe('2027-05-02')
        ->and($occasion->nextOccurrence(day('2027-05-03')))->toBeNull();
});

test('an occasion is coming up from its window until the day itself', function () {
    $occasion = Occasion::factory()->on(12, 17)->create(['show_days_before' => 10]);

    expect($occasion->isComingUp(day('2026-12-06')))->toBeFalse()
        ->and($occasion->isComingUp(day('2026-12-07')))->toBeTrue()
        ->and($occasion->isComingUp(day('2026-12-17')))->toBeTrue()
        ->and($occasion->isComingUp(day('2026-12-18')))->toBeFalse();
});

test('the window reaches across New Year', function () {
    $occasion = Occasion::factory()->on(1, 7)->create(['show_days_before' => 14]);

    expect($occasion->isComingUp(day('2026-12-30')))->toBeTrue();
});

test('coming up lists only published occasions inside their window, nearest first', function () {
    $later = Occasion::factory()->published()->on(12, 31)->create(['show_days_before' => 30]);
    $sooner = Occasion::factory()->published()->on(12, 17)->create();
    Occasion::factory()->on(12, 20)->create();
    Occasion::factory()->published()->on(6, 1)->create();

    expect(Occasion::comingUp(day('2026-12-10'))->pluck('id')->all())->toBe([$sooner->id, $later->id]);
});

test('an occasion keeps its dishes in order and deleting it keeps the recipes', function () {
    $occasion = Occasion::factory()->create();
    [$first, $second] = Recipe::factory()->count(2)->create();
    $occasion->recipes()->attach([$second->id => ['position' => 1, 'note' => 'მეორე'], $first->id => ['position' => 0, 'note' => null]]);

    expect($occasion->recipes()->pluck('recipes.id')->all())->toBe([$first->id, $second->id])
        ->and($second->occasions()->first()?->id)->toBe($occasion->id);

    $occasion->delete();

    expect(Recipe::count())->toBe(2)->and(DB::table('occasion_recipe')->count())->toBe(0);
});

test('the import links catalog recipes by url, authors our own dishes, and never publishes', function () {
    $catalog = Recipe::factory()->create(['url' => 'https://kulinaria.ge/lobiani']);
    $dir = occasionFile([
        'slug' => 'new-year', 'name' => 'ახალი წელი', 'kind' => 'fixed_date', 'month' => 12, 'day' => 31, 'intro' => 'ტექსტი',
        'recipes' => [
            ['key' => 'england-pudding', 'title' => 'პუდინგი', 'categories' => ['დესერტი'], 'parts' => [['name' => null, 'ingredients' => ['2 კვერცხი']]], 'note' => 'ინგლისი'],
            ['url' => 'https://kulinaria.ge/lobiani'],
        ],
    ]);

    $this->artisan('occasions:import', ['path' => $dir])->assertSuccessful();

    $occasion = Occasion::where('slug', 'new-year')->firstOrFail();
    $authored = Recipe::where('source', 'ratsamovigo')->firstOrFail();

    expect($occasion->published_at)->toBeNull()
        ->and($occasion->recipes->pluck('id')->all())->toBe([$authored->id, $catalog->id])
        ->and($authored->url)->toBe('ratsamovigo:england-pudding')
        ->and($authored->published_at)->toBeNull();
});

test('importing twice changes nothing and removes dishes dropped from the file', function () {
    Recipe::factory()->create(['url' => 'https://kulinaria.ge/a']);
    Recipe::factory()->create(['url' => 'https://kulinaria.ge/b']);
    $data = ['slug' => 'x', 'name' => 'X', 'kind' => 'fixed_date', 'month' => 3, 'day' => 3, 'recipes' => [['url' => 'https://kulinaria.ge/a'], ['url' => 'https://kulinaria.ge/b']]];

    $this->artisan('occasions:import', ['path' => occasionFile($data)])->assertSuccessful();
    $this->artisan('occasions:import', ['path' => occasionFile($data)])->assertSuccessful();
    expect(Occasion::count())->toBe(1)->and(Occasion::first()->recipes()->count())->toBe(2);

    $data['recipes'] = [['url' => 'https://kulinaria.ge/a']];
    $this->artisan('occasions:import', ['path' => occasionFile($data)])->assertSuccessful();
    expect(Occasion::first()->recipes()->count())->toBe(1);
});

test('the import skips a dish whose url is not in the catalog and fails on bad data', function () {
    $dir = occasionFile(['slug' => 'y', 'name' => 'Y', 'kind' => 'fixed_date', 'month' => 3, 'day' => 3, 'recipes' => [['url' => 'https://kulinaria.ge/missing']]]);
    $this->artisan('occasions:import', ['path' => $dir])->expectsOutputToContain('skipped')->assertSuccessful();
    expect(Occasion::first()->recipes()->count())->toBe(0);

    $this->artisan('occasions:import', ['path' => occasionFile(['slug' => 'z', 'name' => 'Z', 'kind' => 'fixed_date', 'month' => 2, 'day' => 29])])->assertFailed();
    $this->artisan('occasions:import', ['path' => occasionFile(['slug' => 'z', 'name' => 'Z', 'kind' => 'movable'])])->assertFailed();
    expect(Occasion::where('slug', 'z')->exists())->toBeFalse();
});

test('publishing needs dishes and an intro, and can be undone', function () {
    $occasion = Occasion::factory()->create(['intro' => null]);

    $this->artisan('occasions:publish', ['slug' => $occasion->slug])->assertFailed();

    $dish = Recipe::factory()->create(['title' => 'ლობიანი', 'published_at' => null]);
    $occasion->recipes()->attach($dish);
    $this->artisan('occasions:publish', ['slug' => $occasion->slug])->assertFailed();
    expect($occasion->fresh()->published_at)->toBeNull();

    $occasion->update(['intro' => 'ტექსტი']);
    $this->artisan('occasions:publish', ['slug' => $occasion->slug])->assertSuccessful();
    expect($occasion->fresh()->published_at)->not->toBeNull()
        ->and($dish->fresh()->published_at)->not->toBeNull()
        ->and($dish->fresh()->slug)->not->toBeEmpty();

    $this->artisan('occasions:publish', ['slug' => $occasion->slug, '--unpublish' => true])->assertSuccessful();
    expect($occasion->fresh()->published_at)->toBeNull();
});

test('the occasions shipped in the repo import cleanly', function () {
    $this->artisan('occasions:import')->assertSuccessful();

    expect(Occasion::where('slug', 'barbaroba-lobiani')->exists())->toBeTrue();
});

test('every dish an occasion file points to exists in the shipped recipe catalog', function () {
    $catalog = collect(json_decode((string) file_get_contents(base_path('recipes.json')), true))->pluck('url')->all();

    foreach (glob(database_path('data/occasions/*.json')) as $file) {
        foreach (json_decode((string) file_get_contents($file), true)['recipes'] as $dish) {
            if (isset($dish['url'])) {
                expect($catalog)->toContain($dish['url']);
            }
        }
    }
});
