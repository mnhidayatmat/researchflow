<?php

namespace Tests\Feature;

use App\Models\JourneyTemplate;
use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use App\Services\BrevoTransactionalEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SupervisionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->mock(BrevoTransactionalEmailService::class)->shouldIgnoreMissing();
        $this->supervisor = $this->user('supervisor', ['email' => 'sv@example.com']);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active', ...$attributes])->fresh();
    }

    private function student(array $attributes = []): Student
    {
        return $this->user('student')->student()->create([
            'status' => 'active', 'programme_name' => 'MSc', 'student_category' => 'master', 'supervisor_id' => $this->supervisor->id, ...$attributes,
        ])->fresh();
    }

    public function test_student_goes_from_registration_to_a_confirmed_meeting_log(): void
    {
        $this->post('/register', [
            'role' => 'student', 'name' => 'Aina Student', 'email' => 'aina@example.com', 'programme_name' => 'MSc Mechanical', 'student_category' => 'master',
            'university_name' => 'UTM', 'supervisor_email' => 'sv@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'aina@example.com')->sole();
        $student = $user->student;
        $user->markEmailAsVerified();

        $this->post(URL::temporarySignedRoute('supervisor.student.approve.store', now()->addDay(), ['student' => $student->id, 'role' => 'supervisor']))->assertOk();
        $this->post('/login', ['email' => 'aina@example.com', 'password' => 'password123'])->assertRedirect('/student/dashboard');
        $this->get('/student/dashboard')->assertOk()->assertSee('Next milestones')->assertSee('Research title confirmed');
        $this->get("/students/{$student->id}/milestones")->assertOk()->assertSee('Proposal defence');

        $this->post("/students/{$student->id}/meetings", [
            'title' => 'First meeting', 'type' => 'supervision', 'mode' => 'in_person', 'scheduled_at' => now()->addHour()->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();
        $meeting = $student->meetings()->sole();
        $url = "/students/{$student->id}/meetings/{$meeting->id}";

        $this->post("{$url}/confirm")->assertForbidden();
        $this->put($url, ['status' => 'completed', 'notes' => 'Agreed the scope.', 'action_items' => [['description' => 'Draft the outline', 'due_date' => now()->addWeek()->toDateString()]]])
            ->assertSessionHasNoErrors();

        $this->get($url)->assertOk()->assertSee('Confirm notes');
        $this->post("{$url}/confirm", ['version' => 'stale'])->assertSessionHas('error');
        $this->post("{$url}/confirm", ['version' => $meeting->fresh()->notesVersion()])->assertSessionHas('success');
        $this->post("{$url}/confirm", ['version' => $meeting->fresh()->notesVersion()])->assertForbidden();
        $this->get("{$url}/log")->assertNotFound();

        $this->actingAs($this->supervisor)->get('/supervisor/dashboard')->assertOk()->assertSee('Notes to confirm: First meeting');
        $this->post("{$url}/confirm", ['version' => $meeting->fresh()->notesVersion()])->assertSessionHas('success');

        $this->assertTrue($meeting->fresh()->isConfirmed());
        $this->put($url, ['status' => 'completed', 'notes' => 'Changed'])->assertSessionHas('error');
        $this->assertSame('Agreed the scope.', $meeting->fresh()->notes);

        foreach (["{$url}/log", "/students/{$student->id}/supervision-log"] as $pdf) {
            $response = $this->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
        $this->get($url)->assertOk()->assertSee('Download PDF');
        $this->get("/students/{$student->id}/meetings")->assertOk()->assertSee('Supervision log (PDF)');
    }

    public function test_changing_notes_clears_a_single_confirmation(): void
    {
        $student = $this->student();
        $meeting = $student->meetings()->create(['title' => 'M', 'scheduled_at' => now()->subDay(), 'created_by' => $this->supervisor->id, 'status' => 'completed', 'notes' => 'A', 'student_confirmed_at' => now()]);

        $this->actingAs($this->supervisor)->put("/students/{$student->id}/meetings/{$meeting->id}", ['status' => 'completed', 'notes' => 'A'])->assertSessionHasNoErrors();
        $this->assertNotNull($meeting->fresh()->student_confirmed_at);

        $this->put("/students/{$student->id}/meetings/{$meeting->id}", ['status' => 'completed', 'notes' => 'B']);
        $this->assertNull($meeting->fresh()->student_confirmed_at);
    }

    public function test_action_items_become_tasks_and_follow_them(): void
    {
        $student = $this->student();
        $meeting = $student->meetings()->create(['title' => 'M', 'scheduled_at' => now()->subDay(), 'created_by' => $this->supervisor->id]);
        $item = $meeting->actionItems()->create(['description' => 'Run the pilot test', 'due_date' => '2027-01-10']);
        $other = $meeting->actionItems()->create(['description' => 'Email the lab']);
        $url = "/students/{$student->id}/meetings/{$meeting->id}/action-items";

        $this->actingAs($this->supervisor);
        $this->post("{$url}/{$item->id}/task")->assertSessionHas('success');
        $this->post("{$url}/{$item->id}/task");
        $task = $student->tasks()->sole();
        $this->assertSame('Run the pilot test', $task->title);
        $this->assertSame('2027-01-10', $task->due_date->toDateString());

        $this->put("{$url}/{$item->id}")->assertSessionHas('error');
        $this->putJson("/api/tasks/{$task->id}/status", ['status' => 'completed'])->assertOk();
        $this->assertTrue($item->fresh()->is_completed);

        $this->put("{$url}/{$other->id}");
        $this->assertTrue($other->fresh()->is_completed);
        $this->get("/students/{$student->id}/meetings/{$meeting->id}")->assertOk()->assertSee('Open task');

        $foreign = $this->student()->meetings()->create(['title' => 'X', 'scheduled_at' => now(), 'created_by' => $this->supervisor->id])->actionItems()->create(['description' => 'Y']);
        $this->put("{$url}/{$foreign->id}")->assertNotFound();
        $this->post("{$url}/{$foreign->id}/task")->assertNotFound();
    }

    public function test_milestone_permissions_and_progress(): void
    {
        $student = $this->student(['start_date' => '2026-01-05']);
        $milestone = $student->milestones()->first();
        $this->assertSame('2026-03-02', $milestone->due_date->toDateString());
        $url = "/students/{$student->id}/milestones/{$milestone->id}";

        $this->actingAs($student->user);
        $this->put($url, ['status' => 'completed'])->assertForbidden();
        $this->put($url, ['status' => 'in_progress', 'name' => 'Renamed'])->assertRedirect();
        $this->assertSame(['in_progress', 'Research title confirmed'], [$milestone->fresh()->status, $milestone->fresh()->name]);
        $this->delete($url)->assertForbidden();
        $this->post("/students/{$student->id}/stages/{$milestone->stage_id}/milestones", ['name' => 'X'])->assertForbidden();

        $this->actingAs($this->supervisor);
        $this->get("/students/{$student->id}/milestones")->assertOk()->assertSee('Add milestone');
        $this->put($url, ['status' => 'completed', 'name' => 'Title agreed', 'due_date' => '2026-03-09'])->assertRedirect();
        $this->assertSame('Title agreed', $milestone->fresh()->name);
        $this->assertSame((int) round(1 / $student->milestones()->count() * 100), (int) $student->fresh()->overall_progress);
        $this->post("/students/{$student->id}/stages/{$milestone->stage_id}/milestones", ['name' => 'Extra'])->assertSessionHas('success');
        $this->delete($url)->assertSessionHas('success');
        $this->assertSame(0, (int) $student->fresh()->overall_progress);

        $foreign = $this->user('student')->student()->create(['status' => 'active', 'student_category' => 'phd'])->milestones()->first();
        $this->put("/students/{$student->id}/milestones/{$foreign->id}", ['status' => 'completed'])->assertNotFound();
        $this->delete("/students/{$student->id}/milestones/{$foreign->id}")->assertNotFound();
        $this->post("/students/{$student->id}/stages/{$foreign->stage_id}/milestones", ['name' => 'X'])->assertNotFound();
        $this->post("/students/{$student->id}/tasks", ['title' => 'T', 'priority' => 'low', 'milestone_id' => $foreign->id])->assertSessionHasErrors('milestone_id');
    }

    public function test_supervisor_adds_a_template_to_an_existing_student(): void
    {
        $student = $this->student(['student_category' => 'Something else']);
        $this->assertNull($student->journey);
        $template = JourneyTemplate::where('student_category', 'phd')->sole();
        $payload = ['template_id' => $template->id, 'start_date' => '2026-02-02'];

        $this->actingAs($student->user)->post("/students/{$student->id}/milestones/apply", $payload)->assertForbidden();
        $this->actingAs($this->supervisor)->get("/students/{$student->id}/milestones")->assertOk()->assertSee('Choose a template');
        $this->post("/students/{$student->id}/milestones/apply", $payload)->assertSessionHas('success');
        $this->post("/students/{$student->id}/milestones/apply", $payload)->assertSessionHas('error');
        $this->assertSame(12, $student->milestones()->count());
    }

    public function test_admin_edits_templates_and_creates_a_student_with_them(): void
    {
        $this->actingAs($this->user('admin'));
        $programme = Programme::create(['name' => 'PhD Mech', 'code' => 'PM', 'slug' => 'pm', 'is_active' => true, 'duration_months' => 36]);

        $this->get('/admin/journey-templates')->assertOk()->assertSee('Doctor of Philosophy');
        $this->get('/admin/journey-templates/create')->assertOk();
        $this->post('/admin/journey-templates', [
            'name' => 'Mech PhD', 'applies_to' => "programme:{$programme->id}", 'is_active' => 1,
            'stages' => [['name' => 'Only stage', 'milestones' => [['name' => 'Gate 1', 'week_offset' => 4], ['name' => 'Gate 2', 'week_offset' => '']]]],
        ])->assertSessionHasNoErrors();
        $template = JourneyTemplate::where('name', 'Mech PhD')->sole();
        $this->get("/admin/journey-templates/{$template->id}/edit")->assertOk()->assertSee('Gate 1');
        $this->post('/admin/journey-templates', ['name' => 'Bad', 'stages' => [['name' => '', 'milestones' => []]]])->assertSessionHasErrors();

        $this->post('/admin/students', [
            'name' => 'New One', 'email' => 'new@example.com', 'matric_number' => 'M1', 'programme_id' => $programme->id, 'supervisor_id' => $this->supervisor->id,
            'start_date' => '2026-03-02', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/students');

        $student = User::where('email', 'new@example.com')->sole()->student;
        $this->assertEqualsCanonicalizing(['Gate 1', 'Gate 2'], $student->milestones()->pluck('name')->all());

        $this->delete("/admin/journey-templates/{$template->id}")->assertRedirect();
        $this->assertSame(2, $student->milestones()->count());
    }
}
