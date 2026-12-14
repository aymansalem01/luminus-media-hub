@extends('layouts.academy')

@section('title', $user->name)

@section('content')
    <x-academy.page-header :title="$user->name" :eyebrow="$user->account_type->label()" :back="route('admin.users.index')" :back-label="__('Accounts')">
        <x-slot:description>
            <span dir="ltr">{{ $user->email }}</span>
            @unless ($user->is_active) · <span class="text-signal-600">{{ __('Deactivated') }}</span> @endunless
            @if ($user->email_verified_at === null) · {{ __('Password not set yet') }} @endif
        </x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div class="lg:col-span-2">@include('admin.partials.flash')</div>

        <x-academy.panel :title="__('Details')">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
                @csrf
                @method('PUT')
                @unless ($user->isStaff())
                    <x-academy.field name="student_number" :label="__('Student number')" :value="$user->student_number" dir="ltr" maxlength="32" />
                @endunless
                <x-academy.field name="name" :label="__('Full name')" :value="$user->name" required maxlength="255" />
                <x-academy.field name="email" type="email" :label="__('Email')" :value="$user->email" dir="ltr" required maxlength="255" />
                <x-academy.field name="atheer_quota_mb" type="number" :label="__('ATHEER storage (MB)')"
                    :value="$user->atheer_quota_bytes ? intdiv($user->atheer_quota_bytes, 1048576) : null"
                    :hint="__('Leave empty for the default :mb MB. This is storage for all their ATHEER projects together.', ['mb' => intdiv(config('atheer.quota_bytes'), 1048576)])"
                    dir="ltr" min="1" max="10240" />
                @if ($user->isStaff())
                    <x-academy.field name="staff_role" type="select" :label="__('Staff role')" :value="$user->role?->code"
                        :options="['instructor' => __('Instructor'), 'admin' => __('Administrator')]" required />
                @endif
                <button type="submit" class="scm-btn-primary">{{ __('Save') }}</button>
            </form>
        </x-academy.panel>

        <x-academy.panel :title="__('Account')">
            <div class="space-y-6">
                <form method="POST" action="{{ route('admin.users.password.update', $user) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-academy.field name="password" type="password" :label="__('New password')" dir="ltr" autocomplete="new-password" required />
                    <x-academy.field name="password_confirmation" type="password" :label="__('Confirm password')" dir="ltr" autocomplete="new-password" required />
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Set password now') }}</button>
                </form>

                <div class="border-t border-paper-200 pt-4 dark:border-ink-700">
                    <form method="POST" action="{{ route('admin.users.resend', $user) }}">
                        @csrf
                        <button type="submit" class="scm-btn-ghost w-full">{{ __('Send a new "set your password" email') }}</button>
                    </form>
                </div>

                @unless ($user->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}"
                        onsubmit="return confirm(@js($user->is_active ? __('Deactivate this account? The person will be signed out and lose access to every tool.') : __('Reactivate this account?')))">
                        @csrf
                        <button type="submit" @class(['w-full', 'scm-btn-ghost hover:!border-signal hover:text-signal-600' => $user->is_active, 'scm-btn-primary' => ! $user->is_active])>
                            {{ $user->is_active ? __('Deactivate account') : __('Reactivate account') }}
                        </button>
                    </form>
                @endunless
            </div>
        </x-academy.panel>

        <x-academy.panel :title="__('Tools')" class="lg:col-span-2">
            @if ($user->account_type->getsAllTools())
                <p class="text-dust">{{ __('School students and staff can use every tool while their account is active.') }}</p>
                <ul class="mt-4 flex flex-wrap gap-3">
                    @foreach ($tools as $tool)
                        <li class="rounded-full bg-paper-200 px-4 py-1.5 text-sm dark:bg-ink-700">{{ $tool->name() }}</li>
                    @endforeach
                </ul>
            @else
                <form method="POST" action="{{ route('admin.users.grants.store', $user) }}" class="flex flex-wrap items-end gap-4">
                    @csrf
                    <x-academy.field name="tool_id" type="select" :label="__('Tool')" required class="w-56"
                        :options="['' => __('Choose a tool')] + $tools->mapWithKeys(fn ($tool) => [$tool->id => $tool->name()])->all()" />
                    <x-academy.field name="ends_at" type="date" :label="__('Access ends')" :hint="__('Leave empty for no end date.')" dir="ltr" class="w-56" />
                    <button type="submit" class="scm-btn-primary">{{ __('Grant access') }}</button>
                </form>

                @if ($user->toolGrants->isEmpty())
                    <p class="mt-6 text-dust">{{ __('No tool access yet.') }}</p>
                @else
                    <ul class="mt-6 divide-y divide-paper-200 dark:divide-ink-700">
                        @foreach ($user->toolGrants as $grant)
                            <li class="flex flex-wrap items-center gap-4 py-3">
                                <span class="font-medium">{{ $grant->tool?->name() }}</span>
                                <span class="text-sm text-dust" dir="ltr">{{ $grant->starts_at->format('Y-m-d') }} → {{ $grant->ends_at?->format('Y-m-d') ?? '∞' }}</span>
                                @if ($grant->revoked_at)
                                    <span class="text-xs text-dust">{{ __('Revoked') }}</span>
                                @elseif (! $grant->isCurrent())
                                    <span class="text-xs text-dust">{{ __('Ended') }}</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.grants.destroy', [$user, $grant]) }}" class="ms-auto" onsubmit="return confirm(@js(__('Revoke this tool access?')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Revoke') }}</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </x-academy.panel>

        <x-academy.panel :title="__('Account history')" class="lg:col-span-2">
            @if ($user->accountAudits->isEmpty())
                <p class="text-dust">{{ __('No account activity recorded yet.') }}</p>
            @else
                <ul class="divide-y divide-paper-200 dark:divide-ink-700">
                    @foreach ($user->accountAudits as $audit)
                        <li class="flex flex-wrap items-start gap-x-4 gap-y-1 py-3 text-sm">
                            <span class="font-medium text-ink dark:text-paper">{{ __($audit->action) }}</span>
                            <span class="text-dust" dir="ltr">{{ $audit->created_at?->format('Y-m-d H:i') }}</span>
                            <span class="text-dust">{{ $audit->actor?->name ?? __('System') }}</span>
                            @if ($audit->ip_address)
                                <span class="text-dust" dir="ltr">IP {{ $audit->ip_address }}</span>
                            @endif
                            @if (! empty($audit->metadata))
                                <span class="basis-full text-xs text-dust" dir="ltr">{{ json_encode($audit->metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-academy.panel>
    </div>
@endsection
