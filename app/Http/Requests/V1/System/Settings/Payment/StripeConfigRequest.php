<?php

namespace App\Http\Requests\V1\System\Settings\Payment;

use Illuminate\Foundation\Http\FormRequest;
use App\Utils\GlobalConstant;

class StripeConfigRequest extends FormRequest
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
            'stripe_mode' => 'nullable|string|in:' . GlobalConstant::PAYMENT_MODE_TEST . ',' . GlobalConstant::PAYMENT_MODE_LIVE,
            'currency' => 'nullable|string|in:' . GlobalConstant::PAYMENT_CURRENCY_USD,
            'stripe_key' => 'required|string',
            'stripe_secret' => 'required|string',
            'stripe_webhook_url' => 'required|string|url',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        $data['stripe_mode'] = $data['stripe_mode'] ?? GlobalConstant::PAYMENT_MODE_TEST;
        $data['currency'] = $data['currency'] ?? GlobalConstant::PAYMENT_CURRENCY_USD;
        return $data;
    }

    public function messages()
    {
        return [
            'stripe_mode.in' => 'The stripe mode must be either test or live.',
            'currency.in' => 'The currency must be USD.',
        ];
    }
}
