<?php

namespace App\Http\Requests\V1\System\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'first_name'            => 'required|string',
            'last_name'             => 'required|string',
            'email'                 => "required|email|unique:users,email,NULL,id,deleted_at,NULL",
            'password_confirmation' => 'required|min:8|max:20',
            'password'              => 'required|min:8|max:20|confirmed',
            'company_name'          => 'nullable|string',

            'country'               => 'nullable|string',
            'state'                 => 'nullable|string',
            'city'                  => 'nullable|string',
            'ip_address'            => 'nullable|string',
            'user_agent'            => 'nullable|string',
        ];
    }

    protected function prepareForValidation()
    {
        // Remove company_name field if request come from sub-domain
        if (tenant('id')) {
            $this->request->remove('company_name');
        }
    }
}
