<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tracks pending nurse acknowledgment after doctor ends consultation.
 */
class NotificationEscalation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'clinic_id',
        'completed_visit_id',
        'next_appointment_id',
        'status',
        'attempts',
        'max_attempts',
        'escalate_after_seconds',
        'next_trigger_at',
        'acknowledged_by',
        'acknowledged_at',
        'created_at',
    ];

    protected $casts = [
        'next_trigger_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function completedVisit()
    {
        return $this->belongsTo(Visit::class, 'completed_visit_id');
    }

    public function nextAppointment()
    {
        return $this->belongsTo(Appointment::class, 'next_appointment_id');
    }
}
