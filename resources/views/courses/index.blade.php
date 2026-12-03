@extends('layouts.app')
@section('title', 'Explore learning — Rhema Bible College')
@section('content')
<section class="page-intro"><p class="eyebrow">Online campus</p><h1>Explore learning<br><em>at Rhema.</em></h1><p>Discover courses and resources prepared by the college to support your growth in the Word and in ministry.</p></section>
<section class="catalog-section">
    @if($courses->isEmpty())
        <div class="empty-state"><span>✦</span><h2>Course information is being prepared.</h2><p>Please check back soon, or contact the college office for upcoming online study opportunities.</p><a class="text-link text-link-green" href="{{ route('home') }}">Return to the welcome page <span aria-hidden="true">→</span></a></div>
    @else
        <div class="course-grid">@foreach($courses as $course)<article class="course-card"><div class="course-art"><span class="course-art-letter">{{ strtoupper(substr($course->title, 0, 1)) }}</span><span class="course-pill">{{ $course->level }}</span></div><div class="course-card-body"><p class="course-meta">{{ $course->duration_label ?: 'Online study' }} <span>·</span> {{ $course->modules_count ?? $course->modules->count() }} learning units</p><h2>{{ $course->title }}</h2><p>{{ $course->summary }}</p><a class="text-link text-link-green" href="{{ route('courses.show', $course) }}">View course <span aria-hidden="true">→</span></a></div></article>@endforeach</div>
    @endif
</section>
@endsection
