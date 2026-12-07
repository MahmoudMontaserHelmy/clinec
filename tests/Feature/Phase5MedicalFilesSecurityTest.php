<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\MedicalFile;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\ClinicDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5MedicalFilesSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicDemoSeeder::class);
        Storage::fake('private_medical');
    }

    public function test_disguised_executable_or_php_file_with_jpg_extension_is_rejected()
    {
        $doctor = User::where('email', 'karim@clinic.local')->firstOrFail();
        $patient = Patient::firstOrFail();

        $fakeJpg = UploadedFile::fake()->createWithContent('malicious.jpg', "<html><body><script>alert('xss')</script></body></html>");

        $this->actingAs($doctor)
            ->postJson(route('files.upload', $patient), [
                'file' => $fakeJpg,
                'category' => 'radiology',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertEquals(0, MedicalFile::count());
    }

    public function test_valid_pdf_upload_streams_only_via_signed_url_and_records_audit_and_soft_delete()
    {
        $doctor = User::where('email', 'karim@clinic.local')->firstOrFail();
        $patient = Patient::firstOrFail();

        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";
        $pdf = UploadedFile::fake()->createWithContent('lab_result.pdf', $pdfBytes);

        $this->actingAs($doctor)
            ->post(route('files.upload', $patient), [
                'file' => $pdf,
                'category' => 'lab',
            ])
            ->assertSessionHasNoErrors();

        $file = MedicalFile::firstOrFail();
        $this->assertEquals('application/pdf', $file->mime_type);
        Storage::disk('private_medical')->assertExists($file->stored_path);

        // Unsigned stream URL must be rejected (403).
        $this->actingAs($doctor)
            ->get(route('files.stream', $file))
            ->assertStatus(403);

        // Signed URL succeeds and logs audit.
        $signed = $this->actingAs($doctor)
            ->getJson(route('files.signed-url', $file))
            ->assertOk()
            ->json();

        $this->actingAs($doctor)
            ->get($signed['preview_url'])
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertTrue(AuditLog::where('action', 'file.preview')->where('auditable_id', $file->id)->exists());

        // Soft delete keeps record in DB with deleted_at set.
        $this->actingAs($doctor)
            ->delete(route('files.destroy', $file))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('medical_files', ['id' => $file->id]);
    }
}
