<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sitrep extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sitreps';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = ['province_id', 'sitrepId', 'death_district_id', 'death_male', 'death_fmale', 'death_child', 'death_remarks', 'injure_male', 'injure_fmale', 'injure_child', 'injure_remarks', 'injure_district_id', 'houses_damage_partial', 'houses_damage_full', 'livestock_perished_damage', 'houses_livestock_remarks', 'road_damage', 'road_remarks', 'bridge_damage', 'bridge_remarks', 'flood_relief_activity', 'flood_relief_remarks', 'date','relief_camps_remarks', 'medical_camps_remarks', 'rescue_operation_remarks', 'current_death_image', 'cumulative_death_image', 'current_death_image', 'cumulative_injuri_image'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['death_male' => 'integer', 'death_fmale' => 'integer', 'death_child' => 'integer', 'injure_male' => 'integer', 'injure_fmale' => 'integer', 'injure_child' => 'integer', 'houses_damage_partial' => 'integer', 'houses_damage_full' => 'integer', 'livestock_perished_damage' => 'integer', 'road_damage' => 'string', 'bridge_damage' => 'string', 'flood_relief_activity' => 'string', 'date' => 'date:Y-m-d H:i:s', 'created_at' => 'datetime:Y-m-d H:i:s', 'updated_at' => 'datetime:Y-m-d H:i:s'];
    }
    
    protected $casts = [
        'flood_relief_activity' => 'array',
    ];

	public function province(): \Illuminate\Database\Eloquent\Relations\BelongsTo
	{
		return $this->belongsTo(\App\Models\Province::class);
	}
	
	public function district(): \Illuminate\Database\Eloquent\Relations\BelongsTo
	{
		return $this->belongsTo(\App\Models\District::class);
	}
    public function annexes()
    {
        return $this->hasMany(\App\Models\SitrepAnnex::class);
    }


}
