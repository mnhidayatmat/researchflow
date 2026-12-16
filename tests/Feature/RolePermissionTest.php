<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PAGES = [
        '/admin/dashboard', '/admin/students', '/admin/students/create', '/admin/students/{student}', '/admin/students/{student}/edit',
        '/admin/programmes', '/admin/programmes/create', '/admin/settings/storage', '/admin/settings/ai', '/admin/settings/users',
    ];

    private const SUPERVISOR_PAGES = [
        '/supervisor/dashboard', '/supervisor/students', '/supervisor/students/{student}', '/supervisor/grants', '/supervisor/grants/create',
        '/supervisor/collaborators', '/supervisor/publications', '/supervisor/storage',
    ];

    private const STUDENT_PAGES = ['/student/dashboard', '/student/reports'];

    private const SHARED_PAGES = [
        '/students/{student}/tasks', '/students/{student}/tasks/create', '/students/{student}/tasks/{task}', '/students/{student}/tasks/{task}/edit',
        '/students/{student}/reports', '/students/{student}/reports/create', '/students/{student}/reports/{report}',
        '/students/{student}/meetings', '/students/{student}/meetings/create', '/students/{student}/meetings/{meeting}',
        '/students/{student}/publications', '/students/{student}/literature', '/students/{student}/files',
        '/api/students/{student}/tasks', '/api/students/{student}/tasks/gantt', '/api/students/{student}/files',
    ];

    private array $users;
    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        foreach (['admin', 'supervisor', 'cosupervisor', 'student'] as $role) {
            $this->users[$role] = $this->user($role);
        }

        $student = $this->users['student']->student()->create([
            'status' => 'active', 'programme_name' => 'MSc',
            'supervisor_id' => $this->users['supervisor']->id, 'cosupervisor_id' => $this->users['cosupervisor']->id,
        ]);

        $outsider = $this->user('student');
        $outsider->student()->create(['status' => 'active', 'programme_name' => 'MSc']);
        $this->users['other student'] = $outsider;
        $this->users['other supervisor'] = $this->user('supervisor');

        $this->ids = [
            '{student}' => $student->id,
            '{task}' => $student->tasks()->create(['title' => 'Task', 'status' => 'planned', 'assigned_by' => $student->user_id])->id,
            '{report}' => $student->progressReports()->create(['title' => 'Report', 'content' => 'Text', 'type' => 'progress_report', 'status' => 'submitted', 'submitted_at' => now()])->id,
            '{meeting}' => $student->meetings()->create(['title' => 'Meeting', 'type' => 'supervision', 'mode' => 'online', 'scheduled_at' => now()->addDay(), 'created_by' => $student->user_id])->id,
        ];
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active'])->fresh();
    }

    public static function accessMatrix(): array
    {
        return [
            'admin' => ['admin', [200, 403, 403, 200]],
            'supervisor' => ['supervisor', [403, 200, 403, 200]],
            'cosupervisor' => ['cosupervisor', [403, 200, 403, 200]],
            'student' => ['student', [403, 403, 200, 200]],
            'other student' => ['other student', [403, 403, 200, 403]],
            'other supervisor' => ['other supervisor', [403, null, 403, 403]],
            'guest' => [null, [302, 302, 302, 302]],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_each_role_reaches_only_its_own_pages(?string $who, array $expected): void
    {
        if ($who) {
            $this->actingAs($this->users[$who]);
        }

        $results = [];
        foreach ([self::ADMIN_PAGES, self::SUPERVISOR_PAGES, self::STUDENT_PAGES, self::SHARED_PAGES] as $i => $pages) {
            foreach ($pages as $page) {
                $results[$page] = [$this->expectedStatus($page, $expected[$i]), $this->get(strtr($page, $this->ids))->getStatusCode()];
            }
        }

        $this->assertSame(array_map(fn ($r) => $r[0], $results), array_map(fn ($r) => $r[1], $results));
    }

    private function expectedStatus(string $page, ?int $default): int
    {
        return $default ?? ($page === '/supervisor/students/{student}' ? 403 : 200);
    }

    public function test_admin_can_view_as_another_role(): void
    {
        $this->actingAs($this->users['admin']);

        foreach (['supervisor' => self::SUPERVISOR_PAGES, 'student' => self::STUDENT_PAGES] as $role => $pages) {
            $this->withSession(['admin_role_switch' => $role, 'admin_view_as_student_id' => $this->ids['{student}']]);
            foreach ($pages as $page) {
                $this->get(strtr($page, $this->ids))->assertOk();
            }
        }
    }

    public function test_only_supervising_roles_may_review(): void
    {
        $url = strtr('/students/{student}/reports/{report}/review', $this->ids);
        $payload = ['supervisor_feedback' => 'Good', 'decision' => 'accepted'];

        foreach (['student', 'other student', 'other supervisor'] as $who) {
            $this->actingAs($this->users[$who])->post($url, $payload)->assertForbidden();
        }

        foreach (['supervisor', 'cosupervisor', 'admin'] as $who) {
            $this->actingAs($this->users[$who])->post($url, $payload)->assertRedirect();
        }
    }

    public function test_changes_are_written_to_the_audit_log(): void
    {
        $this->actingAs($this->users['student']);
        $this->get('/student/dashboard');
        $this->post('/settings/theme', ['theme' => 'dark']);
        $this->assertDatabaseCount('audit_logs', 0);

        $task = strtr('/students/{student}/tasks/{task}', $this->ids);
        $this->delete($task)->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->users['student']->id,
            'action' => 'delete:' . ltrim($task, '/'),
            'auditable_type' => \App\Models\Task::class,
            'auditable_id' => $this->ids['{task}'],
        ]);

        $this->actingAs($this->users['other student'])->post(strtr('/students/{student}/meetings', $this->ids))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $this->users['other student']->id, 'new_values' => json_encode(['status' => 403])]);
    }
}
