<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FederalRelief extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitrep_id',
        'province_id',
        'flood_reliefs',
        'flood_relief_remarks',
        'date',
    ];

    protected $casts = [
        'flood_reliefs' => 'array',
        'date' => 'date',
    ];

    // Relationships
    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function sitrep()
    {
        return $this->belongsTo(Sitrep::class);
    }
}
