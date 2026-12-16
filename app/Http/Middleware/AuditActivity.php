<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditActivity
{
    private const IGNORED_PATHS = ['settings/theme', 'api/notifications/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $response = $next($request);

        $user = $request->user() ?? $user;

        if ($user && !$request->isMethodSafe() && !$request->is(...self::IGNORED_PATHS)) {
            $this->record($request, $response, $user->id);
        }

        return $response;
    }

    private function record(Request $request, Response $response, int $userId): void
    {
        $subject = collect($request->route()?->parameters())->last(fn ($parameter) => $parameter instanceof Model);

        try {
            AuditLog::create([
                'user_id' => $userId,
                'action' => Str::limit(strtolower($request->method()) . ':' . $request->path(), 250, ''),
                'auditable_type' => $subject ? $subject->getMorphClass() : null,
                'auditable_id' => $subject?->getKey(),
                'new_values' => ['status' => $response->getStatusCode()],
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
