@extends('layouts.portal')
@section('title', 'Edit assessment — Rhema Bible College')
@section('workspace-title', 'Edit assessment')
@section('content')
<section class="portal-page portal-page-narrow"><a class="back-link back-link-dark" href="{{ route('staff.assessments.index') }}">← Assessments</a><header class="portal-heading"><div><p class="eyebrow">Assessment builder · {{ $assessment->is_published ? 'Published' : 'Draft' }}</p><h1>{{ $assessment->title }}</h1><p>Make changes carefully. Started attempts keep their original question snapshot.</p></div></header>
    @if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
    <section class="portal-panel"><form class="portal-form builder-form" method="POST" action="{{ route('staff.assessments.update', $assessment) }}">@csrf @method('PUT') @include('staff.assessments.form')</form></section>
</section>
@endsection
