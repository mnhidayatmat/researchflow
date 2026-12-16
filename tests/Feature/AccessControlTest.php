<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiProject;
use App\Models\File;
use App\Models\Folder;
use App\Models\Meeting;
use App\Models\ProgressReport;
use App\Models\Student;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private User $userA;
    private User $userB;
    private Student $studentA;
    private Student $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        $this->supervisor = $this->user('supervisor');
        $this->userA = $this->user('student');
        $this->userB = $this->user('student');
        $this->studentA = $this->userA->student()->create(['status' => 'active', 'supervisor_id' => $this->supervisor->id]);
        $this->studentB = $this->userB->student()->create(['status' => 'active', 'supervisor_id' => $this->user('supervisor')->id]);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active', ...$attributes])->fresh();
    }

    private function task(Student $student, array $attributes = []): Task
    {
        return $student->tasks()->create(['title' => 'Task', 'status' => 'in_progress', 'assigned_by' => $student->user_id, ...$attributes]);
    }

    private function fileFor(Student $student): File
    {
        Storage::disk('local')->put("f{$student->id}.txt", "content-{$student->id}");

        return $student->files()->create([
            'uploaded_by' => $student->user_id, 'name' => 'f.txt', 'original_name' => 'f.txt',
            'path' => "f{$student->id}.txt", 'disk' => 'local', 'mime_type' => 'text/plain', 'size' => 9, 'is_latest' => true,
        ]);
    }

    private function meeting(Student $student): Meeting
    {
        return $student->meetings()->create([
            'title' => 'Private meeting', 'type' => 'supervision', 'mode' => 'online', 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'created_by' => $student->user_id,
        ]);
    }

    public function test_files_of_another_student_are_unreachable_through_own_student_url(): void
    {
        $file = $this->fileFor($this->studentB);
        $base = "/students/{$this->studentA->id}/files/{$file->id}";

        $this->actingAs($this->userA);
        $this->get("{$base}/download")->assertNotFound();
        $this->get("{$base}/versions")->assertNotFound();
        $this->post("{$base}/version")->assertNotFound();
        $this->delete($base)->assertNotFound();
        $this->get("/students/{$this->studentB->id}/files/{$file->id}/download")->assertForbidden();
        $this->assertNotSoftDeleted($file);
    }

    public function test_owner_and_supervisor_can_download_file(): void
    {
        $file = $this->fileFor($this->studentA);

        foreach ([$this->userA, $this->supervisor, $this->user('admin')] as $user) {
            $response = $this->actingAs($user)->get("/students/{$this->studentA->id}/files/{$file->id}/download");
            $this->assertSame(200, $response->baseResponse->getStatusCode());
        }
    }

    public function test_folder_of_another_student_is_rejected(): void
    {
        $folder = Folder::create(['student_id' => $this->studentB->id, 'name' => 'Secret', 'path' => '/secret']);

        $this->actingAs($this->userA);
        $this->get("/students/{$this->studentA->id}/files?folder={$folder->id}")->assertNotFound();
        $this->delete("/students/{$this->studentA->id}/folders/{$folder->id}")->assertNotFound();
    }

    public function test_deleting_a_folder_leaves_other_files_alone(): void
    {
        $folder = Folder::create(['student_id' => $this->studentA->id, 'name' => 'Drafts', 'path' => 'files/a/Drafts']);
        Storage::disk('local')->put('inside.txt', 'x');
        $inside = $this->studentA->files()->create([
            'folder_id' => $folder->id, 'uploaded_by' => $this->userA->id, 'name' => 'inside.txt', 'original_name' => 'inside.txt',
            'path' => 'inside.txt', 'disk' => 'local', 'mime_type' => 'text/plain', 'size' => 1, 'is_latest' => true,
        ]);
        $own = $this->fileFor($this->studentA);
        $other = $this->fileFor($this->studentB);

        $this->actingAs($this->userA)->delete("/students/{$this->studentA->id}/folders/{$folder->id}")->assertSessionHas('success');

        $this->assertModelMissing($inside);
        Storage::disk('local')->assertMissing('inside.txt');
        Storage::disk('local')->assertExists([$own->path, $other->path]);
    }

    public function test_task_api_blocks_other_students(): void
    {
        $task = $this->task($this->studentB);
        $student = $this->studentB->id;

        $this->actingAs($this->userA);
        $this->getJson("/api/students/{$student}/tasks")->assertForbidden();
        $this->getJson("/api/students/{$student}/tasks/gantt")->assertForbidden();
        $this->putJson("/api/tasks/{$task->id}/status", ['status' => 'planned'])->assertForbidden();
        $this->putJson("/api/tasks/{$task->id}/progress", ['progress' => 5])->assertForbidden();
        $this->putJson("/api/tasks/{$task->id}/dates", ['due_date' => '2030-01-01'])->assertForbidden();
        $this->get("/students/{$this->studentA->id}/tasks/{$task->id}")->assertNotFound();
        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_reorder_changes_nothing_when_any_task_is_not_allowed(): void
    {
        $own = $this->task($this->studentA, ['sort_order' => 1]);
        $other = $this->task($this->studentB, ['sort_order' => 1]);

        $this->actingAs($this->userA)->postJson('/api/tasks/reorder', ['tasks' => [
            ['id' => $own->id, 'sort_order' => 9],
            ['id' => $other->id, 'sort_order' => 9],
        ]])->assertForbidden();

        $this->assertEquals(1, $own->fresh()->sort_order);
        $this->assertEquals(1, $other->fresh()->sort_order);
    }

    public function test_student_submits_for_review_but_cannot_complete_a_task(): void
    {
        $task = $this->task($this->studentA);
        $form = ['title' => 'Task', 'priority' => 'low', 'status' => 'completed'];

        $this->actingAs($this->userA);
        $this->putJson("/api/tasks/{$task->id}/status", ['status' => 'completed'])->assertForbidden();
        $this->postJson('/api/tasks/reorder', ['tasks' => [['id' => $task->id, 'sort_order' => 0, 'status' => 'completed']]])->assertForbidden();
        $this->put("/students/{$this->studentA->id}/tasks/{$task->id}", $form)->assertForbidden();
        $this->putJson("/api/tasks/{$task->id}/status", ['status' => 'waiting_review'])->assertOk();
        $this->assertSame('waiting_review', $task->fresh()->status);

        $this->actingAs($this->supervisor)->putJson("/api/tasks/{$task->id}/status", ['status' => 'completed'])->assertOk();
        $this->assertSame('completed', $task->fresh()->status);

        $this->actingAs($this->userA)->put("/students/{$this->studentA->id}/tasks/{$task->id}", $form)->assertRedirect();
    }

    public function test_task_pages_render_for_student_and_supervisor(): void
    {
        $task = $this->task($this->studentA);

        foreach (['tasks.show' => [$this->studentA, $task], 'tasks.edit' => [$this->studentA, $task]] as $route => $parameters) {
            $this->actingAs($this->userA)->get(route($route, $parameters))->assertOk()->assertSee('canComplete: false', false);
            $this->actingAs($this->supervisor)->get(route($route, $parameters))->assertOk()->assertSee('canComplete: true', false);
        }

        $index = route('tasks.index', $this->studentA);
        $this->actingAs($this->userA)->get($index)->assertOk()->assertSee('data-kanban-locked', false);
        $this->actingAs($this->supervisor)->get($index)->assertOk()->assertDontSee('data-kanban-locked', false);
    }

    public function test_meetings_are_limited_to_the_student_and_their_supervisors(): void
    {
        $meeting = $this->meeting($this->studentB);
        $update = ['notes' => 'x', 'status' => 'cancelled'];
        $create = ['title' => 'x', 'type' => 'supervision', 'mode' => 'online', 'scheduled_at' => now()->addDay()->toDateTimeString()];

        $this->actingAs($this->userA);
        $this->get("/students/{$this->studentA->id}/meetings/{$meeting->id}")->assertNotFound();
        $this->put("/students/{$this->studentA->id}/meetings/{$meeting->id}", $update)->assertNotFound();
        $this->put("/students/{$this->studentB->id}/meetings/{$meeting->id}", $update)->assertForbidden();
        $this->post("/students/{$this->studentB->id}/meetings", $create)->assertForbidden();
        $this->assertSame('scheduled', $meeting->fresh()->status);

        $own = $this->meeting($this->studentA);
        $this->actingAs($this->supervisor)->put("/students/{$this->studentA->id}/meetings/{$own->id}", $update)->assertRedirect();
        $this->assertSame('cancelled', $own->fresh()->status);
    }

    public function test_reports_of_another_student_are_blocked(): void
    {
        $report = $this->studentB->progressReports()->create(['title' => 'R', 'content' => 'C', 'type' => array_key_first(ProgressReport::typeOptions()), 'status' => 'submitted']);

        $this->actingAs($this->userA)->get("/students/{$this->studentB->id}/reports/{$report->id}")->assertForbidden();
        $this->actingAs($this->userA)->get("/students/{$this->studentA->id}/reports/{$report->id}")->assertNotFound();
        $this->actingAs($this->supervisor)->get("/students/{$this->studentB->id}/reports/{$report->id}")->assertForbidden();
    }

    public function test_ai_document_endpoints_check_ownership(): void
    {
        $pro = tap($this->userA)->update(['plan' => 'pro']);
        $own = $this->fileFor($this->studentA);
        $other = $this->fileFor($this->studentB);

        $this->actingAs($pro);
        $this->postJson('/api/ai/documents/compare', ['file1_id' => $own->id, 'file2_id' => $other->id])->assertForbidden();
        $this->getJson("/api/ai/students/{$this->studentB->id}/files/{$other->id}/compare-versions")->assertForbidden();
        $this->getJson("/api/ai/students/{$this->studentA->id}/files/{$other->id}/compare-versions")->assertNotFound();
        $this->getJson("/api/ai/students/{$this->studentA->id}/files/{$other->id}/changes-summary")->assertNotFound();
        // 400 means access was allowed and only the AI provider is missing
        $this->getJson("/api/ai/students/{$this->studentA->id}/files/{$own->id}/compare-versions")->assertStatus(400);
    }

    public function test_ai_chat_rejects_files_and_students_the_user_cannot_view(): void
    {
        $this->userA->update(['plan' => 'pro']);
        $own = $this->fileFor($this->studentA);
        $other = $this->fileFor($this->studentB);

        $this->actingAs($this->userA);
        $this->postJson('/api/ai/conversations', ['context_files' => [$other->id]])->assertForbidden();
        $this->postJson('/api/ai/conversations', ['student_id' => $this->studentB->id])->assertForbidden();
        $this->postJson('/api/ai/projects', ['name' => 'x', 'student_id' => $this->studentB->id])->assertForbidden();
        $this->postJson('/api/ai/conversations', ['student_id' => $this->studentA->id, 'context_files' => [$own->id]])->assertCreated();

        $project = AiProject::create(['user_id' => $this->userA->id, 'name' => 'p']);
        $conversation = AiConversation::create(['user_id' => $this->userA->id, 'project_id' => $project->id, 'title' => 't', 'scope' => 'general']);
        $this->postJson("/api/ai/conversations/{$conversation->id}/messages", ['message' => 'hi', 'context_files' => [$other->id]])->assertForbidden();
    }

    public function test_previously_attached_foreign_files_are_not_sent_to_the_ai(): void
    {
        $this->userA->update(['plan' => 'pro']);
        $own = $this->fileFor($this->studentA);
        $other = $this->fileFor($this->studentB);
        $project = AiProject::create(['user_id' => $this->userA->id, 'name' => 'p']);
        $conversation = AiConversation::create([
            'user_id' => $this->userA->id, 'project_id' => $project->id, 'title' => 't', 'scope' => 'general',
            'context_files' => [$own->id, $other->id],
        ]);

        \App\Models\AiProvider::create(['name' => 'OpenAI', 'slug' => 'openai', 'api_key' => 'test', 'model' => 'test', 'is_active' => true, 'is_default' => true]);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['choices' => [['message' => ['content' => 'ok']]]])]);

        $this->actingAs($this->userA)->postJson("/api/ai/conversations/{$conversation->id}/messages", ['message' => 'hi'])->assertOk();

        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => str_contains($request->body(), "content-{$this->studentA->id}")
            && !str_contains($request->body(), "content-{$this->studentB->id}"));
    }

    public function test_cowork_server_file_access_is_gone(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->getJson('/api/ai/cowork/directories')->assertNotFound();
        $this->actingAs($admin)->postJson('/api/ai/conversations/1/cowork')->assertNotFound();
    }

    public function test_literature_import_only_reads_own_upload_and_known_fields(): void
    {
        $url = "/students/{$this->studentA->id}/literature/import";
        $csv = "Title,Owner\nPaper,{$this->studentB->id}\n";
        $mapping = ['A' => 'title', 'B' => 'student_id'];
        Storage::disk('local')->put('private.csv', $csv);
        Storage::disk('local')->put("literature-imports/{$this->userB->id}/x.csv", $csv);
        Storage::disk('local')->put("literature-imports/{$this->userA->id}/x.csv", $csv);

        $this->actingAs($this->userA);
        $this->postJson($url, ['filePath' => 'private.csv', 'mapping' => $mapping])->assertStatus(422);
        $this->postJson($url, ['filePath' => "literature-imports/{$this->userB->id}/x.csv", 'mapping' => $mapping])->assertStatus(422);
        $this->postJson($url, ['filePath' => "literature-imports/{$this->userA->id}/../../private.csv", 'mapping' => $mapping])->assertStatus(422);
        $this->postJson($url, ['filePath' => "literature-imports/{$this->userA->id}/x.csv", 'mapping' => $mapping])->assertOk();

        $this->assertDatabaseHas('literature_entries', ['title' => 'Paper', 'student_id' => $this->studentA->id]);
        $this->assertDatabaseMissing('literature_entries', ['student_id' => $this->studentB->id]);
    }
}
