<x-layouts.app title="Tasks">
    <x-slot:header>Tasks</x-slot:header>

    <div class="space-y-6">
        <x-page-header title="Tasks" subtitle="Work across all your students.">
            @include('supervisor.work._new-button', ['route' => 'tasks.create', 'label' => 'New task'])
        </x-page-header>

        @include('supervisor.work._toolbar', ['route' => 'supervisor.tasks.index', 'placeholder' => 'Search tasks'])

        @if($tasks->isEmpty())
            <x-empty-panel title="No tasks here" text="Tasks that match this view will appear here." />
        @else
            <div class="panel rows rows-avatar">
                @foreach($tasks as $task)
                    @php $late = $task->due_date && $task->due_date->lt(today()) && ! in_array($task->status, ['completed', 'waiting_review'], true); @endphp
                    <a href="{{ route('tasks.show', [$task->student, $task]) }}" class="row">
                        <x-avatar :name="$task->student->user->name" size="md" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] font-medium leading-5 text-primary dark:text-dark-primary">{{ $task->title }}</span>
                            <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">
                                @if($task->due_date)<span class="{{ $late ? 'text-danger dark:text-dark-danger' : '' }}">{{ $late ? 'Overdue since' : 'Due' }} {{ $task->due_date->format('j M') }}</span> · @endif{{ $task->student->user->name }}
                            </span>
                        </span>
                        <x-status-badge :status="$task->status" size="sm" />
                        <x-chevron class="hidden sm:block" />
                    </a>
                @endforeach
            </div>
            {{ $tasks->links() }}
        @endif
    </div>
</x-layouts.app>
