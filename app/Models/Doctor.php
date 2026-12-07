<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Doctor profile linked to a User account.
 */
class Doctor extends Model
{
    protected $fillable = [
        'clinic_id',
        'user_id',
        'specialty',
        'room_number',
        'consultation_fee',
        'followup_fee',
        'consultation_slot_minutes',
        'is_available',
    ];

    protected $casts = [
        'consultation_fee' => 'decimal:2',
        'followup_fee' => 'decimal:2',
        'consultation_slot_minutes' => 'integer',
        'is_available' => 'boolean',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }
}
