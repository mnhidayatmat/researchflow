<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AiResult extends Model
{
    public const REPORT_SUMMARY = 'report_summary';
    public const REPORT_FEEDBACK = 'report_feedback';
    public const DEADLINE_RISKS = 'deadline_risks';

    public const FEATURES = [self::REPORT_SUMMARY, self::REPORT_FEEDBACK, self::DEADLINE_RISKS];

    private const TIMEOUT_MINUTES = 4;

    protected $fillable = ['user_id', 'feature', 'status', 'output'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function subject(): MorphTo { return $this->morphTo(); }

    public static function latestFor(User $user, string $feature, Model $subject): ?self
    {
        return static::where('user_id', $user->id)
            ->where('feature', $feature)
            ->whereMorphedTo('subject', $subject)
            ->latest('id')
            ->first();
    }

    public function currentStatus(): string
    {
        $timedOut = $this->status === 'pending' && $this->created_at->lt(now()->subMinutes(self::TIMEOUT_MINUTES));

        return $timedOut ? 'failed' : $this->status;
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->currentStatus(),
            'output' => $this->output,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
