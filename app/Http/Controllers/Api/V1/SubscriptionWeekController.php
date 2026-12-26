<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Meal;
use App\Models\SubscriptionWeek;
use App\Models\UserSubcrption;
use App\Services\SubscriptionWeekService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Weekly plan for a customer's subscription.
 *
 * GET  /api/v1/my-subscriptions/{id}/weeks         — all weeks with resolved days/meals
 * POST /api/v1/my-subscriptions/{id}/weeks/{week}  — keep ("repeat") or customise a week (by week NUMBER)
 */
class SubscriptionWeekController extends Controller
{
    public function __construct(private readonly SubscriptionWeekService $weeks)
    {
    }

    public function index(int $id, Request $request): JsonResponse
    {
        $sub = $this->findSubscription($id, $request);
        if (! $sub) {
            return $this->notFound('Subscription not found.');
        }

        $this->weeks->syncWeeks($sub);

        return response()->json([
            'success' => true,
            'data'    => $this->summary($sub) + [
                'weeks' => $this->weeks->weeks($sub)->map(fn ($w) => $this->weeks->formatWeek($sub, $w))->values()->all(),
            ],
        ]);
    }

    public function update(int $id, int $week, Request $request): JsonResponse
    {
        $sub = $this->findSubscription($id, $request);
        if (! $sub) {
            return $this->notFound('Subscription not found.');
        }

        // Make sure all week rows exist, then look the week up by its NUMBER
        $this->weeks->syncWeeks($sub);

        /** @var SubscriptionWeek|null $weekRow */
        $weekRow = $this->weeks->weeks($sub)->firstWhere('week_number', $week);
        if (! $weekRow) {
            return $this->notFound('Week not found.');
        }

        if (! $this->weeks->canEdit($weekRow)) {
            return response()->json([
                'success' => false,
                'message' => 'This week is locked.',
            ], Response::HTTP_FORBIDDEN);
        }

        $request->validate([
            'plan_mode' => ['required', Rule::in(['repeat', 'custom'])],
        ]);

        if ($request->plan_mode === 'repeat') {
            if ($weekRow->week_number === 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Week 1 has no previous week to repeat.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Repeating replaces every day of the week, so none may be frozen yet
            if ($this->weeks->isFrozen($weekRow->start_date)) {
                return response()->json([
                    'success' => false,
                    'message' => "This week's first day is less than " . SubscriptionWeekService::CUTOFF_DAYS
                        . " days away, so it can't be repeated anymore. You can still change the days that are at least "
                        . SubscriptionWeekService::CUTOFF_DAYS . ' days away.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            DB::transaction(function () use ($weekRow) {
                $weekRow->days()->delete();
                $weekRow->update([
                    'plan_mode'    => 'repeat',
                    'is_confirmed' => true,
                    'confirmed_at' => now(),
                ]);
            });
        } else {
            $days = $this->validateCustomWeek($sub, $weekRow, $request);

            DB::transaction(function () use ($weekRow, $days) {
                $weekRow->days()->delete();
                $this->weeks->writeDays($weekRow, $days);
                $weekRow->update([
                    'plan_mode'    => 'custom',
                    'is_confirmed' => true,
                    'confirmed_at' => now(),
                ]);
            });
        }

        $sub->unsetRelation('weeks');
        $fresh = $this->weeks->weeks($sub)->firstWhere('week_number', $week);

        return response()->json([
            'success' => true,
            'message' => 'Week saved',
            'data'    => $this->weeks->formatWeek($sub, $fresh),
        ]);
    }

    /**
     * POST /api/v1/my-subscriptions/{id}/weeks/{week}/meal
     *
     * Add or change ONE meal/snack on one delivery date of a week.
     * Body: date (Y-m-d), type ("is meal"|"is snack"), slot_index (0-based,
     * meals and snacks counted separately), meal_id, extra_ingredient_ids[].
     * A repeat week first takes its current (previous week's) meals and
     * becomes custom; the other days keep exactly what they had.
     */
    public function meal(int $id, int $week, Request $request): JsonResponse
    {
        $sub = $this->findSubscription($id, $request);
        if (! $sub) {
            return $this->notFound('Subscription not found.');
        }

        $this->weeks->syncWeeks($sub);

        /** @var SubscriptionWeek|null $weekRow */
        $weekRow = $this->weeks->weeks($sub)->firstWhere('week_number', $week);
        if (! $weekRow) {
            return $this->notFound('Week not found.');
        }

        $request->validate([
            'date'                   => ['required', 'date_format:Y-m-d'],
            'type'                   => ['required', Rule::in(['is meal', 'is snack'])],
            'slot_index'             => ['required', 'integer', 'min:0'],
            'meal_id'                => ['required', 'integer'],
            'extra_ingredient_ids'   => ['nullable', 'array'],
            'extra_ingredient_ids.*' => ['integer'],
        ]);

        $date = $request->date;
        $type = $request->type;
        $slot = (int) $request->slot_index;

        $days   = $this->weeks->weekDays($sub, $weekRow);
        $target = collect($days)->first(fn ($d) => $d['date']->toDateString() === $date);

        if (! $target) {
            $this->fail('date', 'This date is not part of this week.');
        }
        if ($target['frozen']) {
            $this->fail('date', 'This date can no longer be changed.');
        }
        if (! $target['is_delivery']) {
            $this->fail('date', 'This date is not one of your delivery days.');
        }

        // Slot must fit the plan's meals / snacks per day
        $plan  = $sub->subcrption_plans;
        $limit = $type === 'is snack' ? $plan?->snack_count : $plan?->meal_count;
        if ($limit !== null && $slot >= (int) $limit) {
            $label = $type === 'is snack' ? 'snack' : 'meal';
            $this->fail('slot_index', "Your plan includes {$limit} {$label}(s) per day.");
        }

        $meal = Meal::with(['mealExtras', 'availableIngredients', 'mealGroup'])->find($request->meal_id);
        if (! $meal || ! $meal->is_active) {
            $this->fail('meal_id', 'This meal is no longer available.');
        }
        if ($meal->type && $meal->type !== $type) {
            $label = $type === 'is snack' ? 'snack' : 'meal';
            $this->fail('meal_id', "\"{$meal->title}\" can't be chosen as a {$label}.");
        }
        $extras = array_values(array_unique(array_map('intval', $request->extra_ingredient_ids ?? [])));
        $this->validateExtras($meal, $extras, 'extra_ingredient_ids');

        // Current content of every day (repeat weeks resolve to the previous week)
        $payload = array_map(fn ($d) => [
            'date'        => $d['date']->toDateString(),
            'day'         => $d['day'],
            'is_delivery' => $d['is_delivery'],
            'meals'       => $d['meals']->map(fn ($m) => [
                'meal_id'              => (int) $m->meal_id,
                'type'                 => $m->type,
                'extra_ingredient_ids' => $this->weeks->extraIdsOf($m),
            ])->values()->all(),
        ], $days);

        // Replace the slot, or add it when that position is empty
        foreach ($payload as &$day) {
            if ($day['date'] !== $date) {
                continue;
            }

            $ofType = array_values(array_filter($day['meals'], fn ($m) => $m['type'] === $type));
            $others = array_values(array_filter($day['meals'], fn ($m) => $m['type'] !== $type));
            $new    = ['meal_id' => $meal->id, 'type' => $type, 'extra_ingredient_ids' => $extras];

            if (isset($ofType[$slot])) {
                $ofType[$slot] = $new;
            } else {
                $ofType[] = $new;
            }

            // Keep meals before snacks, like the checkout template
            $day['meals'] = $type === 'is meal' ? array_merge($ofType, $others) : array_merge($others, $ofType);
        }
        unset($day);

        // Meal-group weekly limits across the whole week
        $all     = collect($payload)->flatMap(fn ($d) => $d['meals']);
        $catalog = Meal::with('mealGroup')->whereIn('id', $all->pluck('meal_id')->unique())->get()->keyBy('id');
        foreach ($all->groupBy(fn ($m) => $catalog->get($m['meal_id'])?->meal_group_id)->forget('') as $groupMeals) {
            $group = $catalog->get($groupMeals->first()['meal_id'])?->mealGroup;
            if ($group && $group->weekly_limit && $groupMeals->count() > $group->weekly_limit) {
                $this->fail('meal_id', "\"{$group->name}\" allows a maximum of {$group->weekly_limit} meal(s) per week.");
            }
        }

        DB::transaction(function () use ($weekRow, $payload) {
            $weekRow->days()->delete();
            $this->weeks->writeDays($weekRow, $payload);
            $weekRow->update([
                'plan_mode'    => 'custom',
                'is_confirmed' => true,
                'confirmed_at' => now(),
            ]);
        });

        $sub->unsetRelation('weeks');
        $fresh = $this->weeks->weeks($sub)->firstWhere('week_number', $week);

        return response()->json([
            'success' => true,
            'message' => 'Meal updated',
            'data'    => $this->weeks->formatWeek($sub, $fresh),
        ]);
    }

    // ── Validation of a customised week ──────────────────────────────────────

    /**
     * Days less than CUTOFF_DAYS away are frozen: they keep their current
     * delivery status and meals (anything sent for them is ignored, but moving
     * a frozen day on/off is rejected). Only the remaining days are validated.
     *
     * @return array<int, array{date: string, day: string, is_delivery: bool, meals: array}>
     */
    private function validateCustomWeek(UserSubcrption $sub, SubscriptionWeek $week, Request $request): array
    {
        $request->validate([
            'delivery_days'                   => ['required', 'array'],
            'delivery_days.*'                 => ['string', Rule::in(SubscriptionWeekService::WEEKDAYS)],
            'meals'                           => ['present', 'array'],
            'meals.*.date'                    => ['required', 'date_format:Y-m-d'],
            'meals.*.meal_id'                 => ['required', 'integer'],
            'meals.*.type'                    => ['required', Rule::in(['is meal', 'is snack'])],
            'meals.*.extra_ingredient_ids'    => ['nullable', 'array'],
            'meals.*.extra_ingredient_ids.*'  => ['integer'],
        ]);

        $plan         = $sub->subcrption_plans;
        $dates        = $this->weeks->datesOf($week);
        $weekdayOf    = collect($dates)->mapWithKeys(fn ($d) => [$d->toDateString() => strtolower($d->format('l'))]);
        $frozen       = collect($dates)->filter(fn ($d) => $this->weeks->isFrozen($d))->map(fn ($d) => $d->toDateString())->values();
        $current      = $this->weeks->resolveWeek($sub, $week);
        $deliveryDays = collect($request->delivery_days)->map(fn ($d) => strtolower($d))->unique()->values();

        // Delivery days: same number as the plan (customers move off days, not add days)
        $daysPerWeek = min($this->daysPerWeek($sub), count($dates));
        if ($deliveryDays->count() !== $daysPerWeek) {
            $this->fail('delivery_days', "Please choose exactly {$daysPerWeek} delivery days.");
        }
        $notInWeek = $deliveryDays->diff($weekdayOf->values());
        if ($notInWeek->isNotEmpty()) {
            $this->fail('delivery_days', 'These days are not part of this week: ' . $notInWeek->map(fn ($d) => ucfirst($d))->implode(', ') . '.');
        }

        // Frozen days can't be switched on/off
        foreach ($frozen as $date) {
            $weekday = $weekdayOf[$date];
            $wasOn   = (bool) ($current[$weekday]['is_delivery'] ?? false);
            if ($deliveryDays->contains($weekday) !== $wasOn) {
                $day = Carbon::parse($date)->format('l, d M');
                $this->fail('delivery_days', "{$day} is less than " . SubscriptionWeekService::CUTOFF_DAYS . " days away and can't be changed.");
            }
        }

        // Frozen days keep their current meals; only the remaining days come from the request
        $frozenMeals = $frozen->flatMap(function ($date) use ($weekdayOf, $current) {
            $entry = $current[$weekdayOf[$date]] ?? null;

            return $entry && $entry['is_delivery']
                ? $entry['meals']->map(fn ($m) => [
                    'date'                 => $date,
                    'meal_id'              => (int) $m->meal_id,
                    'type'                 => $m->type,
                    'extra_ingredient_ids' => $this->weeks->extraIdsOf($m),
                ])
                : [];
        });
        $meals = collect($request->meals)->reject(fn ($m) => $frozen->contains($m['date']))->values();

        // Meals: inside the week, on a chosen delivery day
        $catalog = Meal::with(['mealExtras', 'availableIngredients', 'mealGroup'])
            ->whereIn('id', $meals->pluck('meal_id')->merge($frozenMeals->pluck('meal_id'))->unique())
            ->get()->keyBy('id');

        foreach ($meals as $i => $m) {
            $weekday = $weekdayOf->get($m['date']);
            if (! $weekday) {
                $this->fail("meals.$i.date", "The date {$m['date']} is not in this week.");
            }
            if (! $deliveryDays->contains($weekday)) {
                $this->fail("meals.$i.date", "{$m['date']} is not one of your delivery days this week.");
            }

            $meal = $catalog->get($m['meal_id']);
            if (! $meal || ! $meal->is_active) {
                $this->fail("meals.$i.meal_id", 'One of the selected meals is no longer available.');
            }
            if ($meal->type && $meal->type !== $m['type']) {
                $label = $m['type'] === 'is snack' ? 'snack' : 'meal';
                $this->fail("meals.$i.type", "\"{$meal->title}\" can't be chosen as a {$label}.");
            }

            $this->validateExtras($meal, $m['extra_ingredient_ids'] ?? [], "meals.$i.extra_ingredient_ids");
        }

        // Each (non-frozen) delivery day: exactly the plan's meals + snacks
        $mealCount  = $plan?->meal_count;
        $snackCount = $plan?->snack_count;
        foreach ($weekdayOf as $date => $weekday) {
            if (! $deliveryDays->contains($weekday) || $frozen->contains($date)) {
                continue;
            }
            $forDay = $meals->where('date', $date);
            $day    = Carbon::parse($date)->format('l, d M');

            if ($mealCount !== null && $forDay->where('type', 'is meal')->count() !== (int) $mealCount) {
                $this->fail('meals', "Please choose exactly {$mealCount} meal(s) for {$day}.");
            }
            if ($snackCount !== null && $forDay->where('type', 'is snack')->count() !== (int) $snackCount) {
                $this->fail('meals', "Please choose exactly {$snackCount} snack(s) for {$day}.");
            }
        }

        $allMeals = $meals->concat($frozenMeals);

        // Meal-group weekly limits within this week (frozen days included)
        $perGroup = $allMeals->groupBy(fn ($m) => $catalog->get($m['meal_id'])?->meal_group_id)->forget('');
        foreach ($perGroup as $groupMeals) {
            $group = $catalog->get($groupMeals->first()['meal_id'])?->mealGroup;
            if ($group && $group->weekly_limit && $groupMeals->count() > $group->weekly_limit) {
                $this->fail('meals', "\"{$group->name}\" allows a maximum of {$group->weekly_limit} meal(s) per week.");
            }
        }

        // Rows to save: every date in the week
        return collect($dates)->map(fn ($d) => [
            'date'        => $d->toDateString(),
            'day'         => strtolower($d->format('l')),
            'is_delivery' => $deliveryDays->contains(strtolower($d->format('l'))),
            'meals'       => $allMeals->where('date', $d->toDateString())->map(fn ($m) => [
                'meal_id'              => (int) $m['meal_id'],
                'type'                 => $m['type'],
                'extra_ingredient_ids' => $m['extra_ingredient_ids'] ?? [],
            ])->values()->all(),
        ])->all();
    }

    /** Extras must belong to the meal, respect single/max selection, and cover required extras. */
    private function validateExtras(Meal $meal, array $ingredientIds, string $field): void
    {
        $available = $meal->availableIngredients->keyBy('id');
        $chosen    = collect($ingredientIds)->unique()->map(fn ($id) => (int) $id);

        $foreign = $chosen->reject(fn ($id) => $available->has($id));
        if ($foreign->isNotEmpty()) {
            $this->fail($field, "Some extras aren't available for \"{$meal->title}\".");
        }

        $byExtra = $chosen->groupBy(fn ($id) => $available->get($id)->meal_extra_id);

        foreach ($meal->mealExtras as $extra) {
            $count    = $byExtra->get($extra->id, collect())->count();
            $required = $extra->pivot->is_required !== null ? (bool) $extra->pivot->is_required : (bool) $extra->is_required;
            $max      = $extra->selection_type === 'single' ? 1 : ($extra->pivot->max_select !== null ? (int) $extra->pivot->max_select : null);

            if ($required && $count === 0) {
                $this->fail($field, "Please choose {$extra->name} for \"{$meal->title}\".");
            }
            if ($max !== null && $count > $max) {
                $this->fail($field, "You can choose at most {$max} {$extra->name} for \"{$meal->title}\".");
            }
        }

        // Ingredients whose extra isn't attached to this meal
        $orphan = $byExtra->keys()->diff($meal->mealExtras->pluck('id'));
        if ($orphan->isNotEmpty()) {
            $this->fail($field, "Some extras aren't available for \"{$meal->title}\".");
        }
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function findSubscription(int $id, Request $request): ?UserSubcrption
    {
        return UserSubcrption::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with('subcrption_plans')
            ->first();
    }

    private function summary(UserSubcrption $sub): array
    {
        $plan = $sub->subcrption_plans;

        return [
            'subscription_id' => $sub->id,
            'total_weeks'     => $this->weeks->weeks($sub)->count(),
            'days_per_week'   => $this->daysPerWeek($sub),
            'meals_per_day'   => (int) ($plan->meal_count ?? 0),
            'snacks_per_day'  => (int) ($plan->snack_count ?? 0),
            'cutoff_days'     => SubscriptionWeekService::CUTOFF_DAYS,
        ];
    }

    private function daysPerWeek(UserSubcrption $sub): int
    {
        return $sub->subscription_days()->count();
    }

    private function notFound(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], Response::HTTP_NOT_FOUND);
    }

    /** @return never */
    private function fail(string $field, string $message): void
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
