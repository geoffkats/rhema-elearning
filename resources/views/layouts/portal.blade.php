<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17372e">
    <title>@yield('title', 'Workspace — Rhema Bible College')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
    <a class="skip-link" href="#workspace-main">Skip to workspace</a>
    <div class="workspace-shell" data-workspace-shell>
        <button class="workspace-scrim" type="button" data-sidebar-close aria-label="Close navigation"></button>
        <aside class="workspace-sidebar" id="workspace-sidebar" aria-label="Workspace navigation">
            <a class="workspace-brand" href="{{ route('home') }}">
                <span class="workspace-brand-mark"><img src="{{ asset('images/rhema-mark.png') }}" alt=""></span>
                <span><strong>Rhema</strong><small>Bible College</small><em>ONLINE LEARNING</em></span>
            </a>

            <div class="workspace-property"><span class="property-indicator"></span><span>College workspace</span><span class="property-chevron" aria-hidden="true">⌄</span></div>

            <nav class="workspace-nav">
                @if(auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                    <p class="workspace-nav-label">Overview</p>
                    <a class="workspace-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <p class="workspace-nav-label">College management</p>
                    <a class="workspace-nav-link {{ request()->routeIs('admin.staff.*') ? 'is-active' : '' }}" href="{{ route('admin.staff.index') }}" @if(request()->routeIs('admin.staff.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.25"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.2a3.2 3.2 0 0 1 0 6.2M17 14a5 5 0 0 1 3.5 4.8"/></svg>
                        <span>Staff accounts</span>
                    </a>
                    <a class="workspace-nav-link" href="{{ route('admin.dashboard') }}#recent-enrollments"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.25"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.2a3.2 3.2 0 0 1 0 6.2M17 14a5 5 0 0 1 3.5 4.8"/></svg><span>Students & enrollments</span></a>
                    <p class="workspace-nav-label">Learning</p>
                    <a class="workspace-nav-link {{ request()->routeIs('courses.*') ? 'is-active' : '' }}" href="{{ route('courses.index') }}" @if(request()->routeIs('courses.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/><path d="M4 6h13M8 8.5h8M8 12h8"/></svg>
                        <span>Course catalogue</span>
                    </a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.dashboard', 'staff.courses.*') ? 'is-active' : '' }}" href="{{ route('staff.dashboard') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg><span>Course builder</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.assessments.*', 'staff.grading.*') ? 'is-active' : '' }}" href="{{ route('staff.assessments.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Quizzes & exams</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.results.*') ? 'is-active' : '' }}" href="{{ route('staff.results.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5V5M4 19.5h16"/><path d="m7 15 4-4 3 2 5-6M16 7h3v3"/></svg><span>Grades & results</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.assignments.*') ? 'is-active' : '' }}" href="{{ route('staff.assignments.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Assignment review</span></a>
                @elseif(auth()->user()->role === \App\Models\User::ROLE_STAFF)
                    <p class="workspace-nav-label">Workspace</p>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.dashboard') ? 'is-active' : '' }}" href="{{ route('staff.dashboard') }}" @if(request()->routeIs('staff.dashboard')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <p class="workspace-nav-label">Teaching</p>
                    <a class="workspace-nav-link {{ request()->routeIs('courses.*') ? 'is-active' : '' }}" href="{{ route('courses.index') }}" @if(request()->routeIs('courses.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/><path d="M4 6h13M8 8.5h8M8 12h8"/></svg>
                        <span>Course catalogue</span>
                    </a>
                    <p class="workspace-nav-label">Course management</p>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.courses.*') ? 'is-active' : '' }}" href="{{ route('staff.dashboard') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg><span>Course builder</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.questions.*') ? 'is-active' : '' }}" href="{{ route('staff.questions.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.7 9a2.4 2.4 0 1 1 4.2 1.6c-1.1 1-1.9 1.4-1.9 2.9M12 17h.01"/></svg><span>Question bank</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.assessments.*', 'staff.grading.*') ? 'is-active' : '' }}" href="{{ route('staff.assessments.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Quizzes and exams</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.grading.*') ? 'is-active' : '' }}" href="{{ route('staff.grading.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5h14A1.5 1.5 0 0 1 20.5 6v12A1.5 1.5 0 0 1 19 19.5H5A1.5 1.5 0 0 1 3.5 18V6A1.5 1.5 0 0 1 5 4.5Z"/><path d="m7 9 1.5 1.5L11 8M13.5 9H17M7 15h10"/></svg><span>Grading queue</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.assignments.*') ? 'is-active' : '' }}" href="{{ route('staff.assignments.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Assignment review</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('staff.results.*') ? 'is-active' : '' }}" href="{{ route('staff.results.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5V5M4 19.5h16"/><path d="m7 15 4-4 3 2 5-6M16 7h3v3"/></svg><span>Learner results</span></a>
                @else
                    <p class="workspace-nav-label">My learning</p>
                    <a class="workspace-nav-link {{ request()->routeIs('student.dashboard') ? 'is-active' : '' }}" href="{{ route('student.dashboard') }}" @if(request()->routeIs('student.dashboard')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <a class="workspace-nav-link {{ request()->routeIs('student.courses.*', 'student.lessons.*') ? 'is-active' : '' }}" href="{{ route('student.dashboard') }}#my-courses" @if(request()->routeIs('student.courses.*', 'student.lessons.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/><path d="M4 6h13M8 8.5h8M8 12h8"/></svg>
                        <span>My courses</span>
                    </a>
                    <p class="workspace-nav-label">Study</p>
                    <a class="workspace-nav-link {{ request()->routeIs('student.assignments.*') ? 'is-active' : '' }}" href="{{ route('student.dashboard') }}#student-tasks"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Assignments</span></a>
                    <a class="workspace-nav-link {{ request()->routeIs('student.assessments.*') ? 'is-active' : '' }}" href="{{ route('student.assessments.history') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Quizzes and exams</span></a>
                    <a class="workspace-nav-link" href="{{ route('student.dashboard') }}#student-certificates"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h10v13H7zM9 7h6M9 11h6M12 16.5 14.2 21l-2.2-1.2L9.8 21 12 16.5"/></svg><span>Certificates</span></a>
                    <p class="workspace-nav-label">Discover</p>
                    <a class="workspace-nav-link {{ request()->routeIs('courses.*') ? 'is-active' : '' }}" href="{{ route('courses.index') }}" @if(request()->routeIs('courses.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5M10.8 7.5v6.6M7.5 10.8h6.6"/></svg>
                        <span>Explore courses</span>
                    </a>
                @endif
            </nav>

            <div class="workspace-sidebar-bottom">
                <a class="workspace-help-link" href="{{ route('home') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M9.7 9a2.4 2.4 0 1 1 4.2 1.6c-1.1 1-1.9 1.4-1.9 2.9M12 17h.01"/></svg><span>College website</span><span aria-hidden="true">↗</span></a>
                <div class="workspace-user">
                    <span class="workspace-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="workspace-user-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Sign out" title="Sign out"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H10M14 8l4 4-4 4M18 12H9"/></svg></button></form>
                </div>
            </div>
        </aside>

        <div class="workspace-main">
            <header class="workspace-topbar">
                <div class="workspace-topbar-start">
                    <button class="workspace-menu-toggle" type="button" data-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false" aria-label="Open navigation">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <div class="workspace-breadcrumb"><span>Rhema Bible College</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg><strong>@yield('workspace-title', 'Workspace')</strong></div>
                </div>
                <div class="workspace-topbar-end">
                    <span class="workspace-secure"><span></span> Secure workspace</span>
                    <a class="workspace-public-link" href="{{ route('home') }}">View public site <span aria-hidden="true">↗</span></a>
                </div>
            </header>
            <main class="workspace-content" id="workspace-main">@yield('content')</main>
            <footer class="workspace-footer"><span>© {{ now()->year }} Rhema Bible College</span><span>Online learning workspace</span></footer>
        </div>
    </div>
</body>
</html>
