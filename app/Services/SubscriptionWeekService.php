<?php

namespace App\Services;

use App\Models\MealExtraIngredient;
use App\Models\SubscriptionDay;
use App\Models\SubscriptionWeek;
use App\Models\SubscriptionWeekDay;
use App\Models\SubscriptionWeekMeal;
use App\Models\UserSubcrption;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Weekly plans. A subscription is split into 7-day weeks from start_date
 * (the last one may be shorter). Week 1 is the checkout template
 * (subscription_days + subscription_meals). Every later week either:
 *   - repeats the previous week (default — deliveries never stop if the
 *     customer doesn't answer), or
 *   - is "custom" with its own day/meal rows.
 * Weeks are locked (copied into rows) once their edit deadline passes, so
 * later template edits can't change food the kitchen is already preparing.
 */
class SubscriptionWeekService
{
    public const CUTOFF_DAYS = 2;

    public const WEEKDAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

    // ── Weeks ────────────────────────────────────────────────────────────────

    /** Create/refresh the week rows for the subscription's start..end dates. */
    public function syncWeeks(UserSubcrption $sub): void
    {
        $start = Carbon::parse($sub->getRawOriginal('start_date'))->startOfDay();
        $end   = Carbon::parse($sub->getRawOriginal('end_date'))->startOfDay();

        $n = 1;
        if ($start->lte($end)) {
            for ($d = $start->copy(); $d->lte($end); $d->addDays(7), $n++) {
                $weekStart = $d->toDateString();
                $weekEnd   = $d->copy()->addDays(6)->min($end)->toDateString();

                $week = SubscriptionWeek::firstOrNew(['user_subcrption_id' => $sub->id, 'week_number' => $n]);

                // Dates moved (e.g. start date changed): an unlocked week's own
                // rows no longer fit, so it goes back to repeating.
                if ($week->exists && ! $week->locked_at
                    && ($week->start_date->toDateString() !== $weekStart || $week->end_date->toDateString() !== $weekEnd)) {
                    $week->days()->delete();
                    $week->plan_mode    = 'repeat';
                    $week->is_confirmed = false;
                    $week->confirmed_at = null;
                }

                $week->start_date = $weekStart;
                $week->end_date   = $weekEnd;
                $week->save();
            }
        }

        // Weeks beyond the (new) end date
        SubscriptionWeek::where('user_subcrption_id', $sub->id)->where('week_number', '>=', $n)->delete();

        $sub->unsetRelation('weeks');
    }

    /**
     * A date is frozen once it's less than CUTOFF_DAYS away: its delivery
     * status and meals can no longer change (the kitchen is preparing it).
     */
    public function isFrozen(Carbon $date): bool
    {
        return $date->copy()->startOfDay()->lt(Carbon::today()->addDays(self::CUTOFF_DAYS));
    }

    /** Last date in the week that can still be changed. */
    public function editDeadline(SubscriptionWeek $week): Carbon
    {
        return $week->end_date->copy()->subDays(self::CUTOFF_DAYS);
    }

    /** Any week (incl. week 1 and the current week) while it has a day that isn't frozen. */
    public function canEdit(SubscriptionWeek $week): bool
    {
        return ! $this->isFrozen($week->end_date);
    }

    /** When the lock job freezes the week's content: its first day is frozen. */
    public function lockDate(SubscriptionWeek $week): Carbon
    {
        return $week->start_date->copy()->subDays(self::CUTOFF_DAYS);
    }

    /**
     * The week whose own rows define $week's content, or null when it comes
     * from the checkout template. Repeat weeks chain back: wk3 -> wk2 -> wk1.
     */
    public function sourceWeek(UserSubcrption $sub, SubscriptionWeek $week): ?SubscriptionWeek
    {
        $byNumber = $this->weeks($sub)->keyBy('week_number');

        for ($w = $week; $w; $w = $byNumber->get($w->week_number - 1)) {
            if (($w->plan_mode === 'custom' || $w->locked_at) && $w->days->isNotEmpty()) {
                return $w;
            }
            if ($w->week_number <= 1) {
                return null;
            }
        }

        return null;
    }

    public function weekForDate(UserSubcrption $sub, Carbon $date): ?SubscriptionWeek
    {
        $d = $date->toDateString();

        return $this->weeks($sub)->first(
            fn ($w) => $w->start_date->toDateString() <= $d && $w->end_date->toDateString() >= $d
        );
    }

    // ── What a week contains ─────────────────────────────────────────────────

    /**
     * Resolved content of a week: [weekday => ['is_delivery' => bool,
     * 'meals' => Collection of SubscriptionMeal|SubscriptionWeekMeal]].
     * Each meal item has ->meal, ->type and ->selectedIngredients loaded.
     */
    public function resolveWeek(UserSubcrption $sub, SubscriptionWeek $week): array
    {
        $source = $this->sourceWeek($sub, $week);

        if (! $source) {
            return $this->templateWeek($sub);
        }

        $source->loadMissing('days.meals.meal.media');
        $this->hydrateIngredients($source->days->flatMap->meals);

        $map = [];
        foreach ($source->days as $day) {
            $map[$day->day] = [
                'is_delivery' => (bool) $day->is_delivery,
                'meals'       => $day->is_delivery ? $day->meals : collect(),
            ];
        }

        return $map;
    }

    /** Week 1 / default content: the subscription's weekday template. */
    public function templateWeek(UserSubcrption $sub): array
    {
        $days = SubscriptionDay::where('user_subcrptions_id', $sub->id)
            ->with(['subscription_meals.meal.media', 'subscription_meals.selectedIngredients.mealExtra'])
            ->get();

        $map = [];
        foreach ($days as $day) {
            $map[strtolower($day->day)] = [
                'is_delivery' => true,
                'meals'       => $day->subscription_meals,
            ];
        }

        return $map;
    }

    /**
     * Override for one delivery date, or null when the normal weekday template
     * applies (week 1, or no customised/locked week behind this date).
     *
     * @return array{is_delivery: bool, meals: Collection}|null
     */
    public function dayPlan(UserSubcrption $sub, Carbon $date): ?array
    {
        $week = $this->weekForDate($sub, $date);
        if (! $week || ! $this->sourceWeek($sub, $week)) {
            return null;
        }

        $weekday = strtolower($date->format('l'));

        return $this->resolveWeek($sub, $week)[$weekday] ?? ['is_delivery' => false, 'meals' => collect()];
    }

    /**
     * Fast "is this date a delivery day?" check for counting/calendars:
     * week overrides first, otherwise the subscription's selected weekdays.
     *
     * @return Closure(Carbon|string): bool
     */
    public function deliveryDateChecker(UserSubcrption $sub): Closure
    {
        $template = ($sub->relationLoaded('subscription_days') ? $sub->subscription_days : $sub->subscription_days()->get())
            ->pluck('day')->map(fn ($d) => strtolower($d))->all();

        return function ($date) use ($sub, $template) {
            $date    = $date instanceof Carbon ? $date : Carbon::parse($date);
            $weekday = strtolower($date->format('l'));
            $week    = $this->weekForDate($sub, $date);
            $source  = $week ? $this->sourceWeek($sub, $week) : null;

            if (! $source) {
                return in_array($weekday, $template, true);
            }

            $day = $source->days->first(fn ($d) => $d->day === $weekday);

            return (bool) ($day?->is_delivery);
        };
    }

    // ── Locking ──────────────────────────────────────────────────────────────

    /** Freeze a week: copy its resolved content into its own rows. */
    public function lockWeek(UserSubcrption $sub, SubscriptionWeek $week): void
    {
        $resolved = $this->resolveWeek($sub, $week);

        DB::transaction(function () use ($week, $resolved) {
            $rows = [];
            foreach ($this->datesOf($week) as $date) {
                $weekday = strtolower($date->format('l'));
                $rows[]  = [$date, $weekday, $resolved[$weekday] ?? ['is_delivery' => false, 'meals' => collect()]];
            }

            // Build new rows first (the resolved meals may live in this week's old rows).
            $payload = array_map(fn ($r) => [
                'date'        => $r[0]->toDateString(),
                'day'         => $r[1],
                'is_delivery' => $r[2]['is_delivery'],
                'meals'       => $r[2]['meals']->map(fn ($m) => [
                    'meal_id'              => $m->meal_id,
                    'type'                 => $m->type,
                    'extra_ingredient_ids' => $this->extraIdsOf($m),
                ])->all(),
            ], $rows);

            $week->days()->delete();
            $this->writeDays($week, $payload);

            $week->locked_at = now();
            $week->save();
        });

        $week->unsetRelation('days');
    }

    /** @param array<int, array{date: string, day: string, is_delivery: bool, meals: array}> $days */
    public function writeDays(SubscriptionWeek $week, array $days): void
    {
        foreach ($days as $d) {
            $dayRow = SubscriptionWeekDay::create([
                'subscription_week_id' => $week->id,
                'date'                 => $d['date'],
                'day'                  => $d['day'],
                'is_delivery'          => $d['is_delivery'],
            ]);

            foreach ($d['is_delivery'] ? $d['meals'] : [] as $m) {
                SubscriptionWeekMeal::create([
                    'subscription_week_day_id' => $dayRow->id,
                    'meal_id'                  => $m['meal_id'],
                    'type'                     => $m['type'],
                    'extra_ingredient_ids'     => array_values(array_map('intval', $m['extra_ingredient_ids'] ?? [])),
                ]);
            }
        }
    }

    // ── API shape ────────────────────────────────────────────────────────────

    /**
     * Every date of the week with what actually happens that day.
     *
     * @return array<int, array{date: Carbon, day: string, is_delivery: bool, frozen: bool, meals: Collection}>
     */
    public function weekDays(UserSubcrption $sub, SubscriptionWeek $week): array
    {
        $resolved = $this->resolveWeek($sub, $week);

        return array_map(function (Carbon $date) use ($resolved) {
            $weekday = strtolower($date->format('l'));
            $entry   = $resolved[$weekday] ?? ['is_delivery' => false, 'meals' => collect()];

            return [
                'date'        => $date,
                'day'         => $weekday,
                'is_delivery' => (bool) $entry['is_delivery'],
                'frozen'      => $this->isFrozen($date),
                'meals'       => $entry['is_delivery'] ? $entry['meals'] : collect(),
            ];
        }, $this->datesOf($week));
    }

    public function formatWeek(UserSubcrption $sub, SubscriptionWeek $week): array
    {
        $today        = Carbon::today()->toDateString();
        $days         = [];
        $deliveryDays = [];

        foreach ($this->weekDays($sub, $week) as $d) {
            if ($d['is_delivery']) {
                $deliveryDays[] = $d['day'];
            }

            $days[] = [
                'date'        => $d['date']->toDateString(),
                'day'         => $d['day'],
                'can_edit'    => ! $d['frozen'],
                'is_delivery' => $d['is_delivery'],
                'meals'       => $d['meals']->map(fn ($m) => $this->formatMeal($m))->values()->all(),
            ];
        }

        $start = $week->start_date->toDateString();
        $end   = $week->end_date->toDateString();

        return [
            'week_number'   => $week->week_number,
            'start_date'    => $start,
            'end_date'      => $end,
            'status'        => $end < $today ? 'completed' : ($start <= $today ? 'current' : 'upcoming'),
            'plan_mode'     => $week->plan_mode,
            'is_confirmed'  => (bool) $week->is_confirmed,
            'can_edit'      => $this->canEdit($week),
            'edit_deadline' => $this->editDeadline($week)->toDateString(),
            'delivery_days' => $deliveryDays,
            'days'          => $days,
        ];
    }

    public function formatMeal($item): array
    {
        $meal = $item->meal;

        return [
            'id'                   => $item->id,
            'meal_id'              => $item->meal_id,
            'type'                 => $item->type,
            'meal'                 => $meal ? [
                'id'        => $meal->id,
                'title'     => $meal->title,
                'title_ar'  => $meal->title_ar,
                'calories'  => $meal->calories,
                'protein_g' => $meal->protein_g,
                'carbs_g'   => $meal->carbs_g,
                'fat_g'     => $meal->fat_g,
                'image_url' => $meal->getFirstMedia('image')?->getUrl(),
            ] : null,
            'extra_ingredient_ids' => $this->extraIdsOf($item),
        ];
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** @return Collection<int, SubscriptionWeek> (with days) — cached on the model */
    public function weeks(UserSubcrption $sub): Collection
    {
        if (! $sub->relationLoaded('weeks')) {
            $sub->setRelation('weeks', $sub->weeks()->with('days')->orderBy('week_number')->get());
        }

        return $sub->weeks;
    }

    /** @return array<int, Carbon> */
    public function datesOf(SubscriptionWeek $week): array
    {
        $dates = [];
        for ($d = $week->start_date->copy(); $d->lte($week->end_date); $d->addDay()) {
            $dates[] = $d->copy();
        }

        return $dates;
    }

    public function extraIdsOf($item): array
    {
        if ($item instanceof SubscriptionWeekMeal) {
            return array_values(array_map('intval', $item->extra_ingredient_ids ?? []));
        }

        return $item->selectedIngredients->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** Give week meals the same selectedIngredients relation the views use. */
    public function hydrateIngredients(Collection $weekMeals): void
    {
        $ids = $weekMeals->flatMap(fn ($m) => $m->extra_ingredient_ids ?? [])->unique()->values();
        $ingredients = $ids->isEmpty()
            ? collect()
            : MealExtraIngredient::withTrashed()->with('mealExtra')->whereIn('id', $ids)->get()->keyBy('id');

        foreach ($weekMeals as $m) {
            $m->setRelation('selectedIngredients', collect($m->extra_ingredient_ids ?? [])
                ->map(fn ($id) => $ingredients->get($id))->filter()->values());
        }
    }
}
