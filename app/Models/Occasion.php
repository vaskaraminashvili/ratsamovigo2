<?php

namespace App\Models;

use App\Enums\OccasionKind;
use App\Support\DisplayTime;
use Carbon\CarbonImmutable;
use Database\Factories\OccasionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A day (or a holiday) with dishes that belong to it. Georgia when the country is empty.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $country
 * @property OccasionKind $kind
 * @property int|null $month
 * @property int|null $day
 * @property Carbon|null $starts_on
 * @property int $show_days_before
 * @property string|null $intro
 * @property string|null $meta_description
 * @property Carbon|null $published_at
 */
#[Fillable(['slug', 'name', 'country', 'kind', 'month', 'day', 'starts_on', 'show_days_before', 'intro', 'meta_description'])]
class Occasion extends Model
{
    /** @use HasFactory<OccasionFactory> */
    use HasFactory;

    private const MONTHS = ['იანვარი', 'თებერვალი', 'მარტი', 'აპრილი', 'მაისი', 'ივნისი', 'ივლისი', 'აგვისტო', 'სექტემბერი', 'ოქტომბერი', 'ნოემბერი', 'დეკემბერი'];

    private const COUNTRIES = ['GE' => 'საქართველო', 'GB' => 'ინგლისი'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'kind' => OccasionKind::class,
            'starts_on' => 'date',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Occasions with a public page. Nothing is visible until someone sets a publish date.
     *
     * @param  Builder<Occasion>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * @return BelongsToMany<Recipe, $this>
     */
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class)->withPivot(['position', 'note'])->orderByPivot('position');
    }

    /**
     * The country the dishes belong to, in Georgian. Georgia when none is set.
     */
    public function countryName(): string
    {
        return self::COUNTRIES[$this->country ?? 'GE'] ?? (string) $this->country;
    }

    /**
     * The day and month for display, such as 17 and დეკემბერი. Empty when the occasion has no date at all.
     *
     * @return array{day: int, month: string}|null
     */
    public function dateParts(): ?array
    {
        $date = $this->nextOccurrence()
            ?? ($this->kind === OccasionKind::Movable ? $this->starts_on : null);

        if ($date !== null) {
            return ['day' => (int) $date->format('j'), 'month' => self::MONTHS[(int) $date->format('n') - 1]];
        }

        return $this->month !== null && $this->day !== null
            ? ['day' => $this->day, 'month' => self::MONTHS[$this->month - 1]]
            : null;
    }

    /**
     * The next day this occasion falls on, today included, in the display timezone. Empty when a movable
     * occasion has no date for this year yet or its date has passed.
     */
    public function nextOccurrence(?CarbonImmutable $from = null): ?CarbonImmutable
    {
        $today = ($from ?? DisplayTime::now())->startOfDay();

        if ($this->kind === OccasionKind::Movable) {
            $date = $this->starts_on === null ? null : CarbonImmutable::parse($this->starts_on->toDateString(), $today->timezone)->startOfDay();

            return $date !== null && $date->greaterThanOrEqualTo($today) ? $date : null;
        }

        if ($this->month === null || $this->day === null) {
            return null;
        }

        foreach ([$today->year, $today->year + 1] as $year) {
            if (! checkdate($this->month, $this->day, $year)) {
                continue;
            }

            $date = CarbonImmutable::create($year, $this->month, $this->day, 0, 0, 0, $today->timezone);

            if ($date->greaterThanOrEqualTo($today)) {
                return $date;
            }
        }

        return null;
    }

    /**
     * Whole days from today to the next occurrence. Today is 0. Empty when there is no upcoming day.
     */
    public function daysAway(?CarbonImmutable $from = null): ?int
    {
        $today = ($from ?? DisplayTime::now())->startOfDay();
        $next = $this->nextOccurrence($today);

        return $next === null ? null : (int) $today->diffInDays($next);
    }

    /**
     * Whether the occasion is close enough to suggest its dishes: from show_days_before days ahead until the day itself.
     * maxDays caps that window, for places that only want what is near.
     */
    public function isComingUp(?CarbonImmutable $from = null, ?int $maxDays = null): bool
    {
        $away = $this->daysAway($from);

        return $away !== null && $away <= min($this->show_days_before, $maxDays ?? $this->show_days_before);
    }

    /**
     * Published occasions inside their suggestion window, the nearest first.
     *
     * @return Collection<int, Occasion>
     */
    public static function comingUp(?CarbonImmutable $from = null, ?int $maxDays = null): Collection
    {
        $today = ($from ?? DisplayTime::now())->startOfDay();

        return self::query()->published()->get()
            ->filter(fn (Occasion $occasion) => $occasion->isComingUp($today, $maxDays))
            ->sortBy(fn (Occasion $occasion) => $occasion->nextOccurrence($today)?->getTimestamp())
            ->values();
    }
}
