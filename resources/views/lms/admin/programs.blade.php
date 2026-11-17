@extends('layouts.lms')

@section('title', __('Programs'))

@section('content')
    <x-lms.header :title="__('Programs')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('The college programs with their code and the qualification each leads to. A student belongs to one program. Each course says whether it is a university, faculty or program requirement, and which study plans it is in.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:px-8">
        <section class="space-y-4">
            @include('admin.partials.flash')
            @if ($report = session('import'))
                <div role="status" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-signal/50 dark:bg-ink-800">
                    <p class="font-display font-semibold">{{ $report['title'] }}</p>
                    <p class="mt-1 text-sm">{{ __(':created created, :updated already existed or updated.', ['created' => $report['created'], 'updated' => $report['updated']]) }}</p>
                    @if ($report['problems'])
                        <ul class="mt-3 list-disc space-y-1 ps-5 text-sm">
                            @foreach (array_slice($report['problems'], 0, 50) as $problem) <li>{{ $problem }}</li> @endforeach
                        </ul>
                    @endif
                </div>
            @endif
            @forelse ($programs as $program)
                <details class="rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center gap-4 p-5">
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                @if ($program->code) <span class="scm-label text-signal" dir="ltr">{{ $program->code }}</span> @endif
                                <span class="font-display text-lg font-semibold">{{ $program->translated('name') }}</span>
                                @if ($program->qualificationLabel())
                                    <span class="rounded-full bg-signal/10 px-2.5 py-0.5 text-xs font-medium text-signal">{{ $program->qualificationLabel() }}</span>
                                @else
                                    <span class="rounded-full bg-amber-400/15 px-2.5 py-0.5 text-xs font-medium text-amber-600">{{ __('Level not set') }}</span>
                                @endif
                            </span>
                            <span class="block truncate text-sm text-dust">{{ $program->translated('description') }}</span>
                        </span>
                        <span class="text-sm text-dust">
                            @if ($program->credit_hours) <span dir="ltr">{{ trans_choice('{1} 1 credit hour|[2,*] :count credit hours', $program->credit_hours, ['count' => $program->credit_hours]) }}</span> · @endif
                            <a href="{{ route('lms.admin.index', ['program' => $program->id]) }}" class="underline decoration-signal underline-offset-4">{{ __(':c courses', ['c' => $program->courses_count]) }}</a> · {{ __(':s students', ['s' => $program->students_count]) }}
                        </span>
                        <span class="text-xs text-dust underline">{{ __('Edit') }}</span>
                    </summary>
                    <div class="border-t border-paper-200 p-5 dark:border-ink-700">
                        <form method="POST" action="{{ route('lms.admin.programs.update', $program) }}" class="space-y-4">
                            @csrf @method('PUT')
                            @include('lms.admin.program-fields', ['program' => $program, 'live' => false])
                            <button type="submit" class="scm-btn-primary">{{ __('Save') }}</button>
                        </form>
                        <form method="POST" action="{{ route('lms.admin.programs.destroy', $program) }}" class="mt-3" onsubmit="return confirm(@js(__('Delete this program? Its courses and students stay, without a program.')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ __('Delete program') }}</button>
                        </form>
                    </div>
                </details>
            @empty
                <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No programs yet.') }}</p>
            @endforelse
        </section>

        <aside class="space-y-6">
            <x-academy.panel :title="__('Import programs (CSV)')" :description="__('Takes the study plan programs file as it is: code, name, description. Credit hours are read from the description. A code that already exists is updated. Set each program\'s qualification level after importing.')">
                <form method="POST" action="{{ route('lms.admin.import.programs') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm">
                    @error('file') <p class="text-sm text-signal-600">{{ $message }}</p> @enderror
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="scm-btn-primary">{{ __('Import') }}</button>
                        <a href="{{ route('lms.admin.template', 'programs') }}" class="text-sm underline decoration-signal underline-offset-4">{{ __('Download a template') }}</a>
                    </div>
                </form>
            </x-academy.panel>

            <x-academy.panel :title="__('New program')">
                <form method="POST" action="{{ route('lms.admin.programs.store') }}" class="space-y-4">
                    @csrf
                    @include('lms.admin.program-fields', ['program' => null, 'live' => true])
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Add program') }}</button>
                </form>
            </x-academy.panel>
        </aside>
    </div>
@endsection
