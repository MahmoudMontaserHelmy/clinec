<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyClosure extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'clinic_id',
        'closure_date',
        'total_cash',
        'total_card',
        'total_transfer',
        'total_revenue',
        'total_expenses',
        'net_amount',
        'closed_by',
        'notes',
        'closed_at',
    ];

    protected $casts = [
        'closure_date' => 'date',
        'total_cash' => 'decimal:2',
        'total_card' => 'decimal:2',
        'total_transfer' => 'decimal:2',
        'total_revenue' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'closed_at' => 'datetime',
    ];

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
