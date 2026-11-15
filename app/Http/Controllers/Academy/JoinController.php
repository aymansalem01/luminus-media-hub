<?php

namespace App\Http\Controllers\Academy;

use App\Concerns\PasswordValidationRules;
use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Self sign-up for one short course. Only works on courses where staff have
 * switched it on, and every request waits for staff approval.
 */
class JoinController extends Controller
{
    use PasswordValidationRules;

    public function create(Course $course): View|RedirectResponse
    {
        abort_unless($course->acceptsSelfSignup(), 404);

        if (Auth::check()) {
            return redirect()->route('academy.course', $course);
        }

        return view('academy.join', ['course' => $course]);
    }

    /**
     * A new person: create a short-course account and a pending request.
     */
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->acceptsSelfSignup(), 404);
        abort_if(Auth::check(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => $this->passwordRules(),
        ]);

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
            'account_type' => AccountType::ShortCourseStudent,
            'role_id' => Role::idFor(Role::STUDENT),
        ])->save();

        $this->requestPlace($user, $course);

        // Sends the "confirm your email" message.
        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('verification.notice');
    }

    /**
     * An existing short-course student asks to join another course.
     */
    public function request(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->acceptsSelfSignup(), 404);
        abort_unless($request->user()->account_type === AccountType::ShortCourseStudent, 403);

        $this->requestPlace($request->user(), $course);

        return back()->with('success', __('Your request was sent. The team will review it.'));
    }

    private function requestPlace(User $user, Course $course): void
    {
        Enrollment::firstOrCreate(
            ['course_id' => $course->id, 'user_id' => $user->id],
            ['source' => Enrollment::SOURCE_SELF, 'status' => Enrollment::STATUS_PENDING],
        );
    }
}
