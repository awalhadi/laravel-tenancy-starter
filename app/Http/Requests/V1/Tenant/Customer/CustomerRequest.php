<?php

namespace App\Http\Requests\V1\Tenant\Customer;

use App\Models\V1\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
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
        $rules = [
            'first_name'            => ['required', 'string', 'max:100'],
            'last_name'             => ['required', 'string', 'max:100'],
            'email'                 => ['nullable', 'string', 'email', 'max:255',
                                        Rule::unique('users')->ignore($this->customer)
            ],
            'password'              => ['required', 'string', 'min:8','max:20', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:8', 'max:20'],
            'phone'                 => ['nullable', 'max:25', 'regex:/^([0-9\s\-\+\(\)]*)$/'],
            'avatar'                => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:255'],
            'status'                => ['required', 'max:20'],

            // User Info
            'company'               => ['nullable', 'string', 'max:40'],
            'designation'           => ['nullable', 'string', 'max:100'],
            'address_1'             => ['nullable', 'string', 'max:250'],
            'address_2'             => ['nullable', 'string', 'max:250'],
            'country'               => ['nullable', 'string', 'max:40'],
            'state'                 => ['nullable', 'string', 'max:40'],
            'city'                  => ['nullable', 'string', 'max:40'],
            'zip_code'              => ['nullable', 'string', 'max:10'],
            'short_address'         => ['nullable', 'string', 'max:250'],

            'is_bill_add_same'      => ['nullable', 'boolean'],
            'bill_first_name'       => ['nullable', 'string', 'max:20'],
            'bill_last_name'        => ['nullable', 'string', 'max:20'],
            'bill_email'            => ['nullable', 'string', 'max:70'],
            'bill_phone'            => ['nullable', 'string', 'max:20'],
            'bill_address_1'        => ['nullable', 'string', 'max:250'],
            'bill_address_2'        => ['nullable', 'string', 'max:250'],
            'bill_country'          => ['nullable', 'string', 'max:40'],
            'bill_state'            => ['nullable', 'string', 'max:40'],
            'bill_city'             => ['nullable', 'string', 'max:40'],
            'bill_zip_code'         => ['nullable', 'string', 'max:20'],
            'bill_short_address'    => ['nullable', 'string', 'max:250'],

            'is_woocommerce_customer' => ['nullable', 'boolean'],
//            'is_shopify_customer'     => ['nullable', 'boolean'],
        ];

        // Password update rules
        if ($this->customer) {
            $rules['password'] = ['nullable', 'string', 'min:8', 'max:20', 'confirmed'];
            $rules['password_confirmation'] = ['nullable', 'string', 'min:8', 'max:20'];
        }

        // Request has Avatar
        if ($this->avatar) {
            $rules['avatar'] = ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'];
        }

        return $rules;
    }

    public function validated($key = null, $default = null)
    {
        if ($this->password) {
            $data = parent::validated($key, $default) + ['user_type' => User::CUSTOMER];
            $data['plain_password'] = $this->password;
            $data['password'] = bcrypt($this->password);
            return $data;
        } else {
            $data = parent::validated($key, $default) + ['user_type' => User::CUSTOMER];
            unset($data['password']);
            return $data;
        }
    }
}
