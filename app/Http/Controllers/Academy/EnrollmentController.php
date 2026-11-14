<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Granting and revoking course access.
 */
class EnrollmentController extends Controller
{
    public function index(): View
    {
        $this->authorize('manageEnrollments', Course::class);

        return view('academy.manage.enrollments', [
            'courses' => Course::orderBy('title_en')->get(),
            'enrollments' => Enrollment::with(['user', 'course'])->latest()->paginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manageEnrollments', Course::class);

        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:scm_courses,id'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $student = User::where('email', $data['email'])->first();

        if (! $student || ! $student->hasVerifiedEmail()) {
            return back()
                ->withErrors(['email' => __('That student needs a registered account with a verified email address.')])
                ->withInput();
        }

        Enrollment::firstOrCreate(
            ['course_id' => $data['course_id'], 'user_id' => $student->id],
            ['source' => Enrollment::SOURCE_ADMIN],
        );

        return back()->with('success', __('Access granted to :name.', ['name' => $student->name]));
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $this->authorize('manageEnrollments', Course::class);

        $enrollment->delete();

        return back()->with('success', __('Access revoked.'));
    }
}
