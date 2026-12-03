@extends('layouts.portal')
@section('title', 'Create course — Rhema Bible College')
@section('workspace-title', 'Create course')
@section('content')
<section class="portal-page portal-page-narrow">
    <a class="back-link back-link-dark" href="{{ route('staff.dashboard') }}">← Staff workspace</a>
    <header class="portal-heading"><div><p class="eyebrow">Course builder</p><h1>Create a course</h1><p>Start with a clear course description. Add modules, lessons, quizzes and exams next.</p></div></header>
    <section class="portal-panel"><form class="portal-form" method="POST" action="{{ route('staff.courses.store') }}">@csrf
        <label class="field">Course title<input name="title" value="{{ old('title') }}" required maxlength="180" placeholder="Foundations of Christian Ministry">@error('title')<small>{{ $message }}</small>@enderror</label>
        <label class="field">Course URL slug<input name="slug" value="{{ old('slug') }}" required maxlength="180" placeholder="foundations-of-ministry">@error('slug')<small>{{ $message }}</small>@enderror</label>
        <label class="field">Short description<textarea name="summary" required maxlength="280" rows="3" placeholder="What will students learn in this course?">{{ old('summary') }}</textarea>@error('summary')<small>{{ $message }}</small>@enderror</label>
        <label class="field">Full course description<textarea name="description" rows="6" placeholder="Introduce the subject, learning outcomes and course approach.">{{ old('description') }}</textarea>@error('description')<small>{{ $message }}</small>@enderror</label>
        <div class="portal-form-grid"><label class="field">Level<input name="level" value="{{ old('level', 'Certificate') }}" required maxlength="60"></label><label class="field">Expected duration<input name="duration_label" value="{{ old('duration_label') }}" maxlength="80" placeholder="12 weeks"></label></div>
        <label class="check-field"><input type="checkbox" name="is_published" value="1" @checked(old('is_published'))> Publish this course after saving</label>
        <div class="portal-form-actions"><a class="text-link-green" href="{{ route('staff.dashboard') }}">Cancel</a><button class="button" type="submit">Create course <span aria-hidden="true">→</span></button></div>
    </form></section>
</section>
@endsection
