<?php

namespace App\Http\Requests\V1\System\Plan;

use Illuminate\Http\JsonResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class PlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'label' => 'nullable|string|max:255',
            'is_free' => 'required|boolean',
            'has_trial' => 'required|boolean',
            'trial_days' => 'required_if:has_trial,true|integer|min:1',
            'description' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',

            // ======= plan prices ===========>
            'prices' => 'required|array',
            'prices.*.regular_price' => 'required|numeric|min:0',
            'prices.*.old_price' => 'nullable|numeric|min:0',
            'prices.*.currency' => 'nullable|string|in:USD',
            'prices.*.duration_type' => 'required|string|in:monthly,yearly,lifetime',
            'prices.*.duration_interval' => 'required_if:duration_type,monthly,yearly|integer|min:1',
            'prices.*.status' => 'nullable|string|in:active,inactive',

            // ======= plan features ===========>
            'features' => 'required|array',
            'features.*.name' => 'required|string|max:255',
            'features.*.value' => 'required|string|max:255',
            'features.*.description' => 'nullable|string',
            'features.*.type' => 'required|string|in:text,number,boolean,datetime,limit',
            'features.*.status' => 'required|string|in:active,inactive',
            // ======= plan features ===========>
        ];
    }

    public function messages(): array
    {
        return [
            'trial_days.required_if' => 'The trial days field is required when has trial is true.',
        ];
    }

    // validation error response as a json
    protected function failedValidation(Validator $validator): JsonResponse
    {
        return response()->error(
            __('Validation failed'),
            $validator->errors()
        );
    }
}
