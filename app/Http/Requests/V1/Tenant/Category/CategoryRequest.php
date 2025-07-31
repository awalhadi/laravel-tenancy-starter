<?php

namespace App\Http\Requests\V1\Tenant\Category;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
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
        $data =  [
            'name'        => 'required|string|max:255',
            'parent_id'   => 'nullable|exists:categories,id',
            'slug'        => ['required', 'string', 'max:255'],
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'status'      => 'required|in:active,inactive',
        ];
        if($this->category){
            $data['slug'] = [
                'required', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($this->category)
            ];
        }else{
            $data['slug'] = ['required', 'string', 'max:255', Rule::unique('categories', 'slug')];
        }
        return $data;
    }
}
