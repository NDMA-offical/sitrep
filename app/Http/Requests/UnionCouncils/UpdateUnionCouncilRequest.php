<?php

namespace App\Http\Requests\UnionCouncils;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUnionCouncilRequest extends FormRequest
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
            'tehsil_id' => 'required|exists:App\Models\Tehsil,id',
			'name' => 'required|string',
        ];
    }
}
