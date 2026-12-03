@extends('layouts.portal')
@section('title', 'Edit question — Rhema Bible College')
@section('workspace-title', 'Edit question')
@section('content')
<section class="question-bank qb-edit-page">
    <a class="back-link back-link-dark" href="{{ route('staff.questions.index') }}">← Question library</a>
    <header class="qb-hero">
        <div>
            <p class="eyebrow">Question bank</p>
            <h1>Edit question</h1>
            <p>Existing attempts keep the original version of this question.</p>
        </div>
    </header>
    @if(session('status'))
        <p class="portal-notice qb-notice">{{ session('status') }}</p>
    @endif
    @if($errors->any())
        <div class="portal-notice portal-notice-muted qb-notice" role="alert"><strong>Some details need attention:</strong> {{ $errors->first() }}</div>
    @endif
    <section class="qb-edit-panel">
        <form class="portal-form cb-form qb-edit-form" method="POST" action="{{ route('staff.questions.update', $question) }}">
            @csrf
            @method('PUT')
            <div class="qb-drawer-body">
                @include('staff.questions._form', ['question' => $question, 'courses' => $courses])
            </div>
            <div class="qb-drawer-actions">
                <a class="button button-light" href="{{ route('staff.questions.index') }}">Cancel</a>
                <button class="button" type="submit">Save question</button>
            </div>
        </form>
    </section>
</section>
@endsection
