@if($courseIsComplete)
    <section class="portal-panel course-complete-panel">
        <div><p class="eyebrow">Course completed</p><h2>Your study journey is complete.</h2><p>You have completed all lessons and passed every published assessment.</p></div>
        <a class="button" href="{{ route('student.courses.certificate', $course) }}">View certificate <span aria-hidden="true">→</span></a>
    </section>
@endif
