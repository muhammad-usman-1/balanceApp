<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A meal chosen for one day of a customised/locked week. Exposes the same
 * shape the delivery views use for SubscriptionMeal ($sm->meal, $sm->type,
 * $sm->selectedIngredients) — selectedIngredients is filled by
 * SubscriptionWeekService::hydrateIngredients() from extra_ingredient_ids.
 */
class SubscriptionWeekMeal extends Model
{
    protected $fillable = [
        'subscription_week_day_id',
        'meal_id',
        'type',
        'extra_ingredient_ids',
    ];

    protected $casts = [
        'extra_ingredient_ids' => 'array',
    ];

    public function day()
    {
        return $this->belongsTo(SubscriptionWeekDay::class, 'subscription_week_day_id');
    }

    public function meal()
    {
        return $this->belongsTo(Meal::class, 'meal_id');
    }
}
