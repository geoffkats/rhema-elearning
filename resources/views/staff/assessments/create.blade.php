@extends('layouts.portal')
@section('title', 'Create assessment — Rhema Bible College')
@section('workspace-title', 'Create assessment')
@section('content')
<section class="portal-page portal-page-narrow"><a class="back-link back-link-dark" href="{{ route('staff.assessments.index') }}">← Assessments</a><header class="portal-heading"><div><p class="eyebrow">Assessment builder</p><h1>Create a quiz or exam</h1><p>Choose questions from the bank, set the time and publish when ready.</p></div></header>
    <section class="portal-panel"><form class="portal-form builder-form" method="POST" action="{{ route('staff.assessments.store') }}">@csrf @include('staff.assessments.form')</form></section>
</section>
@endsection
