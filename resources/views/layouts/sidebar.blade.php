@php
    $role = auth()->user()->role;
    $effectiveRole = session()->get('admin_role_switch', $role);
    $isRoleSwitched = $role === 'admin' && $effectiveRole !== $role;
    $selectedStudentId = session()->get('admin_view_as_student_id');

    // Use effective role for navigation when switched
    $displayRole = $isRoleSwitched ? $effectiveRole : $role;
    $isSupervisor = in_array($displayRole, ['supervisor', 'cosupervisor'], true);

    $navGroups = [
        'admin' => [
            'main' => [
                ['route' => 'admin.dashboard', 'icon' => 'home', 'label' => 'Dashboard'],
                ['route' => 'admin.students.index', 'icon' => 'users', 'label' => 'Students'],
                ['route' => 'admin.programmes.index', 'icon' => 'folder', 'label' => 'Programmes'],
                ['route' => 'admin.journey-templates.index', 'icon' => 'map', 'label' => 'Milestones'],
                ['route' => 'ai.chat', 'icon' => 'message-circle', 'label' => 'AI Assistant'],
                ['route' => 'timeline.index', 'icon' => 'gantt-chart', 'label' => 'Timeline'],
            ],
            'settings' => [
                ['route' => 'admin.settings.storage', 'icon' => 'hard-drive', 'label' => 'Storage'],
                ['route' => 'admin.settings.ai', 'icon' => 'cpu', 'label' => 'AI Providers'],
                ['route' => 'admin.settings.users', 'icon' => 'shield', 'label' => 'Users'],
            ],
        ],
        'student' => [
            'main' => [
                ['route' => 'student.dashboard', 'icon' => 'home', 'label' => 'Dashboard'],
                ['route' => 'ai.chat', 'icon' => 'message-circle', 'label' => 'AI Assistant'],
            ],
        ],
    ];

    $studentId = $displayRole === 'student'
        ? ($selectedStudentId ?? auth()->user()->student?->id)
        : null;

    if ($displayRole === 'student' && $isRoleSwitched && !$selectedStudentId) {
        $navGroups['student']['main'][0]['route'] = 'admin.role-switch-select-student';
        $navGroups['student']['main'][0]['query'] = ['role' => 'student'];
    }

    $sidebarStudents = collect();

    if ($isSupervisor) {
        $supervised = $isRoleSwitched && $selectedStudentId
            ? \App\Models\Student::query()->whereKey($selectedStudentId)
            : auth()->user()->allStudents();
        $supervisedIds = $supervised->clone()->pluck('id');
        $sidebarStudents = $supervised->clone()->with('user')->where('status', 'active')->get()->sortBy('user.name')->take(8);

        $navGroups[$displayRole] = [
            'main' => [
                ['route' => 'supervisor.dashboard', 'icon' => 'home', 'label' => 'Dashboard'],
                ['route' => 'supervisor.tasks.index', 'icon' => 'check-square', 'label' => 'Tasks', 'match' => ['supervisor.tasks.*', 'tasks.*'],
                    'count' => \App\Models\Task::whereIn('student_id', $supervisedIds)->where('status', 'waiting_review')->count()],
                ['route' => 'supervisor.reports.index', 'icon' => 'file-text', 'label' => 'Reports', 'match' => ['supervisor.reports.*', 'reports.*'],
                    'count' => \App\Models\ProgressReport::whereIn('student_id', $supervisedIds)->where('status', 'submitted')->count()],
                ['route' => 'supervisor.meetings.index', 'icon' => 'calendar', 'label' => 'Meetings', 'match' => ['supervisor.meetings.*', 'meetings.*']],
                ['route' => 'supervisor.students.index', 'icon' => 'users', 'label' => 'Students', 'match' => ['supervisor.students.index']],
            ],
            'research' => [
                ['route' => 'supervisor.publications.index', 'icon' => 'journal', 'label' => 'Publications', 'match' => ['supervisor.publications.*']],
                ['route' => 'supervisor.grants.index', 'icon' => 'grant', 'label' => 'Grants', 'match' => ['supervisor.grants.*']],
                ['route' => 'supervisor.collaborators.index', 'icon' => 'user-plus', 'label' => 'Collaborators', 'match' => ['supervisor.collaborators.*']],
            ],
            'tools' => [
                ['route' => 'ai.chat', 'icon' => 'message-circle', 'label' => 'AI Assistant'],
                ['route' => 'supervisor.storage.edit', 'icon' => 'hard-drive', 'label' => 'Storage'],
            ],
        ];
    }

    if ($studentId && $displayRole === 'student') {
        $navGroups[$displayRole]['research'] = [
            ['route' => ['tasks.index', $studentId], 'icon' => 'check-square', 'label' => 'Tasks'],
            ['route' => ['milestones.index', $studentId], 'icon' => 'map', 'label' => 'Milestones'],
            ['route' => ['reports.index', $studentId], 'icon' => 'file-text', 'label' => 'Reports'],
            ['route' => ['meetings.index', $studentId], 'icon' => 'calendar', 'label' => 'Meetings'],
            ['route' => ['publications.index', $studentId], 'icon' => 'journal', 'label' => 'Publications'],
            ['route' => ['literature.index', $studentId], 'icon' => 'table', 'label' => 'Lit. Matrix'],
            ['route' => ['files.index', $studentId], 'icon' => 'archive', 'label' => 'Vault'],
        ];
    }

    $icons = [
        'home' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
        'users' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'folder' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
        'map' => 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7',
        'hard-drive' => 'M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125',
        'cpu' => 'M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z',
        'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'check-square' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'columns' => 'M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2',
        'file-text' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'bar-chart' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'archive' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
        'message-circle' => 'M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z',
        'gantt-chart' => 'M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2',
        'grant' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'journal' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25',
        'user-plus' => 'M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z',
        'table' => 'M3 10h18M3 14h18M10 3v18M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6z',
    ];
@endphp

<div class="flex h-full flex-col">
    {{-- Header --}}
    <div class="flex h-14 shrink-0 items-center justify-between pl-4 pr-3">
        <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent">
                <svg class="h-3.5 w-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons['journal'] }}"/></svg>
            </span>
            <span class="truncate text-[15px] font-semibold tracking-[-0.01em] text-primary dark:text-dark-primary">ResearchFlow</span>
        </a>
        <x-sidebar-toggle label="Hide sidebar" />
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto scrollbar-thin px-2 pb-4 pt-1" aria-label="Main">
        @foreach(($navGroups[$displayRole] ?? []) as $group => $items)
            @if(!empty($items))
                @if($group !== 'main')
                    <p class="side-heading">{{ ucfirst($group) }}</p>
                @endif

                <div class="space-y-px">
                    @foreach($items as $item)
                        @php
                            $routeName = is_array($item['route']) ? $item['route'][0] : $item['route'];
                            $itemRoute = is_array($item['route'])
                                ? route($item['route'][0], $item['route'][1] ?? [])
                                : route($item['route'], $item['query'] ?? []);
                            $isActive = request()->routeIs($item['match'] ?? ($routeName === 'literature.index' ? 'literature.*' : $routeName . '*'));
                            $needsPro = $routeName === 'ai.chat' && ! auth()->user()->isPro();
                        @endphp
                        <a href="{{ $needsPro ? route('ai.upgrade') : $itemRoute }}" class="side-item {{ $isActive ? 'is-active' : '' }}" @if($isActive) aria-current="page" @endif>
                            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $icons[$item['icon']] ?? '' }}"/></svg>
                            <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                            @if($needsPro)
                                <span class="rounded-full bg-accent/15 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-accent">Pro</span>
                            @elseif($item['count'] ?? 0)
                                <span class="text-xs tabular-nums text-secondary dark:text-dark-secondary" title="{{ $item['count'] }} to review">{{ $item['count'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        @endforeach

        @if($sidebarStudents->isNotEmpty())
            <p class="side-heading">My students</p>
            <div class="space-y-px">
                @foreach($sidebarStudents as $sidebarStudent)
                    @php $isActive = request()->routeIs('supervisor.students.show') && request()->route('student')?->is($sidebarStudent); @endphp
                    <a href="{{ route('supervisor.students.show', $sidebarStudent) }}" class="side-item {{ $isActive ? 'is-active' : '' }}" @if($isActive) aria-current="page" @endif>
                        <span class="truncate">{{ $sidebarStudent->user->name }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </nav>

    {{-- Account --}}
    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative shrink-0 border-t border-black/[0.06] p-2 dark:border-white/[0.08]">
        <div x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="absolute inset-x-2 bottom-full mb-1 rounded-xl border border-black/[0.08] bg-card p-1 shadow-lg shadow-black/10 dark:border-white/10 dark:bg-dark-border">
            <p class="truncate px-2.5 pb-1.5 pt-2 text-xs text-secondary dark:text-dark-secondary">{{ auth()->user()->email }}</p>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.settings.users') }}" class="side-item">Your profile</a>
            @endif
            <a href="{{ route('settings.notifications') }}" class="side-item">Notification settings</a>
            <button type="button" @click="toggleTheme()" class="side-item w-full">
                <span class="dark:hidden">Dark mode</span><span class="hidden dark:inline">Light mode</span>
            </button>
            <div class="mx-2.5 my-1 h-px bg-black/[0.06] dark:bg-white/10"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="side-item w-full">Sign out</button>
            </form>
        </div>

        <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true" class="side-item !h-11 w-full">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white dark:bg-dark-primary dark:text-dark-bg">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1 text-left">
                <span class="block truncate text-[13px] font-medium leading-4 text-primary dark:text-dark-primary">{{ auth()->user()->name }}</span>
                <span class="block truncate text-xs font-normal leading-4 text-secondary dark:text-dark-secondary">{{ $displayRole === 'cosupervisor' ? 'Co-supervisor' : ucfirst($displayRole) }}</span>
            </span>
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
        </button>
    </div>
</div>
