<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionWeekDay extends Model
{
    protected $fillable = [
        'subscription_week_id',
        'date',
        'day',
        'is_delivery',
    ];

    protected $casts = [
        'date'        => 'date',
        'is_delivery' => 'boolean',
    ];

    public function week()
    {
        return $this->belongsTo(SubscriptionWeek::class, 'subscription_week_id');
    }

    public function meals()
    {
        return $this->hasMany(SubscriptionWeekMeal::class);
    }
}
