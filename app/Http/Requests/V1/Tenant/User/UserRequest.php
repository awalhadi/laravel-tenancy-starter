<?php

namespace App\Http\Requests\V1\Tenant\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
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
            'email'                 => ['required', 'string', 'email', 'max:255',
                                        Rule::unique('users')->ignore($this->user)
            ],
            'password'              => ['required', 'string', 'min:8', 'max:20', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:8', 'max:20'],
            'phone'                 => ['nullable', 'max:25', 'regex:/^([0-9\s\-\+\(\)]*)$/'],
            'avatar'                => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:300'],
            'role'                  => 'nullable|in:' . Role::pluck('id')->join(','),
            'status'                => 'required',
            'gender'                => ['nullable', 'string', 'max:250'],
            'address'               => ['nullable', 'string', 'max:250'],
            'address_1'             => ['nullable', 'string', 'max:250'],
            'address_2'             => ['nullable', 'string', 'max:250'],
            'country'               => ['nullable', 'string', 'max:40'],
            'state'                 => ['nullable', 'string', 'max:40'],
            'city'                  => ['nullable', 'string', 'max:40'],
            'zip_code'              => ['nullable', 'string', 'max:10'],
            'company_name'          => 'nullable|required_if:type,' . User::ADMIN,
            'zip'                   => 'nullable|string|max:10',

        ];

        // Password update rules
        if ($this->user) {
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
        if ($this->password){
            $data = parent::validated($key, $default);
            $data['password'] = bcrypt($this->password);
            return $data;
        } else {
            $data = parent::validated($key, $default);
            unset($data['password']);
            return $data;
        }
    }

    public function messages()
    {
        return [
            'role.in'                       => 'The selected role is invalid.',
            'country.required_if'           => 'The country field is required.',
            'city.required_if'              => 'The city field is required.',
            'company_name.required_if'      => 'The company name field is required.',
            'avatar.image'                  => 'The avatar must be an image.',
            'avatar.mimes'                  => 'The avatar must be a file of type: jpeg, png, jpg.',
            'address.string'                => 'The address must be a string.',
            'address.max'                   => 'The address may not be greater than 255 characters.',
            'zip.max'                       => 'The zip code may not be greater than 10 characters.',
        ];
    }
}
