<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SubcrptionPlan extends Model
{
    use SoftDeletes, HasFactory;

    public $table = 'subcrption_plans';

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'title',
        'title_ar',
        'description',
        'description_ar',
        'price',
        'meal_count',
        'snack_count',
        'min_days',
        'max_days',
        'no_of_weeks',
        'duration_type',
        'no_of_days',
        'is_active',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    // Included wherever a plan is returned in JSON (my-subscriptions, order history, …)
    protected $appends = ['duration_label'];

    public function getDurationLabelAttribute(): string
    {
        return $this->durationLabel();
    }

    public const DURATION_WEEKS = 'weeks';
    public const DURATION_DAYS  = 'days';

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubcrption::class, 'subcrption_plans_id');
    }

    /** Plan sold as a number of delivery days (e.g. a 1-day trial) instead of weeks. */
    public function isDayPlan(): bool
    {
        return $this->duration_type === self::DURATION_DAYS;
    }

    /** Day plans can be bought only once per customer. */
    public function isOneTime(): bool
    {
        return $this->isDayPlan();
    }

    /** Has a usable length configured. */
    public function hasDuration(): bool
    {
        return $this->isDayPlan() ? (int) $this->no_of_days >= 1 : (int) $this->no_of_weeks >= 1;
    }

    /** "4 weeks" / "1 day" */
    public function durationLabel(): string
    {
        $n = $this->isDayPlan() ? (int) $this->no_of_days : (int) $this->no_of_weeks;

        return $n . ' ' . Str::plural($this->isDayPlan() ? 'day' : 'week', $n);
    }

    /**
     * Inclusive end date of a subscription to this plan.
     *  - weeks: start + N weeks - 1 day (each selected weekday delivered N times)
     *  - days:  the date of the Nth delivery on the selected weekdays (every
     *           day when none are given)
     *
     * @param  string[]  $weekdays  e.g. ['sunday', 'monday']
     */
    public function endDateFor(Carbon $start, array $weekdays = []): Carbon
    {
        if (! $this->isDayPlan()) {
            return $start->copy()->addWeeks((int) $this->no_of_weeks)->subDay();
        }

        $weekdays = array_map(fn ($d) => strtolower(trim($d)), array_filter($weekdays));
        $needed   = max(1, (int) $this->no_of_days);
        $day      = $start->copy();

        for ($guard = 0; $guard < 400; $guard++, $day->addDay()) {
            if (empty($weekdays) || in_array(strtolower($day->format('l')), $weekdays, true)) {
                if (--$needed === 0) {
                    return $day;
                }
            }
        }

        return $day;
    }

    /** Has this customer already bought this (one-time) plan? */
    public function alreadyUsedBy(int $userId): bool
    {
        return UserSubcrption::where('user_id', $userId)
            ->where('subcrption_plans_id', $this->id)
            ->exists();
    }
}
