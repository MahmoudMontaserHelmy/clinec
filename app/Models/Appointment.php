<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Appointment and live queue ticket model.
 */
class Appointment extends Model
{
    public const STATUS_BOOKED = 'booked';
    public const STATUS_WAITING = 'waiting';
    public const STATUS_VITALS_READY = 'vitals_ready';
    public const STATUS_IN_CONSULTATION = 'in_consultation';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_NO_SHOW = 'no_show';

    public const STATUS_LABELS = [
        self::STATUS_BOOKED => 'محجوز',
        self::STATUS_WAITING => 'وصل (في الانتظار)',
        self::STATUS_VITALS_READY => 'علامات حيوية جاهزة',
        self::STATUS_IN_CONSULTATION => 'داخل الكشف',
        self::STATUS_COMPLETED => 'انتهى',
        self::STATUS_CANCELLED => 'ملغي',
        self::STATUS_NO_SHOW => 'لم يحضر',
    ];

    public const VISIT_TYPE_LABELS = [
        'examination' => 'كشف',
        'consultation' => 'استشارة',
        'followup' => 'متابعة',
    ];

    protected $fillable = [
        'clinic_id',
        'appointment_code',
        'patient_id',
        'doctor_id',
        'service_id',
        'visit_type',
        'booking_mode',
        'queue_date',
        'queue_number',
        'scheduled_at',
        'status',
        'price',
        'arrived_at',
        'vitals_at',
        'called_at',
        'completed_at',
        'cancelled_at',
        'cancel_reason',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'queue_date' => 'date',
        'queue_number' => 'integer',
        'scheduled_at' => 'datetime',
        'price' => 'decimal:2',
        'arrived_at' => 'datetime',
        'vitals_at' => 'datetime',
        'called_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function visit()
    {
        return $this->hasOne(Visit::class);
    }

    public function vitalSign()
    {
        return $this->hasOne(VitalSign::class)->latest('recorded_at');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getVisitTypeLabelAttribute(): string
    {
        return self::VISIT_TYPE_LABELS[$this->visit_type] ?? $this->visit_type;
    }
}
