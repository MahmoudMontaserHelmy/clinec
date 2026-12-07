<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Metadata record for securely stored external medical files.
 */
class MedicalFile extends Model
{
    use SoftDeletes;

    public const CATEGORY_LABELS = [
        'radiology' => 'أشعة',
        'lab' => 'تحليل',
        'report' => 'تقرير طبي',
        'prescription' => 'روشتة',
        'other' => 'أخرى',
    ];

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'visit_id',
        'request_id',
        'uploaded_by',
        'category',
        'original_name',
        'stored_path',
        'storage_disk',
        'mime_type',
        'file_size_bytes',
        'sha256_hash',
        'notes',
    ];

    protected $casts = [
        'file_size_bytes' => 'integer',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function request()
    {
        return $this->belongsTo(LabRadiologyRequest::class, 'request_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = $this->file_size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format(max(1, $bytes / 1024), 1) . ' KB';
    }
}
