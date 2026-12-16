<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BrevoTransactionalEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

class RegisterUniversityNameTest extends TestCase
{
    use RefreshDatabase;

    private MockInterface $brevo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brevo = $this->mock(BrevoTransactionalEmailService::class);
    }

    private function studentPayload(array $overrides = []): array
    {
        return [
            'role' => 'student',
            'name' => 'Student User',
            'email' => 'student@example.com',
            'university_name' => 'Universiti Test',
            'matric_number' => 'MSC2026001',
            'programme_name' => 'Master of Science',
            'supervisor_email' => 'supervisor@example.com',
            'cosupervisor_email' => 'cosupervisor@example.com',
            'phone' => '0123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            ...$overrides,
        ];
    }

    public function test_student_registration_links_supervisors_and_persists_university_name(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor', 'email' => 'supervisor@example.com', 'status' => 'active']);
        $cosupervisor = User::factory()->create(['role' => 'cosupervisor', 'email' => 'cosupervisor@example.com', 'status' => 'active']);

        $this->brevo->shouldReceive('sendSupervisorApprovalRequest')->twice();
        $this->brevo->shouldReceive('sendEmailVerification')->once();

        $this->post('/register', $this->studentPayload())->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'student@example.com',
            'role' => 'student',
            'university_name' => 'Universiti Test',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('students', [
            'user_id' => User::where('email', 'student@example.com')->value('id'),
            'programme_name' => 'Master of Science',
            'supervisor_id' => $supervisor->id,
            'cosupervisor_id' => $cosupervisor->id,
            'status' => 'pending',
        ]);
    }

    public function test_supervisor_registration_persists_university_name_and_waits_for_an_administrator(): void
    {
        $this->brevo->shouldReceive('sendEmailVerification')->once();

        $this->post('/register', [
            'role' => 'supervisor',
            'title' => 'Dr.',
            'name' => 'Lecturer User',
            'email' => 'lecturer@example.com',
            'university_name' => 'Universiti Test',
            'staff_id' => 'SV1001',
            'department' => 'Computer Science',
            'faculty' => 'Faculty of Computing',
            'phone' => '0123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'lecturer@example.com',
            'role' => 'supervisor',
            'university_name' => 'Universiti Test',
            'status' => 'pending',
        ]);
    }

    public function test_student_registration_requires_programme_name_and_supervisor_email(): void
    {
        $this->from('/register')
            ->post('/register', $this->studentPayload(['programme_name' => '', 'supervisor_email' => '']))
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['programme_name', 'supervisor_email']);

        $this->assertDatabaseMissing('users', ['email' => 'student@example.com']);
    }

    public function test_student_can_register_before_the_supervisor_has_an_account(): void
    {
        $this->brevo->shouldReceive('sendEmailVerification')->once();
        $this->brevo->shouldNotReceive('sendSupervisorApprovalRequest');

        $this->post('/register', $this->studentPayload())->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', [
            'supervisor_id' => null,
            'supervisor_email' => 'supervisor@example.com',
            'cosupervisor_id' => null,
            'cosupervisor_email' => 'cosupervisor@example.com',
        ]);
    }

    public function test_verified_pending_student_can_sign_in_without_admin_approval(): void
    {
        User::factory()->create([
            'email' => 'pending@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'pending',
        ]);

        $this->post('/login', ['email' => 'pending@example.com', 'password' => 'password123'])
            ->assertRedirect('/student/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'pending@example.com', 'status' => 'active']);
    }

    public function test_supervisor_login_ignores_student_intended_url(): void
    {
        User::factory()->create([
            'email' => 'supervisor-login@example.com',
            'password' => Hash::make('password123'),
            'role' => 'supervisor',
            'status' => 'active',
        ]);

        $this->withSession(['url.intended' => 'http://localhost/student/dashboard'])
            ->post('/login', ['email' => 'supervisor-login@example.com', 'password' => 'password123'])
            ->assertRedirect('/supervisor/dashboard');
    }
}
