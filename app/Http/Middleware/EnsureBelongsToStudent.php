<?php

namespace App\Http\Middleware;

use App\Models\Student;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On /students/{student}/... routes, rejects any bound record owned by a different student.
 */
class EnsureBelongsToStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $parameters = $request->route()?->parameters() ?? [];
        $student = $parameters['student'] ?? null;

        if ($student !== null) {
            $studentId = $student instanceof Student ? $student->getKey() : $student;

            foreach ($parameters as $parameter) {
                if (!$parameter instanceof Model || $parameter instanceof Student) {
                    continue;
                }

                if (array_key_exists('student_id', $parameter->getAttributes())) {
                    abort_unless((int) $parameter->student_id === (int) $studentId, 404);
                }
            }
        }

        return $next($request);
    }
}
