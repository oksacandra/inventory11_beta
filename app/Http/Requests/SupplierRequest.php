<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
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
                    Rule::unique('suppliers', 'name'),
                ],
                'telp' => 'required|string|regex:/^[0-9]{1,12}$/',
                'address' => 'required|string|max:255',
            ];
        }

        // Validation for update
        if($this->isMethod('PUT') || $this->isMethod('PATCH')){
            return [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('suppliers', 'name')->ignore($this->supplier),
                ],
                'telp' => 'required|string|regex:/^[0-9]{1,12}$/',
                'address' => 'required|string|max:255',
            ];
        }

        abort(405);
    }
}
