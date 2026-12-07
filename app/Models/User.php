<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Authenticated clinic staff member (Admin, Doctor, Nurse, Reception).
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_DOCTOR = 'doctor';
    public const ROLE_NURSE = 'nurse';
    public const ROLE_RECEPTION = 'reception';

    public const ROLE_LABELS = [
        self::ROLE_ADMIN => 'مدير النظام',
        self::ROLE_DOCTOR => 'طبيب',
        self::ROLE_NURSE => 'تمريض',
        self::ROLE_RECEPTION => 'استقبال',
    ];

    protected $fillable = [
        'clinic_id',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
        'notification_muted',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'notification_muted' => 'boolean',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctorProfile()
    {
        return $this->hasOne(Doctor::class);
    }

    public function clinicNotifications()
    {
        return $this->hasMany(ClinicNotification::class, 'recipient_user_id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }

    public function homeRouteName(): string
    {
        switch ($this->role) {
            case self::ROLE_ADMIN:
                return 'admin.dashboard';
            case self::ROLE_DOCTOR:
                return 'doctor.dashboard';
            case self::ROLE_NURSE:
                return 'nurse.dashboard';
            case self::ROLE_RECEPTION:
            default:
                return 'reception.dashboard';
        }
    }
}
