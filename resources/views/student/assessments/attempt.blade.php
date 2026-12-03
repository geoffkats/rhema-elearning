@extends('layouts.portal')
@section('title', $attempt->assessment->title.' — Rhema Bible College')
@section('workspace-title', 'Assessment in progress')
@section('content')
<section class="portal-page portal-page-narrow"><header class="portal-heading assessment-student-heading"><div><p class="eyebrow">{{ strtoupper($attempt->assessment->kind) }} · Attempt {{ $attempt->attempt_number }}</p><h1>{{ $attempt->assessment->title }}</h1><p>{{ $attempt->assessment->course->title }} · Your answers are submitted together when you finish.</p></div>@if($deadline)<div class="assessment-timer" data-deadline="{{ $deadline->timestamp }}"><span>Time remaining</span><strong id="assessment-clock">--:--</strong></div>@endif</header>
    <form id="assessment-form" class="assessment-form" method="POST" action="{{ route('student.assessments.submit', $attempt) }}">@csrf @foreach($attempt->items as $item)<fieldset class="assessment-item"><legend><span>Question {{ $loop->iteration }} <small>{{ $item->points }} {{ \Illuminate\Support\Str::plural('point', (float) $item->points) }}</small></span><strong>{{ $item->prompt }}</strong></legend>
        @if($item->type === 'short_answer')<label class="field">Your response<textarea name="answers[{{ $item->id }}]" maxlength="4000" rows="6" placeholder="Write your answer here."></textarea></label>
        @elseif($item->type === 'multiple_choice')<p class="assessment-hint">Select every answer that applies.</p>@foreach($item->options as $optionIndex => $option)<label class="assessment-option"><input type="checkbox" name="answers[{{ $item->id }}][]" value="{{ $optionIndex }}"><span>{{ $option }}</span></label>@endforeach
        @else @foreach($item->options as $optionIndex => $option)<label class="assessment-option"><input type="radio" name="answers[{{ $item->id }}]" value="{{ $optionIndex }}"><span>{{ $option }}</span></label>@endforeach @endif
    </fieldset>@endforeach
        <div class="assessment-submit-panel"><p>When submitted, your answers cannot be changed. Questions with written responses may need staff review.</p><button class="button" type="submit" onclick="return confirm('Submit your answers now? You will not be able to change them afterward.')">Submit assessment <span aria-hidden="true">→</span></button></div>
    </form>
</section>
@if($deadline)<script>
    (() => { const timer = document.querySelector('[data-deadline]'); const form = document.getElementById('assessment-form'); const clock = document.getElementById('assessment-clock'); const deadline = Number(timer.dataset.deadline) * 1000; const update = () => { const remaining = Math.max(0, Math.floor((deadline - Date.now()) / 1000)); clock.textContent = `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`; if (remaining === 0) { form.requestSubmit(); } }; update(); setInterval(update, 1000); })();
</script>@endif
@endsection
