<?php

namespace App\Http\Requests\Tehsils;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTehsilRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string',
			'district_id' => 'required|exists:App\Models\District,id',
        ];
    }
}
