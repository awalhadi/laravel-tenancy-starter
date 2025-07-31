<?php

namespace App\Http\Requests\V1\Tenant\Tax;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Tenant\Tax;

class TaxRequest extends FormRequest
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
        // if request status == 'draft' no need to validate
        // else validate all fields
        if($this->status == 'draft'){
            return [];
        }

        $validator = [
            'name' => ['required', 'string', 'max:255', Rule::unique('taxes')->ignore($this->tax)],
            'type' => ['required', 'string', 'in:'.implode(',', Tax::TYPES)],
            'rate' => ['required', 'numeric', 'min:0'],
            'rate_type' => ['nullable', 'string', 'in:'.implode(',', Tax::RATE_TYPES)],
            'expired_at' => 'nullable|date',
            'status' => 'required|string|in:'.implode(',', Tax::STATUSES),
        ];
        if($this->tax){
            $validator['name'] = ['required', 'string', 'max:255', Rule::unique('taxes')->ignore($this->tax)];
        }
        return $validator;
    }
}
