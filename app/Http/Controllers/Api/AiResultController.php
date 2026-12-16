<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateAiResult;
use App\Models\AiResult;
use App\Models\ProgressReport;
use App\Models\Student;
use App\Services\Ai\AiServiceFactory;
use Illuminate\Http\Request;

class AiResultController extends Controller
{
    public function summarizeReport(Request $request, ProgressReport $report)
    {
        $this->authorize('view', $report);

        return $this->generate($request, AiResult::REPORT_SUMMARY, $report);
    }

    public function draftFeedback(Request $request, ProgressReport $report)
    {
        $this->authorize('review', $report);

        return $this->generate($request, AiResult::REPORT_FEEDBACK, $report);
    }

    public function deadlineRisks(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        return $this->generate($request, AiResult::DEADLINE_RISKS, $student);
    }

    public function show(Request $request, AiResult $result)
    {
        abort_unless($result->user_id === $request->user()->id, 404);

        return response()->json($result->toPayload());
    }

    private function generate(Request $request, string $feature, ProgressReport|Student $subject)
    {
        if (!AiServiceFactory::isConfigured()) {
            return response()->json(['error' => 'No AI provider is set up yet. Ask your administrator.'], 400);
        }

        $result = AiResult::latestFor($request->user(), $feature, $subject);

        if ($result?->currentStatus() !== 'pending') {
            $result = new AiResult(['user_id' => $request->user()->id, 'feature' => $feature, 'status' => 'pending']);
            $result->subject()->associate($subject)->save();

            GenerateAiResult::dispatchAfterResponse($result);
        }

        return response()->json($result->toPayload(), 202);
    }
}
