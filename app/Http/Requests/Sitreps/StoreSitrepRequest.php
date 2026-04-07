<?php

namespace App\Http\Requests\Sitreps;

use Illuminate\Foundation\Http\FormRequest;

class StoreSitrepRequest extends FormRequest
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
            // 'province_id' => 'required|exists:App\Models\Province,id',
            // 'district_id' => 'required|exists:App\Models\District,id',
            'date' => 'required|date',

            // 'death_male' => 'required|numeric|min:0',
            // 'death_fmale' => 'required|numeric|min:0',
            // 'death_child' => 'required|numeric|min:0',
            // 'death_remarks' => 'nullable|string',

            // 'injure_male' => 'required|numeric|min:0',
            // 'injure_fmale' => 'required|numeric|min:0',
            // 'injure_child' => 'required|numeric|min:0',
            // 'injure_remarks' => 'nullable|string',

            // 'houses_damage_partial' => 'required|numeric|min:0',
            // 'houses_damage_full' => 'required|numeric|min:0',
            // 'livestock_perished_damage' => 'required|numeric|min:0',
            // 'houses_livestock_remarks' => 'nullable|string',

            // 'road_damage' => 'required|array',
            // 'road_damage.*' => 'required|numeric|min:0',
            // 'road_remarks' => 'nullable|string',

            // 'bridge_damage' => 'nullable|array',
            // 'bridge_damage.*' => 'required|numeric|min:0',
            // 'bridge_remarks' => 'nullable|string',

            // 'flood_relief_activity' => 'nullable|array',
            // 'flood_relief_activity.*' => 'required|numeric|min:0',
            // 'flood_relief_remarks' => 'nullable|string',
        ];

    }
}
