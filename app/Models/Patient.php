<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Patient master medical profile.
 */
class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_code',
        'full_name',
        'phone',
        'secondary_phone',
        'national_id',
        'gender',
        'birth_date',
        'blood_type',
        'address',
        'allergies',
        'chronic_diseases',
        'medical_history_notes',
        'emergency_contact_name',
        'emergency_contact_phone',
        'created_by',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
    }

    public function medicalFiles()
    {
        return $this->hasMany(MedicalFile::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function labRadiologyRequests()
    {
        return $this->hasMany(LabRadiologyRequest::class);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }
}
