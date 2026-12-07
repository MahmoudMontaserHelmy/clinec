<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Medical consultation visit record created when patient enters consultation.
 */
class Visit extends Model
{
    protected $fillable = [
        'clinic_id',
        'appointment_id',
        'patient_id',
        'doctor_id',
        'chief_complaint',
        'diagnosis',
        'clinical_notes',
        'prescription_text',
        'follow_up_date',
        'status',
        'started_at',
        'ended_at',
        'duration_seconds',
    ];

    protected $casts = [
        'follow_up_date' => 'date',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
    }

    public function labRadiologyRequests()
    {
        return $this->hasMany(LabRadiologyRequest::class);
    }

    public function medicalFiles()
    {
        return $this->hasMany(MedicalFile::class);
    }
}
