<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class SubcrptionPlanResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_ar' => $this->title_ar,
            'description' => $this->description,
            'description_ar' => $this->description_ar,
            'price' => $this->price,
            'meal_count' => $this->meal_count,
            'snack_count' => $this->snack_count,
            'min_days' => $this->min_days,
            'max_days' => $this->max_days,
            'no_of_weeks' => $this->no_of_weeks,
            'duration_type' => $this->duration_type ?? 'weeks',        // weeks | days
            'no_of_days' => $this->no_of_days,                         // for day plans
            'duration_label' => $this->durationLabel(),                // "4 weeks" / "1 day"
            'is_one_time' => $this->isOneTime(),                       // day plans: once per customer
            // Only when the request has the customer's token; null otherwise
            'already_used' => $this->already_used,                     // this customer bought it before
            'can_buy' => $this->already_used === null ? null : ! ($this->isOneTime() && $this->already_used),
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
