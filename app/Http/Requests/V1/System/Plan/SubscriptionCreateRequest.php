<?php

namespace App\Http\Requests\V1\System\Plan;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionCreateRequest extends FormRequest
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
            'plan_id'       => 'required|exists:plans,id',
            'tenant_id'     => 'required|exists:tenants,id',
            'plan_price_id' => 'required|exists:plan_prices,id',
        ];
    }
}
