<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key-value configurable settings per clinic.
 */
class ClinicSetting extends Model
{
    protected $fillable = [
        'clinic_id',
        'setting_key',
        'setting_value',
        'description',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Retrieve a typed clinic setting with a fallback default.
     */
    public static function getValue(int $clinicId, string $key, $default = null)
    {
        $row = static::where('clinic_id', $clinicId)->where('setting_key', $key)->first();

        return $row ? $row->setting_value : $default;
    }
}
