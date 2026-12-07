<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Clinic billable service (examination, consultation, follow-up, procedure).
 */
class Service extends Model
{
    protected $fillable = [
        'clinic_id',
        'name',
        'category',
        'default_price',
        'is_active',
    ];

    protected $casts = [
        'default_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
