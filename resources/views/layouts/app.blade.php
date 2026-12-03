<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#193c32">
    <meta name="description" content="Rhema Bible College Online — grow in the Word and prepare for a life of ministry.">
    <title>@yield('title', 'Rhema Bible College Online')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="site-header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="Rhema Bible College Online home">
                <img src="{{ asset('images/rhema-mark.png') }}" alt="" class="brand-mark">
                <span class="brand-name">Rhema <span>Bible College</span><small>ONLINE LEARNING</small></span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('courses.index') }}">Explore courses</a>
                @auth
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}">Administration</a>
                    @elseif(auth()->user()->role === 'staff')
                        <a href="{{ route('staff.dashboard') }}">Staff workspace</a>
                    @else
                        <a href="{{ route('student.dashboard') }}">My learning</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-login" type="submit">Sign out</button></form>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a class="button button-small" href="{{ route('register') }}">Create account <span aria-hidden="true">→</span></a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="main-content">@yield('content')</main>
    <footer class="site-footer">
        <div class="footer-inner">
            <a class="brand brand-footer" href="{{ route('home') }}"><img src="{{ asset('images/rhema-mark.png') }}" alt="" class="brand-mark"><span class="brand-name">Rhema <span>Bible College</span></span></a>
            <p>A directorate extension of Christos Rhema Church under Agapao International Ministries.</p>
            <span>© {{ now()->year }} Rhema Bible College</span>
        </div>
    </footer>
</body>
</html>
