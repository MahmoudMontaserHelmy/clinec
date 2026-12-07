<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ClinicDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicDemoSeeder::class);
    }

    public function test_admin_can_login_and_access_admin_dashboard()
    {
        $response = $this->post('/login', [
            'email' => 'admin@clinic.local',
            'password' => 'Clinic@123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertStatus(200)->assertSee('لوحة تحكم مدير النظام');
    }

    public function test_non_admin_cannot_access_admin_routes()
    {
        $doctor = User::where('email', 'karim@clinic.local')->firstOrFail();

        $this->actingAs($doctor)
            ->get(route('admin.users.index'))
            ->assertStatus(403);
    }

    public function test_deactivated_user_cannot_access_routes()
    {
        $nurse = User::where('email', 'nurse1@clinic.local')->firstOrFail();
        $nurse->update(['is_active' => false]);

        $this->actingAs($nurse)
            ->get(route('home'))
            ->assertRedirect(route('login'));
    }
}
