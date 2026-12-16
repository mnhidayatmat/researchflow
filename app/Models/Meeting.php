<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Meeting extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id', 'created_by', 'title', 'agenda', 'notes', 'type',
        'mode', 'location', 'meeting_link', 'scheduled_at', 'duration_minutes', 'status',
        'student_confirmed_at', 'supervisor_confirmed_at', 'supervisor_confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'student_confirmed_at' => 'datetime',
            'supervisor_confirmed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'meeting_attendees')->withPivot('attended')->withTimestamps();
    }

    public function supervisorConfirmer(): BelongsTo { return $this->belongsTo(User::class, 'supervisor_confirmed_by'); }

    public function scopeConfirmed($query)
    {
        return $query->whereNotNull('student_confirmed_at')->whereNotNull('supervisor_confirmed_at');
    }

    public function isConfirmed(): bool
    {
        return $this->student_confirmed_at !== null && $this->supervisor_confirmed_at !== null;
    }

    public function isReadyToConfirm(): bool
    {
        return $this->status === 'completed' && filled($this->notes) && !$this->isConfirmed();
    }

    public function notesVersion(): string
    {
        return md5($this->notes . '|' . $this->actionItems->pluck('description')->implode('|'));
    }

    public function awaitsConfirmationFrom(User $user): bool
    {
        return $this->isReadyToConfirm() && match (true) {
            $user->id === $this->student->user_id => $this->student_confirmed_at === null,
            in_array($user->id, [$this->student->supervisor_id, $this->student->cosupervisor_id], true) => $this->supervisor_confirmed_at === null,
            default => false,
        };
    }

    public function actionItems(): HasMany { return $this->hasMany(MeetingActionItem::class); }
}
