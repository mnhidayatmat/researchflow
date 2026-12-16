<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\AiResult;
use App\Models\ProgressReport;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiResultTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private Student $student;
    private ProgressReport $report;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->withoutVite();
        $this->supervisor = $this->user('supervisor');
        $this->student = $this->user('student')->student()->create([
            'status' => 'active', 'supervisor_id' => $this->supervisor->id, 'research_title' => 'Porous media',
        ])->fresh();
        $this->report = $this->student->progressReports()->create([
            'title' => 'November', 'type' => 'progress_report', 'status' => 'submitted', 'content' => 'Meshed the model.', 'submitted_at' => now(),
        ]);
        AiProvider::create(['name' => 'OpenAI', 'slug' => 'openai', 'model' => 'm', 'api_key' => 'k', 'is_active' => true, 'is_default' => true]);
    }

    private function user(string $role, string $plan = 'pro'): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active', 'plan' => $plan])->fresh();
    }

    private function fakeAnswer(string $text): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => $text]]]])]);
    }

    public function test_supervisor_gets_a_private_feedback_draft_and_edits_it_before_the_student_sees_it(): void
    {
        $this->fakeAnswer('Good mesh. Add a convergence study.');
        $url = "/students/{$this->student->id}/reports/{$this->report->id}";

        $this->actingAs($this->supervisor)->get($url)->assertOk()->assertSee('Draft with AI');
        $id = $this->postJson("/api/ai/reports/{$this->report->id}/feedback-draft")->assertStatus(202)->json('id');
        $this->getJson("/api/ai/results/{$id}")->assertOk()->assertJson(['status' => 'completed', 'output' => 'Good mesh. Add a convergence study.']);
        Http::assertSent(fn (Request $request) => str_contains($request->body(), 'Meshed the model.') && !str_contains($request->body(), $this->student->user->email));

        $this->assertNull($this->report->fresh()->supervisor_feedback);
        $this->actingAs($this->student->user)->get($url)->assertOk()->assertDontSee('convergence study')->assertDontSee('Draft with AI');
        $this->getJson("/api/ai/results/{$id}")->assertNotFound();
        $this->postJson("/api/ai/reports/{$this->report->id}/feedback-draft")->assertForbidden();

        $this->actingAs($this->supervisor)->post("{$url}/review", ['supervisor_feedback' => 'Edited by me.', 'decision' => 'accepted']);
        $this->actingAs($this->student->user)->get($url)->assertSee('Edited by me.');
    }

    public function test_outsiders_and_free_users_are_rejected(): void
    {
        $this->fakeAnswer('x');

        foreach (['supervisor', 'student'] as $role) {
            $this->actingAs($this->user($role));
            $this->postJson("/api/ai/reports/{$this->report->id}/summary")->assertForbidden();
            $this->postJson("/api/ai/reports/{$this->report->id}/feedback-draft")->assertForbidden();
            $this->postJson("/api/ai/students/{$this->student->id}/deadline-risks")->assertForbidden();
        }

        $this->supervisor->update(['plan' => 'free']);
        $this->actingAs($this->supervisor)->postJson("/api/ai/reports/{$this->report->id}/summary")->assertForbidden();
        $this->get("/students/{$this->student->id}/reports/{$this->report->id}")->assertOk()->assertDontSee('Summarise with AI');
        Http::assertNothingSent();
    }

    public function test_failures_and_timeouts_are_reported(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);

        $id = $this->actingAs($this->supervisor)->postJson("/api/ai/reports/{$this->report->id}/summary")->json('id');
        $this->getJson("/api/ai/results/{$id}")->assertJson(['status' => 'failed', 'output' => null]);

        $result = AiResult::find($id);
        $result->forceFill(['status' => 'pending', 'created_at' => now()->subMinutes(10)])->save();
        $this->getJson("/api/ai/results/{$id}")->assertJson(['status' => 'failed']);
    }

    public function test_daily_limit_covers_every_ai_request(): void
    {
        $this->fakeAnswer('ok');
        $this->actingAs($this->user('admin'))->post('/admin/settings/ai', [
            'ai_daily_limit' => 2, 'providers' => [['slug' => 'custom', 'name' => 'c', 'model' => 'm', 'base_url' => null]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, SystemSetting::get('ai_daily_limit'));

        $this->actingAs($this->supervisor);
        $this->postJson("/api/ai/reports/{$this->report->id}/summary")->assertStatus(202);
        $conversation = $this->postJson('/api/ai/conversations', [])->assertCreated()->json('id') ?? $this->supervisor->aiConversations()->value('id');
        $this->postJson("/api/ai/conversations/{$conversation}/messages", ['message' => 'hi'])->assertOk();
        $this->postJson("/api/ai/reports/{$this->report->id}/summary")->assertStatus(429)->assertJsonStructure(['error']);

        $this->actingAs($this->student->user)->postJson("/api/ai/reports/{$this->report->id}/summary")->assertStatus(202);
        $this->travel(1)->days();
        $this->actingAs($this->supervisor)->postJson("/api/ai/reports/{$this->report->id}/summary")->assertStatus(202);
    }

    public function test_deadline_risks_show_on_both_pages(): void
    {
        $this->fakeAnswer('Start with the late task.');
        $make = fn (string $title, int $start, int $due, int $progress, string $status = 'in_progress') => $this->student->tasks()->create([
            'title' => $title, 'status' => $status, 'priority' => 'high', 'progress' => $progress, 'start_date' => today()->addDays($start), 'due_date' => today()->addDays($due),
        ]);
        $make('Late work', -10, -3, 50);
        $make('Falling behind', -10, 5, 10);
        $make('On track item', -10, 5, 80);
        $make('In review already', -10, -3, 90, 'waiting_review');
        $make('Far away', 0, 60, 0);

        $risks = app(\App\Services\DeadlineRiskService::class)->for($this->student);
        $this->assertSame(['Late work', 'Falling behind'], $risks->pluck('title')->all());
        $this->assertSame(['3 days late', '10% done, 67% of the time used'], $risks->pluck('reason')->all());

        $this->actingAs($this->supervisor)->get("/supervisor/students/{$this->student->id}")->assertOk()->assertSee('Deadline risks')->assertSee('3 days late');
        $this->actingAs($this->student->user)->get('/student/dashboard')->assertOk()->assertSee('Deadline risks');
        $id = $this->postJson("/api/ai/students/{$this->student->id}/deadline-risks")->assertStatus(202)->json('id');
        $this->getJson("/api/ai/results/{$id}")->assertJson(['output' => 'Start with the late task.']);
        $this->get('/student/dashboard')->assertSee('Start with the late task.');
    }
}
