<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Nurse-recorded patient vital signs per appointment/visit.
 */
class VitalSign extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'clinic_id',
        'appointment_id',
        'visit_id',
        'patient_id',
        'recorded_by',
        'bp_systolic',
        'bp_diastolic',
        'temperature',
        'pulse',
        'respiratory_rate',
        'weight',
        'height',
        'blood_sugar',
        'spo2',
        'notes',
        'recorded_at',
    ];

    protected $casts = [
        'temperature' => 'decimal:1',
        'weight' => 'decimal:2',
        'height' => 'decimal:2',
        'blood_sugar' => 'decimal:1',
        'recorded_at' => 'datetime',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
