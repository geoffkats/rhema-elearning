<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Services\CourseCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson): View
    {
        $module = $lesson->module()->where('course_id', $course->id)->firstOrFail();
        abort_if($module->available_at?->isFuture(), 404);
        $enrollment = $request->user()->enrollments()->whereBelongsTo($course)->first();
        abort_unless($enrollment || $lesson->is_preview, 403);

        return view('student.lessons.show', [
            'course' => $course,
            'lesson' => $lesson->load('resources'),
            'module' => $module,
            'video' => $this->videoPresentation($lesson->video_url),
            'enrollment' => $enrollment,
            'isComplete' => $enrollment?->lessonProgress()->where('lesson_id', $lesson->id)->whereNotNull('completed_at')->exists() ?? false,
        ]);
    }

    /** @return array{embed_url: ?string, stream_url: ?string} */
    private function videoPresentation(?string $videoUrl): array
    {
        if (! $videoUrl) {
            return ['embed_url' => null, 'stream_url' => null];
        }

        $host = mb_strtolower((string) parse_url($videoUrl, PHP_URL_HOST));
        $path = (string) parse_url($videoUrl, PHP_URL_PATH);
        $youtubeHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com', 'youtu.be', 'www.youtu.be'];
        if (in_array($host, $youtubeHosts, true)) {
            $videoId = '';
            if ($host === 'youtu.be' || $host === 'www.youtu.be') {
                $videoId = trim($path, '/');
            } elseif (preg_match('~/(?:embed|shorts)/([A-Za-z0-9_-]{11})(?:/|$)~', $path, $matches) === 1) {
                $videoId = $matches[1];
            } elseif (parse_url($videoUrl, PHP_URL_QUERY)) {
                parse_str((string) parse_url($videoUrl, PHP_URL_QUERY), $query);
                $videoId = (string) ($query['v'] ?? '');
            }
            if (preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1) {
                return ['embed_url' => 'https://www.youtube-nocookie.com/embed/'.$videoId, 'stream_url' => null];
            }
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
            && preg_match('~(?:video/)?(\d+)(?:/|$)~', trim($path, '/'), $matches) === 1) {
            return ['embed_url' => 'https://player.vimeo.com/video/'.$matches[1], 'stream_url' => null];
        }

        if (preg_match('/\.(mp4|webm|ogg)$/i', $path) === 1) {
            return ['embed_url' => null, 'stream_url' => $videoUrl];
        }

        return ['embed_url' => null, 'stream_url' => null];
    }

    public function complete(Request $request, Course $course, Lesson $lesson, CourseCompletionService $completion): RedirectResponse
    {
        $module = $lesson->module()->where('course_id', $course->id)->firstOrFail();
        abort_if($module->available_at?->isFuture(), 404);
        $enrollment = $request->user()->enrollments()->whereBelongsTo($course)->firstOrFail();

        $enrollment->lessonProgress()->updateOrCreate(
            ['lesson_id' => $lesson->id],
            ['completed_at' => now()],
        );
        if ($completion->isComplete($enrollment) && ! $enrollment->completed_at) {
            $enrollment->forceFill(['completed_at' => now()])->save();
        }

        return back()->with('status', 'Lesson marked as complete.');
    }
}
