@use('Illuminate\Support\Facades\URL')
@if($pendingApprovals->isNotEmpty())
    <x-section title="Awaiting your approval" :count="$pendingApprovals->count()">
        <div class="panel rows rows-avatar">
            @foreach($pendingApprovals as $pending)
                @php
                    $approvalRole = $pending->supervisor_id === auth()->id() ? 'supervisor' : 'cosupervisor';
                    $signed = fn (string $action) => URL::temporarySignedRoute("supervisor.student.{$action}", now()->addDays(7), ['student' => $pending->id, 'role' => $approvalRole]);
                @endphp
                <div class="row flex-wrap">
                    <x-avatar :name="$pending->user->name" size="md" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[15px] font-medium leading-5 text-primary dark:text-dark-primary">{{ $pending->user->name }}</p>
                        <p class="mt-0.5 truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">{{ $pending->programme_name ?? 'No programme' }} · as {{ $approvalRole === 'supervisor' ? 'supervisor' : 'co-supervisor' }}</p>
                    </div>
                    <div class="flex w-full items-center gap-2 sm:w-auto">
                        <a href="{{ $signed('deny') }}" class="btn btn-secondary flex-1">Decline</a>
                        <a href="{{ $signed('approve') }}" class="btn btn-primary flex-1">Approve</a>
                    </div>
                </div>
            @endforeach
        </div>
    </x-section>
@endif
