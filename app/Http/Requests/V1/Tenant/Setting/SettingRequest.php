<?php

namespace App\Http\Requests\V1\Tenant\Setting;

use App\Models\System\Setting;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
       return [
            'settings-key'          => 'required|in:' . join(',', Setting::SETTING_KEYS),

            // general-settings
            'title'                 => 'nullable|string',
            'favicon'               => 'nullable|image|mimes:jpeg,png,jpg,gif',
            'short_logo'            => 'nullable|image|mimes:jpeg,png,jpg,gif',
            'full_logo'             => 'nullable|image|mimes:jpeg,png,jpg,gif',
            'timezone'              => 'nullable|string',
            'currency_symbol'       => 'nullable|string',

            // formatting-settings
            'invoice_number_prefix' => 'nullable|string',
            'sku_prefix'            => 'nullable|string',
            'currency_format'       => 'nullable|string|required_if:settings-key,formatting-settings',
            'decimal_separator'     => 'nullable|string|required_if:settings-key,formatting-settings',
            'no_of_decimals'        => 'nullable|string|required_if:settings-key,formatting-settings',

            //stripe-settings
            'is_stripe_activated'   => 'nullable|boolean|required_if:settings-key,stripe-settings',
            'stripe_key'            => 'nullable|string|required_if:settings-key,stripe-settings',
            'stripe_secret'         => 'nullable|string|required_if:settings-key,stripe-settings',



        ];
    }

    public function messages()
    {
        return [
            'settings-key.required' => 'The settings key field is required.',
            'settings-key.in'       => 'The selected settings key is invalid.',
        ];
    }
}
