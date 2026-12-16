<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Notifications\SupervisionAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.brevo.api_key' => 'test-key']);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '1'])]);

        $this->travelTo('2026-12-14 02:00:00');
        $this->supervisor = User::factory()->create(['role' => 'supervisor', 'status' => 'active'])->fresh();
        $this->student = User::factory()->create(['role' => 'student', 'status' => 'active'])->fresh()
            ->student()->create(['status' => 'active', 'programme_name' => 'MSc', 'supervisor_id' => $this->supervisor->id]);
    }

    private function titles(User $user): array
    {
        return $user->notifications()->get()->pluck('data.title')->sort()->values()->all();
    }

    private function assertEmailed(string $email, string $subject): void
    {
        Http::assertSent(fn ($request) => $request['to'][0]['email'] === $email && $request['subject'] === $subject);
    }

    public function test_report_submission_alerts_supervisor_and_review_alerts_student(): void
    {
        $this->actingAs($this->student->user)->post("/students/{$this->student->id}/reports", [
            'title' => 'Chapter 1', 'content' => 'Text', 'type' => 'progress_report', 'submit' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Report to review'], $this->titles($this->supervisor));
        $this->assertSame([], $this->titles($this->student->user));
        $this->assertEmailed($this->supervisor->email, 'Report to review');

        $report = $this->student->progressReports()->sole();
        $this->actingAs($this->supervisor)->post("/students/{$this->student->id}/reports/{$report->id}/review", [
            'supervisor_feedback' => 'Add figures', 'decision' => 'revision_needed',
        ]);

        $this->assertSame(['Report needs revision'], $this->titles($this->student->user));
        $this->assertEmailed($this->student->user->email, 'Report needs revision');
        $this->assertCount(1, $this->titles($this->supervisor));
    }

    public function test_draft_reports_stay_silent(): void
    {
        $this->actingAs($this->student->user)->post("/students/{$this->student->id}/reports", [
            'title' => 'Chapter 1', 'content' => 'Text', 'type' => 'progress_report',
        ]);

        $this->assertSame([], $this->titles($this->supervisor));
        Http::assertNothingSent();
    }

    public function test_task_review_and_meeting_alerts(): void
    {
        $this->actingAs($this->supervisor)->post("/students/{$this->student->id}/tasks", ['title' => 'Survey', 'priority' => 'high']);
        $task = $this->student->tasks()->sole();

        $this->actingAs($this->student->user)->postJson('/api/tasks/reorder', ['tasks' => [['id' => $task->id, 'sort_order' => 0, 'status' => 'waiting_review']]])->assertOk();
        $this->post("/students/{$this->student->id}/meetings", [
            'title' => 'Weekly', 'type' => 'supervision', 'mode' => 'online', 'scheduled_at' => '2026-12-20 10:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['New task'], $this->titles($this->student->user));
        $this->assertSame(['Meeting scheduled', 'Task to review'], $this->titles($this->supervisor));
    }

    public function test_email_follows_preferences_and_verification(): void
    {
        $this->actingAs($this->supervisor)->get('/settings/notifications')->assertOk()->assertSee('Weekly summary');
        $this->put('/settings/notifications', ['email' => ['tasks' => 1]])->assertRedirect();
        $this->assertFalse($this->supervisor->fresh()->wantsEmailAbout('reports'));
        $this->assertTrue($this->supervisor->fresh()->wantsEmailAbout('tasks'));

        $this->actingAs($this->student->user)->get('/settings/notifications')->assertOk()->assertDontSee('Weekly summary');

        $this->student->fresh()->progressReports()->create(['title' => 'R', 'content' => 'T', 'type' => 'progress_report', 'status' => 'submitted', 'submitted_at' => now()]);
        $this->assertSame(['Report to review'], $this->titles($this->supervisor));
        Http::assertNothingSent();

        $this->assertFalse(User::factory()->unverified()->create(['status' => 'active'])->wantsEmailAbout('tasks'));
    }

    public function test_daily_reminders_are_grouped_and_sent_once(): void
    {
        foreach (['2026-12-15' => 'Tomorrow', '2026-12-17' => 'In three days', '2026-12-13' => 'Late by one', '2026-12-10' => 'Late by four'] as $due => $title) {
            $this->student->tasks()->create(['title' => $title, 'status' => 'in_progress', 'due_date' => $due]);
        }
        $this->student->meetings()->create(['title' => 'Weekly', 'scheduled_at' => '2026-12-15 10:00', 'created_by' => $this->supervisor->id]);
        $this->student->user->notifications()->delete();
        $this->supervisor->notifications()->delete();
        $this->student->forceFill(['created_at' => '2026-11-14 10:00'])->save();

        $this->artisan('supervision:reminders')->assertSuccessful();
        $this->artisan('supervision:reminders')->assertSuccessful();

        $this->assertSame(['1 task overdue', '2 tasks due soon', 'Meeting tomorrow', 'Time for a progress report'], $this->titles($this->student->user));
        $this->assertSame(['Meeting tomorrow', "No report from {$this->student->user->name}"], $this->titles($this->supervisor));

        $this->travel(1)->days();
        $this->artisan('supervision:reminders');
        $this->assertCount(4, $this->titles($this->student->user));
    }

    public function test_weekly_summary_lists_students_needing_attention(): void
    {
        $idle = User::factory()->create(['role' => 'supervisor', 'status' => 'active']);
        $this->student->tasks()->create(['title' => 'Late', 'status' => 'planned', 'due_date' => '2026-12-01']);

        $this->artisan('supervision:weekly-summary')->assertSuccessful();

        $this->assertSame(['Your supervision week'], $this->titles($this->supervisor));
        $this->assertSame([], $this->titles($idle));
        Http::assertSent(fn ($request) => str_contains($request['htmlContent'], '1 overdue task') && $request['to'][0]['email'] === $this->supervisor->email);
    }

    public function test_bell_lists_and_clears_notifications(): void
    {
        $this->student->notifyStudent(new SupervisionAlert('tasks', 'Hello', 'Body', 'http://localhost/x'));

        $this->actingAs($this->student->user);
        $id = $this->getJson('/api/notifications')->assertJsonPath('unread_count', 1)->assertJsonPath('notifications.0.data.title', 'Hello')->json('notifications.0.id');
        $this->postJson("/api/notifications/{$id}/read")->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }

    public function test_a_failing_mail_service_does_not_break_the_request(): void
    {
        config(['services.brevo.api_key' => null]);

        $this->actingAs($this->student->user)->post("/students/{$this->student->id}/reports", [
            'title' => 'Chapter 1', 'content' => 'Text', 'type' => 'progress_report', 'submit' => 1,
        ])->assertRedirect();

        $this->assertSame(['Report to review'], $this->titles($this->supervisor));
    }
}
