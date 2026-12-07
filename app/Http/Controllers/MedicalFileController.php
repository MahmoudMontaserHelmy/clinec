<?php

namespace App\Http\Controllers;

use App\Models\MedicalFile;
use App\Models\Patient;
use App\Services\AuditService;
use App\Services\MedicalFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MedicalFileController extends Controller
{
    public function upload(Request $request, Patient $patient, MedicalFileService $fileService)
    {
        abort_if((int) $patient->clinic_id !== (int) $request->user()->clinic_id, 403);

        $data = $request->validate([
            'file' => ['required', 'file'],
            'category' => ['required', 'in:radiology,lab,report,prescription,other'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'request_id' => ['nullable', 'integer', 'exists:lab_radiology_requests,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $record = $fileService->storeUploadedFile(
            $request->file('file'),
            $patient,
            $request->user(),
            $data['category'],
            $data['visit_id'] ?? null,
            $data['request_id'] ?? null,
            $data['notes'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json(['file' => $record], 201);
        }

        return back()->with('success', 'تم رفع الملف الطبي وحفظه بأمان.');
    }

    public function signedUrl(Request $request, MedicalFile $file, MedicalFileService $fileService)
    {
        abort_if((int) $file->clinic_id !== (int) $request->user()->clinic_id, 403);

        return response()->json($fileService->generateSignedUrls($file));
    }

    public function stream(Request $request, MedicalFile $file, AuditService $audit)
    {
        abort_if((int) $file->clinic_id !== (int) $request->user()->clinic_id, 403);

        $disk = Storage::disk($file->storage_disk);
        abort_unless($disk->exists($file->stored_path), 404, 'الملف غير موجود على وحدة التخزين.');

        $isDownload = $request->boolean('download');
        $audit->log(
            $isDownload ? 'file.download' : 'file.preview',
            'MedicalFile',
            $file->id,
            null,
            ['original_name' => $file->original_name],
            $request->user(),
            $request
        );

        $disposition = $isDownload ? 'attachment' : 'inline';
        $safeName = str_replace(['"', "\r", "\n"], '', $file->original_name);

        return response($disk->get($file->stored_path), 200, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function destroy(Request $request, MedicalFile $file, MedicalFileService $fileService)
    {
        abort_if((int) $file->clinic_id !== (int) $request->user()->clinic_id, 403);
        $fileService->softDelete($file, $request->user());

        return back()->with('success', 'تم حذف الملف (حذف ناعم) وتسجيل العملية في سجل التدقيق.');
    }
}
