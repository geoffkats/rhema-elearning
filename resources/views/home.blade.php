@extends('layouts.app')

@section('title', 'Study the Word. Serve with purpose. — Rhema Bible College')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <p class="eyebrow"><span></span> Rhema Bible College Online</p>
            <h1>Growing into maturity <em>in Christ.</em></h1>
            <p class="hero-description">Study the Word with purpose. Prepare to serve with confidence. Learn at a pace that works for your life, wherever you are.</p>
            <div class="hero-actions">
                <a class="button" href="{{ route('courses.index') }}">Explore online learning <span aria-hidden="true">→</span></a>
                <a class="text-link" href="{{ route('register') }}">New to Rhema? Create an account</a>
            </div>
            <div class="hero-note"><span class="note-icon">✦</span><span><strong>A ministry focused education</strong><small>Rooted in Scripture. Designed for real life.</small></span></div>
        </div>
        <div class="hero-visual">
            <img src="{{ asset('images/rhema-graduates.jpg') }}" alt="Rhema Bible College graduates celebrating their achievement">
            <div class="visual-caption"><span class="caption-mark">R</span><span><strong>Equipping ministers of the Gospel</strong><small>Christos Rhema Church · Agapao International Ministries</small></span></div>
            <div class="visual-seal">GROW<br><span>IN GRACE</span></div>
        </div>
        <div class="hero-bottomline"><span>LEARN FROM WHERE YOU ARE</span><span>01 — THE ONLINE CAMPUS</span></div>
    </section>

    <section class="intro-section">
        <div class="intro-heading"><p class="eyebrow">A place to grow</p><h2>Faithful teaching.<br><em>Flexible learning.</em></h2></div>
        <div class="intro-copy"><p>Rhema Bible College is a unique spiritual academic institution that trains and equips ministers of the Gospel of Christ to come to the unity of the faith.</p><p>Our online campus brings learning resources into one welcoming place, so you can study thoughtfully, revisit lessons and continue your calling alongside work and family life.</p><a class="text-link text-link-green" href="{{ route('courses.index') }}">See the learning experience <span aria-hidden="true">→</span></a></div>
        <div class="feature-row">
            <article><span class="feature-number">01</span><span class="feature-icon">◷</span><h3>Learn at your pace</h3><p>Make space for study around the commitments of everyday life.</p></article>
            <article><span class="feature-number">02</span><span class="feature-icon">▤</span><h3>Lessons in one place</h3><p>Return to your course materials and pick up where you left off.</p></article>
            <article><span class="feature-number">03</span><span class="feature-icon">✧</span><h3>Grow with purpose</h3><p>Build a grounded understanding of Scripture for a life of service.</p></article>
        </div>
    </section>

    <section class="closing-cta"><div><p class="eyebrow eyebrow-light">Your next step</p><h2>Make room for the Word<br>in your week.</h2><p>Begin with a student account and explore learning opportunities at Rhema.</p></div><a class="button button-light" href="{{ route('register') }}">Join the online campus <span aria-hidden="true">→</span></a></section>
@endsection
