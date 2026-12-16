<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BrevoTransactionalEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Mockery\MockInterface;
use Tests\TestCase;

class SupervisorApprovalTest extends TestCase
{
    use RefreshDatabase;

    private MockInterface $brevo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->brevo = $this->mock(BrevoTransactionalEmailService::class);
        $this->brevo->shouldReceive('sendEmailVerification')->byDefault();
    }

    private function registerSupervisor(): User
    {
        $this->post('/register', [
            'role' => 'supervisor', 'name' => 'New Lecturer', 'email' => 'new@example.com', 'university_name' => 'U',
            'title' => 'Dr', 'staff_id' => 'S1', 'department' => 'D', 'faculty' => 'F',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        return User::where('email', 'new@example.com')->firstOrFail();
    }

    private function pendingStudent(array $attributes = [])
    {
        return User::factory()->create(['role' => 'student', 'status' => 'active'])
            ->student()->create(['status' => 'pending', 'programme_name' => 'PhD', ...$attributes]);
    }

    public function test_new_supervisor_is_blocked_and_unlinked_until_admin_approves(): void
    {
        $student = $this->pendingStudent(['supervisor_email' => 'new@example.com']);
        $this->brevo->shouldReceive('sendSupervisorApprovalRequest')->once();

        $supervisor = $this->registerSupervisor();
        $this->assertSame('pending', $supervisor->status);
        $this->assertNull($student->fresh()->supervisor_id);

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $supervisor->id, 'hash' => sha1($supervisor->email)]))->assertRedirect('/login');
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame('pending', $supervisor->fresh()->status);

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('1 supervisor account waiting');
        $this->actingAs($admin)->get('/admin/settings/users')->assertOk();
        $this->actingAs($admin)->putJson("/admin/settings/users/{$supervisor->id}/status", ['status' => 'active'])->assertOk();
        $this->assertSame($supervisor->id, $student->fresh()->supervisor_id);

        $this->post('/logout');
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'password123'])->assertRedirect('/supervisor/dashboard');
    }

    public function test_google_sign_up_as_supervisor_waits_for_approval(): void
    {
        $this->withSession(['google_user' => ['id' => 'g1', 'name' => 'G', 'email' => 'g@example.com', 'avatar' => null]])
            ->post('/auth/google/complete', [
                'role' => 'supervisor', 'name' => 'G', 'university_name' => 'U', 'title' => 'Dr',
                'staff_id' => 'S2', 'department' => 'D', 'faculty' => 'F',
            ])->assertRedirect('/login');
        $this->assertGuest();

        $google = (new \Laravel\Socialite\Two\User)->map(['id' => 'g1', 'name' => 'G', 'email' => 'g@example.com']);
        Socialite::shouldReceive('driver->user')->andReturn($google);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame('pending', User::where('email', 'g@example.com')->value('status'));
    }

    public function test_google_sign_up_as_student_still_signs_in_and_notifies_supervisor(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor', 'status' => 'active', 'email' => 'sv@example.com']);
        $this->brevo->shouldReceive('sendSupervisorApprovalRequest')->once();

        $this->withSession(['google_user' => ['id' => 'g2', 'name' => 'S', 'email' => 's@example.com', 'avatar' => null]])
            ->post('/auth/google/complete', [
                'role' => 'student', 'name' => 'S', 'university_name' => 'U', 'programme_name' => 'PhD', 'supervisor_email' => 'sv@example.com',
            ])->assertRedirect('/student/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('students', ['supervisor_id' => $supervisor->id, 'status' => 'pending']);
    }

    public function test_opening_an_email_link_changes_nothing_until_confirmed(): void
    {
        $supervisor = User::factory()->create(['role' => 'supervisor', 'status' => 'active']);
        $student = $this->pendingStudent(['supervisor_id' => $supervisor->id]);
        $approve = URL::temporarySignedRoute('supervisor.student.approve', now()->addDay(), ['student' => $student->id, 'role' => 'supervisor']);
        $deny = URL::temporarySignedRoute('supervisor.student.deny', now()->addDay(), ['student' => $student->id, 'role' => 'supervisor']);

        $this->get($approve)->assertOk()->assertSee('Approve this student?')->assertSee('signature=', false);
        $this->get($deny)->assertOk()->assertSee('Decline this student?');
        $this->assertSame('pending', $student->fresh()->status);
        $this->assertSame($supervisor->id, $student->fresh()->supervisor_id);

        $this->post($approve . 'x')->assertForbidden();
        $this->post($approve)->assertOk();
        $this->assertSame('active', $student->fresh()->status);

        $this->post($deny)->assertOk();
        $this->assertNull($student->fresh()->supervisor_id);
    }
}
