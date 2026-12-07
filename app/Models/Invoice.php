<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Patient invoice for clinic appointments and services.
 */
class Invoice extends Model
{
    protected $fillable = [
        'clinic_id',
        'invoice_number',
        'appointment_id',
        'patient_id',
        'doctor_id',
        'subtotal',
        'discount',
        'total_amount',
        'paid_amount',
        'balance_due',
        'status',
        'created_by',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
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

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
