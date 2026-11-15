<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The public course catalog.
 */
class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('category')->toString();

        $courses = Course::query()
            ->published()
            ->when(
                array_key_exists($category, Course::categories()),
                fn ($query) => $query->where('category', $category)
            )
            ->latest()
            ->get();

        return view('academy.catalog', [
            'courses' => $courses,
            'categories' => Course::categories(),
            'activeCategory' => array_key_exists($category, Course::categories()) ? $category : null,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        abort_unless(Gate::allows('view', $course), 404);

        $course->load('modules.lessons');

        return view('academy.course', [
            'course' => $course,
            'isEnrolled' => (bool) $request->user()?->isEnrolledIn($course),
            'isPending' => (bool) $request->user()?->enrollments()->where('course_id', $course->id)->where('status', 'pending')->exists(),
        ]);
    }
}
