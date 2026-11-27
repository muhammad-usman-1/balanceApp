<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionWeek extends Model
{
    protected $fillable = [
        'user_subcrption_id',
        'week_number',
        'start_date',
        'end_date',
        'plan_mode',
        'is_confirmed',
        'confirmed_at',
        'locked_at',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'is_confirmed' => 'boolean',
        'confirmed_at' => 'datetime',
        'locked_at'    => 'datetime',
    ];

    public function subscription()
    {
        return $this->belongsTo(UserSubcrption::class, 'user_subcrption_id');
    }

    public function days()
    {
        return $this->hasMany(SubscriptionWeekDay::class)->orderBy('date');
    }
}
