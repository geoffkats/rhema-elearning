<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\CourseCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function show(Request $request, Course $course, CourseCompletionService $completion): View
    {
        $enrollment = $request->user()->enrollments()->whereBelongsTo($course)->firstOrFail();
        abort_unless($completion->isComplete($enrollment), 403, 'Complete every lesson and pass each published assessment to receive your certificate.');
        $enrollment->forceFill(['completed_at' => $enrollment->completed_at ?? now()])->save();
        $certificate = $enrollment->certificate()->firstOrCreate([], [
            'certificate_number' => 'RBC-'.$course->id.'-'.Str::upper(Str::random(8)),
            'issued_at' => now(),
        ]);

        return view('student.certificates.show', ['certificate' => $certificate->load('enrollment.user', 'enrollment.course')]);
    }
}
