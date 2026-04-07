<?php

namespace App\Http\Requests\Inundations;

use Illuminate\Foundation\Http\FormRequest;

class StoreInundationRequest extends FormRequest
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
            'json_file' => 'required|file|max:51200',
			'date' => 'required|date',
            'image_one' => 'nullable|image|max:2048',
			'description_one' => 'nullable|string',
			'image_two' => 'nullable|image|max:2048',
			'description_two' => 'nullable|string',
            'image_three' => 'nullable|image|max:2048',
			'description_three' => 'nullable|string',
			'image_four' => 'nullable|image|max:2048',
			'description_four' => 'nullable|string',
        ];
    }
}
