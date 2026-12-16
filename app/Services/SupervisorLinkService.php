<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\URL;

class SupervisorLinkService
{
    public function __construct(private BrevoTransactionalEmailService $brevo)
    {
    }

    public function findByEmail(?string $email): ?User
    {
        if (!$email) {
            return null;
        }

        return User::whereIn('role', ['supervisor', 'cosupervisor'])
            ->where('status', '!=', 'pending')
            ->where('email', $email)
            ->first();
    }

    public function sendApprovalRequest(Student $student, User $supervisor, string $role): void
    {
        $parameters = ['student' => $student->id, 'role' => $role];

        try {
            $this->brevo->sendSupervisorApprovalRequest(
                supervisorEmail: $supervisor->email,
                supervisorName:  $supervisor->name,
                studentName:     $student->user->name,
                programmeName:   $student->programme_name,
                roleLabel:       $role === 'supervisor' ? 'Supervisor' : 'Co-Supervisor',
                approveUrl:      URL::temporarySignedRoute('supervisor.student.approve', now()->addDays(7), $parameters),
                denyUrl:         URL::temporarySignedRoute('supervisor.student.deny', now()->addDays(7), $parameters),
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function linkPendingStudents(User $supervisor): void
    {
        foreach (['supervisor', 'cosupervisor'] as $role) {
            $students = Student::whereNull("{$role}_id")
                ->where("{$role}_email", $supervisor->email)
                ->get();

            foreach ($students as $student) {
                $student->update(["{$role}_id" => $supervisor->id]);
                $this->sendApprovalRequest($student, $supervisor, $role);
            }
        }
    }
}
