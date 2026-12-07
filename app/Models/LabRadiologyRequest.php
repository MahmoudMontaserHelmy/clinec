<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Lab or radiology order requested by a doctor during a visit.
 */
class LabRadiologyRequest extends Model
{
    protected $fillable = [
        'clinic_id',
        'visit_id',
        'patient_id',
        'doctor_id',
        'request_type',
        'title',
        'instructions',
        'status',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function files()
    {
        return $this->hasMany(MedicalFile::class, 'request_id');
    }
}
