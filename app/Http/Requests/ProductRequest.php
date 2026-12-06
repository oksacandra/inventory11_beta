<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
        // Validation for store
        if($this->isMethod('POST')){
            return [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('products', 'name'),
                ],
                'image' => 'required|image|mimes:png,jpg,jpeg|max:2048',
                'category_id' => 'required|integer|exists:categories,id',
                'supplier_id' => 'required|integer|exists:suppliers,id',
                'description' => 'required|string',
                'unit' => 'required|string|max:255',
            ];
        }

        // Validation for update
        if($this->isMethod('PUT') || $this->isMethod('PATCH')){
            return [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('products', 'name')->ignore($this->route('product')),
                ],
                'image' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
                'category_id' => 'required|integer|exists:categories,id',
                'supplier_id' => 'required|integer|exists:suppliers,id',
                'description' => 'required|string',
                'unit' => 'required|string|max:255',
            ];
        }
        abort(405);
    }
}
