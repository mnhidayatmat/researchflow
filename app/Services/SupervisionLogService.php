<?php

namespace App\Services;

use App\Models\Student;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SupervisionLogService
{
    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    public function download(Student $student, Collection $meetings): Response
    {
        $student->loadMissing('user', 'programme', 'supervisor', 'cosupervisor');
        EloquentCollection::make($meetings)->load('attendees', 'actionItems.assignee', 'supervisorConfirmer');

        $pdf = new Dompdf(new Options(['defaultFont' => 'DejaVu Sans', 'fontCache' => storage_path('framework/cache'), 'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => false]));
        $pdf->loadHtml(view('meetings.log-pdf', ['student' => $student, 'meetings' => $meetings, 'timezone' => self::TIMEZONE])->render());
        $pdf->setPaper('A4');
        $pdf->render();
        $pdf->getCanvas()->page_text(500, 810, 'Page {PAGE_NUM} of {PAGE_COUNT}', null, 8, [0.5, 0.5, 0.5]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="supervision-log-' . (Str::slug($student->user->name) ?: $student->id) . '.pdf"',
        ]);
    }
}
