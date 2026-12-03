<?php

namespace App\Http\Requests;

use App\Models\SubcrptionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class UpdateSubcrptionPlanRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => [
                'string',
                'nullable',
            ],
            'title_ar' => [
                'string',
                'nullable',
            ],
            'description' => [
                'string',
                'nullable',
            ],
            'description_ar' => [
                'string',
                'nullable',
            ],
            'price' => [
                'numeric',
            ],
            'meal_count' => [
                'nullable',
                'integer',
                'min:-2147483648',
                'max:2147483647',
            ],
            'snack_count' => [
                'nullable',
                'integer',
                'min:-2147483648',
                'max:2147483647',
            ],
            'min_days' => [
                'nullable',
                'integer',
                'min:1',
                'max:6',
            ],
            'max_days' => [
                'nullable',
                'integer',
                'min:1',
                'max:7',
                'gte:min_days',
            ],
            'duration_type' => [
                'required',
                'in:weeks,days',
            ],
            'no_of_weeks' => [
                'nullable',
                'required_if:duration_type,weeks',
                'integer',
                'min:1',
            ],
            'no_of_days' => [
                'nullable',
                'required_if:duration_type,days',
                'integer',
                'min:1',
                'max:60',
            ],
        ];
    }
}
