<?php

namespace App\Http\Controllers\Academy;

use App\Enums\AccountType;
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
            'pending' => Enrollment::with(['user', 'course'])->where('status', Enrollment::STATUS_PENDING)->oldest()->get(),
            'enrollments' => Enrollment::with(['user', 'course'])->where('status', Enrollment::STATUS_APPROVED)->latest()->paginate(25),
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

        // Short courses are only for short-course accounts: no overlap with the LMS.
        if ($student->account_type !== AccountType::ShortCourseStudent) {
            return back()
                ->withErrors(['email' => __('Only short-course student accounts can be enrolled in short courses.')])
                ->withInput();
        }

        Enrollment::updateOrCreate(
            ['course_id' => $data['course_id'], 'user_id' => $student->id],
            ['status' => Enrollment::STATUS_APPROVED],
        );

        return back()->with('success', __('Access granted to :name.', ['name' => $student->name]));
    }

    public function approve(Enrollment $enrollment): RedirectResponse
    {
        $this->authorize('manageEnrollments', Course::class);

        $enrollment->forceFill(['status' => Enrollment::STATUS_APPROVED])->save();

        return back()->with('success', __('Access granted to :name.', ['name' => $enrollment->user?->name]));
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $this->authorize('manageEnrollments', Course::class);

        $enrollment->delete();

        return back()->with('success', __('Access revoked.'));
    }
}
