<?php

namespace App\Http\Requests\Provinces;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProvinceRequest extends FormRequest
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
			'latitude' => 'nullable|numeric|between:-90,90',
			'longitude' => 'nullable|numeric|between:-180,180',
        ];
    }
}
