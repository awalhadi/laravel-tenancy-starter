<?php

namespace App\Http\Requests\V1\System\Tenant;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\System\Tenant;

class TenantUpdateRequest extends FormRequest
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
        $tenant = Tenant::find($this->id);

        $rules = [
            'first_name'            => ['required', 'string', 'max:100'],
            'last_name'             => ['required', 'string', 'max:100'],
            'email'                 => ['required', 'string', 'email', 'max:255',
                Rule::unique('users')->ignore($tenant->user_id)
            ],
            'domain'                => ['required', 'string', 'max:255'],
            'company_name'          => ['required', 'string', 'max:255'],
            'phone'                 => ['nullable', 'max:25', 'regex:/^([0-9\s\-\+\(\)]*)$/'],
            'avatar'                => ['nullable', 'image', 'mimes:jpeg,jpg,png,svg', 'max:300'],
        //    'force_plan'            => ['nullable'],
        //    'migrate_plan'          => ['nullable', 'exists:plans,id'],
            'country'               => ['nullable', 'string', 'max:100'],
            'state'                 => ['nullable', 'string', 'max:100'],
            'city'                  => ['nullable', 'string', 'max:100'],
        //    'force_plan_note'       => ['nullable', 'string', 'required_with:migrate_plan'],
        //    'paid_amount'           => ['nullable', 'numeric', 'required_with:migrate_plan'],
        ];

        // Password update rules
        if ($this->password) {
            $rules['password'] = ['nullable', 'string', 'min:8','max:20','confirmed'];
            $rules['password_confirmation'] = ['nullable', 'string', 'min:8','max:20'];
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
            $data = parent::validated($key, $default);
            $data['password'] = bcrypt($this->password);
            return $data;
        } else {
            $data = parent::validated($key, $default);
            unset($data['password']);
            return $data;
        }
    }
}
