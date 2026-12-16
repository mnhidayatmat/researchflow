<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class LimitAiUsage
{
    public const DEFAULT_LIMIT = 50;

    public function handle(Request $request, Closure $next): Response
    {
        $limit = self::dailyLimit();
        $midnight = now('Asia/Kuala_Lumpur')->endOfDay();
        $key = "ai-usage:{$request->user()->id}:{$midnight->toDateString()}";

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response()->json([
                'error' => "You have used all {$limit} AI requests for today. The count starts again at midnight.",
            ], 429);
        }

        RateLimiter::hit($key, (int) now()->diffInSeconds($midnight, true) + 1);

        return $next($request);
    }

    public static function dailyLimit(): int
    {
        return (int) SystemSetting::get('ai_daily_limit', self::DEFAULT_LIMIT);
    }
}
