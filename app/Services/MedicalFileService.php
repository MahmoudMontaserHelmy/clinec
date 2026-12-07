<?php

namespace App\Services;

use App\Models\ClinicSetting;
use App\Models\LabRadiologyRequest;
use App\Models\MedicalFile;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Handles secure external medical file storage, magic-byte MIME validation, signed URLs, and soft deletion.
 */
class MedicalFileService
{
    private AuditService $audit;

    public function __construct(AuditService $audit)
    {
        $this->audit = $audit;
    }

    /**
     * Validate file signature/magic-bytes and store outside web root.
     */
    public function storeUploadedFile(
        UploadedFile $file,
        Patient $patient,
        User $actor,
        string $category,
        ?int $visitId = null,
        ?int $requestId = null,
        ?string $notes = null
    ): MedicalFile {
        $maxMb = (int) ClinicSetting::getValue(
            $patient->clinic_id,
            'max_file_size_mb',
            config('clinic.files.max_size_mb', 10)
        );
        $maxBytes = max(1, $maxMb) * 1024 * 1024;

        if ($file->getSize() > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => "حجم الملف يتجاوز الحد الأقصى المسموح ({$maxMb} ميجابايت).",
            ]);
        }

        $realPath = $file->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $sample = $realPath ? @file_get_contents($realPath) : $file->get();
        $detectedMime = is_string($sample) && $sample !== ''
            ? ($finfo->buffer(substr($sample, 0, 65536)) ?: '')
            : '';

        // DICOM files may report application/octet-stream from libmagic; verify "DICM" magic bytes at offset 128.
        if ($detectedMime === 'application/octet-stream' && $this->isDicomFile($realPath)) {
            $detectedMime = 'application/dicom';
        }

        $allowedMimes = config('clinic.files.allowed_mimes', [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
            'application/dicom',
        ]);

        if (!in_array($detectedMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => "نوع الملف الفعلي ({$detectedMime}) غير مسموح به أمنياً.",
            ]);
        }

        // Deep content sanity checks against disguised payloads.
        $this->assertMagicContentMatches($realPath, $detectedMime);

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'application/dicom' => 'dcm',
        ];
        $safeExt = $extMap[$detectedMime] ?? 'bin';
        $disk = config('clinic.files.disk', 'private_medical');
        $directory = sprintf('clinic_%d/patient_%d/%s', $patient->clinic_id, $patient->id, now()->format('Y-m'));
        $filename = Str::uuid()->toString() . '.' . $safeExt;
        $storedPath = $directory . '/' . $filename;

        Storage::disk($disk)->putFileAs($directory, $file, $filename);

        $record = MedicalFile::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $patient->id,
            'visit_id' => $visitId,
            'request_id' => $requestId,
            'uploaded_by' => $actor->id,
            'category' => $category,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'stored_path' => $storedPath,
            'storage_disk' => $disk,
            'mime_type' => $detectedMime,
            'file_size_bytes' => (int) $file->getSize(),
            'sha256_hash' => hash_file('sha256', $realPath),
            'notes' => $notes,
        ]);

        if ($requestId) {
            LabRadiologyRequest::where('id', $requestId)
                ->where('patient_id', $patient->id)
                ->update(['status' => 'uploaded']);
        }

        $this->audit->log('file.upload', 'MedicalFile', $record->id, null, [
            'patient_id' => $patient->id,
            'category' => $category,
            'mime_type' => $detectedMime,
            'size' => $record->file_size_bytes,
        ], $actor);

        return $record;
    }

    /**
     * Generate short-lived signed URLs for secure preview & download.
     */
    public function generateSignedUrls(MedicalFile $file): array
    {
        $ttlMinutes = (int) config('clinic.files.signed_url_ttl_minutes', 10);
        $expiresAt = now()->addMinutes($ttlMinutes);

        return [
            'preview_url' => URL::temporarySignedRoute('files.stream', $expiresAt, ['file' => $file->id]),
            'download_url' => URL::temporarySignedRoute('files.stream', $expiresAt, ['file' => $file->id, 'download' => 1]),
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    public function softDelete(MedicalFile $file, User $actor): void
    {
        $file->delete();
        $this->audit->log('file.soft_delete', 'MedicalFile', $file->id, null, [
            'original_name' => $file->original_name,
            'patient_id' => $file->patient_id,
        ], $actor);
    }

    public function storageStats(int $clinicId): array
    {
        $totalBytes = (int) MedicalFile::where('clinic_id', $clinicId)->sum('file_size_bytes');
        $fileCount = MedicalFile::where('clinic_id', $clinicId)->count();

        return [
            'total_bytes' => $totalBytes,
            'total_mb' => round($totalBytes / 1048576, 2),
            'file_count' => $fileCount,
            'archive_after_days' => (int) ClinicSetting::getValue($clinicId, 'archive_after_days', 365),
        ];
    }

    private function isDicomFile(string $path): bool
    {
        $fh = @fopen($path, 'rb');
        if (!$fh) {
            return false;
        }
        fseek($fh, 128);
        $magic = fread($fh, 4);
        fclose($fh);

        return $magic === 'DICM';
    }

    private function assertMagicContentMatches(string $path, string $mime): void
    {
        if (strpos($mime, 'image/') === 0) {
            if (@getimagesize($path) === false) {
                throw ValidationException::withMessages([
                    'file' => 'ملف الصورة تالف أو لا يطابق صيغة صورة حقيقية.',
                ]);
            }
            return;
        }

        if ($mime === 'application/pdf') {
            $fh = @fopen($path, 'rb');
            $header = $fh ? fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($header !== '%PDF-') {
                throw ValidationException::withMessages([
                    'file' => 'محتوى الملف لا يطابق صيغة PDF صالحة.',
                ]);
            }
        }
    }
}
