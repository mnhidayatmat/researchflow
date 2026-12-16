<?php

namespace App\Observers;

use App\Models\Student;
use App\Services\JourneyService;

class StudentObserver
{
    public function __construct(private JourneyService $journeys)
    {
    }

    public function created(Student $student): void
    {
        $this->journeys->applyDefault($student);
    }
}
