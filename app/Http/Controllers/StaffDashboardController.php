<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use Illuminate\Contracts\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(): View
    {
        $courses = Course::query()
            ->withCount('modules')
            ->withCount('enrollments')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
        $pendingAssignmentReviews = AssignmentSubmission::query()->where('status', 'submitted')->count();

        return view('staff.dashboard', compact('courses', 'pendingAssignmentReviews'));
    }
}
