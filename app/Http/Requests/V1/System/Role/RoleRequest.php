<?php

namespace App\Http\Requests\V1\System\Role;

use App\Models\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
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
        return [
            'name'          => [
                'bail',
                'required',
                'min:1',
                'max:100',
                Rule::unique('roles')->ignore($this->role)
            ],
            'permissions'   => ['bail', 'required', 'array'],
            'permissions.*' => [
                'bail',
                'required',
                'integer',
                'in:' . Permission::where('permission_for', Permission::PERMISSION_FOR_SYSTEM)->pluck('id')->join(',')
            ]
        ];
    }
}
