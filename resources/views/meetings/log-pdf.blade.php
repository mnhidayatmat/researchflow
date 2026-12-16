<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Supervision log</title>
    <style>
        @page { margin: 42px 46px 56px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.5; color: #1C1917; }
        h1 { font-size: 17px; margin: 0 0 12px; }
        h2 { font-size: 12px; margin: 0 0 6px; }
        h3 { font-size: 10px; margin: 10px 0 3px; color: #57534E; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; vertical-align: top; padding: 4px 6px; border: 1px solid #D6D3D1; }
        th { background: #F5F5F4; font-weight: bold; }
        .details th { width: 24%; }
        .meeting { margin-top: 22px; }
        .notes { white-space: pre-wrap; }
        .muted { color: #78716C; }
    </style>
</head>
<body>
    <h1>Supervision log</h1>
    <table class="details">
        <tr><th>Student</th><td>{{ $student->user->name }}</td></tr>
        <tr><th>Matric number</th><td>{{ $student->user->matric_number ?? '-' }}</td></tr>
        <tr><th>Programme</th><td>{{ $student->programme?->name ?? $student->programme_name ?? '-' }}</td></tr>
        <tr><th>Research title</th><td>{{ $student->research_title ?? '-' }}</td></tr>
        <tr><th>Supervisor</th><td>{{ $student->supervisor?->name ?? '-' }}</td></tr>
        @if($student->cosupervisor)
            <tr><th>Co-supervisor</th><td>{{ $student->cosupervisor->name }}</td></tr>
        @endif
        <tr><th>Confirmed meetings</th><td>{{ $meetings->count() }}</td></tr>
    </table>

    @foreach($meetings as $meeting)
        <div class="meeting">
            <h2>{{ $loop->iteration }}. {{ $meeting->title }}</h2>
            <table class="details">
                <tr><th>Date and time</th><td>{{ $meeting->scheduled_at->format('j F Y, g:i A') }}@if($meeting->duration_minutes) ({{ $meeting->duration_minutes }} minutes)@endif</td></tr>
                <tr><th>Mode</th><td>{{ Str::headline($meeting->mode) }}@if($meeting->location), {{ $meeting->location }}@endif</td></tr>
                <tr><th>Invited</th><td>{{ $meeting->attendees->pluck('name')->implode(', ') ?: '-' }}</td></tr>
            </table>

            @if($meeting->agenda)
                <h3>Agenda</h3>
                <div class="notes">{{ $meeting->agenda }}</div>
            @endif

            <h3>Notes</h3>
            <div class="notes">{{ $meeting->notes }}</div>

            @if($meeting->actionItems->isNotEmpty())
                <h3>Action items</h3>
                <table>
                    <tr><th>Action</th><th style="width: 18%">Due</th><th style="width: 14%">Status</th></tr>
                    @foreach($meeting->actionItems as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ $item->due_date?->format('j M Y') ?? '-' }}</td>
                            <td>{{ $item->is_completed ? 'Done' : 'Open' }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <h3>Confirmation</h3>
            <table>
                <tr><th style="width: 50%">Student</th><th>Supervisor</th></tr>
                <tr>
                    <td>{{ $student->user->name }}<br><span class="muted">Confirmed {{ $meeting->student_confirmed_at->timezone($timezone)->format('j M Y, g:i A') }}</span></td>
                    <td>{{ $meeting->supervisorConfirmer?->name ?? '-' }}<br><span class="muted">Confirmed {{ $meeting->supervisor_confirmed_at->timezone($timezone)->format('j M Y, g:i A') }}</span></td>
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>
