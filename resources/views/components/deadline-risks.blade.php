@props(['student', 'risks', 'heading' => true])

@if($risks->isNotEmpty())
    <section x-data="{ all: false }" class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5">
        @if($heading)
            <div class="flex items-baseline justify-between gap-3 mb-3">
                <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Deadline risks</h2>
                <span class="text-xs tabular-nums text-secondary dark:text-dark-secondary">{{ $risks->count() }}</span>
            </div>
        @endif
        <ul class="space-y-1 mb-4">
            @foreach($risks as $risk)
                <li @if($loop->index >= 5) x-show="all" x-cloak @endif>
                    <a href="{{ $risk['url'] }}" class="flex items-start gap-2.5 py-1.5 group">
                        <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $risk['late'] ? 'bg-danger' : 'bg-warning' }}"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm text-primary dark:text-dark-primary group-hover:text-accent truncate">{{ $risk['title'] }}</span>
                            <span class="block text-xs text-secondary dark:text-dark-secondary">{{ $risk['type'] }} · due {{ $risk['due']->format('j M') }} · {{ $risk['reason'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if($risks->count() > 5)
            <button type="button" x-show="!all" @click="all = true" class="press -mt-2 mb-3 py-1 text-[13px] font-medium text-accent hover:text-amber-700">Show {{ $risks->count() - 5 }} more</button>
        @endif
        @if(auth()->user()->canUseAi())
            <x-ai-panel :url="route('ai.students.deadline-risks', $student)" :result="\App\Models\AiResult::latestFor(auth()->user(), 'deadline_risks', $student)" action="Get advice with AI" class="pt-4 border-t border-border-light dark:border-dark-border" />
        @endif
    </section>
@endif
