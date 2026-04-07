<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SitrepAnnex extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitrep_id',
        'label',
        'file_path',
    ];

    /**
     * Relationship: Each annex belongs to one sitrep
     */
    public function sitrep()
    {
        return $this->belongsTo(Sitrep::class);
    }

    /**
     * Get full URL for the annex file
     */
    public function getFileUrlAttribute()
    {
        return asset('storage/' . $this->file_path);
    }
}
