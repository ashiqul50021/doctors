<?php

namespace Modules\Courses\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\Lesson;

class LessonController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $data = $this->validated($request);
        $data['order'] = $data['order'] ?? ((int) $course->lessons()->max('order') + 1);

        $course->lessons()->create($data);

        return redirect()->route('courses.admin.courses.show', $course)->with('success', 'Lesson added.');
    }

    public function edit(Course $course, Lesson $lesson)
    {
        abort_unless($lesson->course_id === $course->id, 404);

        return view('courses::backend.lessons.edit', compact('course', 'lesson'));
    }

    public function update(Request $request, Course $course, Lesson $lesson)
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $data = $this->validated($request);
        $data['order'] = $data['order'] ?? $lesson->order;
        $lesson->update($data);

        return redirect()->route('courses.admin.courses.show', $course)->with('success', 'Lesson updated.');
    }

    public function destroy(Course $course, Lesson $lesson)
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $lesson->delete();

        return redirect()->route('courses.admin.courses.show', $course)->with('success', 'Lesson deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_url' => 'nullable|url|max:500',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'order' => 'nullable|integer|min:0|max:10000',
        ]);

        $data['duration_minutes'] = (int) ($data['duration_minutes'] ?? 0);
        $data['is_free'] = $request->boolean('is_free');

        return $data;
    }
}
