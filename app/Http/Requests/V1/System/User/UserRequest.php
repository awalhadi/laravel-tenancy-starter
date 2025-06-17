<?php

namespace App\Http\Requests\V1\System\User;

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
            'avatar'                => ['nullable', 'image', 'mimes:jpeg,jpg,png,svg', 'max:2048'],
            'role'                  => 'nullable|in:' . Role::pluck('id')->join(','),
            'status'                => 'required'
        ];

        // Password update rules
        if ($this->user) {
            $rules['password'] = ['nullable', 'string', 'min:8', 'max:20', 'confirmed'];
            $rules['password_confirmation'] = ['nullable', 'string', 'min:8', 'max:20'];
        }

        // Request has Avatar
        if ($this->avatar) {
            $rules['avatar'] = ['nullable', 'image', 'mimes:jpeg,png,jpg,svg', 'max:2048'];
        }

        return $rules;
    }

    public function validated($key = null, $default = null)
    {
        if ($this->password){
            $data = parent::validated($key, $default) + ['user_type' => User::SYSTEM_USER];
            $data['password'] = bcrypt($this->password);
            return $data;
        } else {
            $data = parent::validated($key, $default) + ['user_type' => User::SYSTEM_USER];
            unset($data['password']);
            return $data;
        }
    }
}
