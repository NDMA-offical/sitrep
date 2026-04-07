<?php

namespace App\Http\Requests\FloodReliefActivities;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFloodReliefActivityRequest extends FormRequest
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
            'relief_category_id' => 'required|exists:App\Models\ReliefCategory,id',
        ];
    }
}
