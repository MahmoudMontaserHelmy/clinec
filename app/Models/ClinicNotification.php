<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Persistent clinic notification stored for both real-time delivery and offline sync.
 */
class ClinicNotification extends Model
{
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';
    protected $table = 'notifications';

    protected $fillable = [
        'id',
        'clinic_id',
        'recipient_user_id',
        'sender_user_id',
        'type',
        'title',
        'body',
        'data',
        'action_url',
        'sound_type',
        'priority',
        'idempotency_key',
        'read_at',
        'acknowledged_at',
        'created_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
