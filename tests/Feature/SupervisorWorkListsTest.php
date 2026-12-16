<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupervisorWorkListsTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    private Student $mine;

    private Student $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->supervisor = $this->user('supervisor');
        $this->mine = $this->student($this->supervisor, 'Aina Mine');
        $this->other = $this->student($this->user('supervisor'), 'Omar Other');

        foreach ([[$this->mine, 'Mine'], [$this->other, 'Foreign']] as [$student, $prefix]) {
            $student->tasks()->create(['title' => "{$prefix} review task", 'status' => 'waiting_review', 'assigned_by' => $this->supervisor->id]);
            $student->tasks()->create(['title' => "{$prefix} late task", 'status' => 'in_progress', 'due_date' => today()->subDay(), 'assigned_by' => $this->supervisor->id]);
            $student->progressReports()->create(['title' => "{$prefix} report", 'content' => 'x', 'type' => 'monthly', 'status' => 'submitted', 'submitted_at' => now()]);
            $student->meetings()->create(['title' => "{$prefix} meeting", 'type' => 'supervision', 'mode' => 'online', 'status' => 'scheduled', 'scheduled_at' => now()->addDay(), 'created_by' => $this->supervisor->id]);
        }
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active', ...$attributes])->fresh();
    }

    private function student(User $supervisor, string $name): Student
    {
        return $this->user('student', ['name' => $name])->student()->create([
            'status' => 'active', 'programme_name' => 'MSc', 'student_category' => 'master', 'supervisor_id' => $supervisor->id,
        ])->fresh();
    }

    public function test_lists_show_only_the_supervisors_own_students(): void
    {
        $this->actingAs($this->supervisor);

        $this->get('/supervisor/tasks')->assertOk()->assertSee('Mine review task')->assertDontSee('Foreign');
        $this->get('/supervisor/reports')->assertOk()->assertSee('Mine report')->assertDontSee('Foreign');
        $this->get('/supervisor/meetings')->assertOk()->assertSee('Mine meeting')->assertDontSee('Foreign');
        $this->get("/supervisor/tasks?student={$this->other->id}")->assertOk()->assertDontSee('Foreign');
    }

    public function test_filters_narrow_the_lists(): void
    {
        $this->actingAs($this->supervisor);

        $this->get('/supervisor/tasks?filter=overdue')->assertSee('Mine late task')->assertDontSee('Mine review task');
        $this->get('/supervisor/reports?filter=accepted')->assertDontSee('Mine report');
        $this->get('/supervisor/meetings?filter=past')->assertDontSee('Mine meeting');
        $this->get('/supervisor/students?search=nobody')->assertSee('No matching students');
        $this->get('/supervisor/students?status=on_hold')->assertSee('No matching students');
        $this->get('/supervisor/students?search=Aina')->assertDontSee('No matching students');
    }

    public function test_students_cannot_open_the_lists(): void
    {
        $this->actingAs($this->mine->user)->get('/supervisor/tasks')->assertForbidden();
    }
}
