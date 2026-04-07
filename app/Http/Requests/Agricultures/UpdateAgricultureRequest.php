<?php

namespace App\Http\Requests\Agricultures;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAgricultureRequest extends FormRequest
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
            'image_one' => 'nullable|image|max:2048',
			'description_one' => 'nullable|string',
			'image_two' => 'nullable|image|max:2048',
			'description_two' => 'nullable|string',
			'last_updated_at' => 'nullable|date',
        ];
    }
}
