<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Course management for admins and instructors.
 */
class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Course::class);

        $courses = Course::query()
            ->unless($request->user()->isAdmin(), fn ($query) => $query->where('instructor_id', $request->user()->id))
            ->withCount(['enrollments', 'modules'])
            ->latest()
            ->get();

        return view('academy.manage.index', ['courses' => $courses]);
    }

    public function create(): View
    {
        $this->authorize('create', Course::class);

        return view('academy.manage.create', [
            'categories' => Course::categories(),
            'formats' => Course::formats(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $this->authorize('create', Course::class);

        $course = Course::create($request->courseAttributes() + [
            'instructor_id' => $request->user()->id,
            'slug' => Course::generateSlug($request->validated('title_en')),
            'currency' => 'USD',
        ]);

        return redirect()
            ->route('academy.manage.index')
            ->with('success', __('Course :title was created.', ['title' => $course->title_en]));
    }

    public function edit(Course $course): View
    {
        $this->authorize('update', $course);

        return view('academy.manage.edit', [
            'course' => $course,
            'categories' => Course::categories(),
            'formats' => Course::formats(),
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorize('update', $course);

        $course->update($request->courseAttributes());

        return redirect()
            ->route('academy.manage.index')
            ->with('success', __('Course :title was updated.', ['title' => $course->title_en]));
    }
}
