<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Tool;
use App\Models\ToolGrant;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admins create every school, staff and short-course account here. People
 * never see a password: each new account gets a "set your password" email.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $search = trim((string) $request->query('q', ''));
        $type = AccountType::tryFrom((string) $request->query('type', ''));

        $users = User::query()
            ->with('role')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('student_number', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($type, fn ($q) => $q->where('account_type', $type->value))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'type'));
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'student_number' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'student_number')],
            'staff_role' => ['nullable', 'required_if:account_type,staff', Rule::in([Role::ADMIN, Role::INSTRUCTOR])],
        ]);

        $type = AccountType::from($data['account_type']);

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'student_number' => filled($data['student_number'] ?? null) ? $data['student_number'] : null,
            'email' => Str::lower($data['email']),
            'account_type' => $type,
            'role_id' => $this->roleFor($type, $data['staff_role'] ?? null),
            // Nobody knows this password; the person sets their own by email.
            'password' => Hash::make(Str::random(64)),
        ])->save();

        $this->sendSetPasswordEmail($user);

        return redirect()->route('admin.users.edit', $user)
            ->with('success', __('Account created. A "set your password" email was sent to :email.', ['email' => $user->email]));
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage-users');

        $user->load(['role', 'toolGrants' => fn ($q) => $q->with('tool')->latest()]);

        return view('admin.users.edit', [
            'user' => $user,
            'tools' => Tool::query()->active()->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'student_number' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'student_number')->ignore($user->id)],
            'staff_role' => [Rule::requiredIf($user->isStaff()), 'nullable', Rule::in([Role::ADMIN, Role::INSTRUCTOR])],
            'atheer_quota_mb' => ['nullable', 'integer', 'min:1', 'max:10240'],
        ]);

        if ($user->is($request->user()) && ($data['staff_role'] ?? null) !== Role::ADMIN) {
            return back()->withErrors(['staff_role' => __('You cannot remove your own administrator role.')]);
        }

        $email = Str::lower($data['email']);
        $user->forceFill([
            'name' => $data['name'],
            'student_number' => filled($data['student_number'] ?? null) ? $data['student_number'] : null,
            'email' => $email,
            'role_id' => $this->roleFor($user->account_type, $data['staff_role'] ?? null),
            'atheer_quota_bytes' => filled($data['atheer_quota_mb'] ?? null)
                ? (int) $data['atheer_quota_mb'] * 1048576
                : null,
        ]);

        // A changed address has to be proven again.
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('success', __('Account updated.'));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        if ($user->is($request->user())) {
            return back()->withErrors(['account' => __('You cannot deactivate your own account.')]);
        }

        $active = ! $user->is_active;
        $user->forceFill(['is_active' => $active, 'deactivated_at' => $active ? null : now()])->save();

        return back()->with('success', $active ? __('Account reactivated.') : __('Account deactivated. The person can no longer sign in or use any tool.'));
    }

    public function resendSetPassword(User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $this->sendSetPasswordEmail($user);

        return back()->with('success', __('A new "set your password" email was sent to :email.', ['email' => $user->email]));
    }

    public function storeGrant(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        if ($user->account_type->getsAllTools()) {
            return back()->withErrors(['tool_id' => __('School students and staff already have every tool.')]);
        }

        $data = $request->validate([
            'tool_id' => ['required', 'integer', Rule::exists('tools', 'id')],
            'ends_at' => ['nullable', 'date', 'after:today'],
        ]);

        ToolGrant::create([
            'user_id' => $user->id,
            'tool_id' => $data['tool_id'],
            'source' => ToolGrant::SOURCE_MANUAL,
            'starts_at' => now(),
            'ends_at' => isset($data['ends_at']) ? now()->parse($data['ends_at'])->endOfDay() : null,
            'granted_by' => $request->user()->id,
        ]);

        return back()->with('success', __('Tool access granted.'));
    }

    public function revokeGrant(User $user, ToolGrant $grant): RedirectResponse
    {
        Gate::authorize('manage-users');
        abort_unless($grant->user_id === $user->id, 404);

        $grant->forceFill(['revoked_at' => now()])->save();

        return back()->with('success', __('Tool access revoked.'));
    }

    private function roleFor(AccountType $type, ?string $staffRole): ?int
    {
        return match ($type) {
            AccountType::Staff => Role::idFor($staffRole ?? Role::INSTRUCTOR),
            AccountType::SchoolStudent, AccountType::ShortCourseStudent => Role::idFor(Role::STUDENT),
            AccountType::Buyer => null,
        };
    }

    private function sendSetPasswordEmail(User $user): void
    {
        $user->notify(new SetPasswordNotification(Password::broker()->createToken($user)));
    }
}
