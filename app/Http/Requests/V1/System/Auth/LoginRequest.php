<?php

namespace App\Http\Requests\V1\System\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'email'       => 'required|email',
            // password required if otp is not present on request
            'password'    => 'nullable|required_without:otp|string',
            // otp required if password is not present on request
            'otp'         => 'nullable|required_without:password|string',
            'remember_me' => 'boolean',
        ];
    }

    public function messages()
    {
        return [
            'email.required' => 'Email is required',
            'email.email'    => 'Email is invalid',
            'password.required_without' => 'Password is required',
            'password.string' => 'Password must be string',
            'otp.required_without' => 'OTP is required',
            'otp.string' => 'OTP must be string',
            'remember_me.boolean' => 'Remember me must be boolean',
        ];
    }
}
