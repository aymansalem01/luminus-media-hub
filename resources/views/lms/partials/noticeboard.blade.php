{{-- The announcements noticeboard. Needs $announcements and $postCourses (courses the person may post to). --}}
@php
    $styles = [
        'urgent' => 'bg-signal text-white',
        'important' => 'bg-amber-400 text-ink',
        'info' => 'bg-paper-200 text-ink dark:bg-ink-700 dark:text-paper',
    ];
    $labels = ['urgent' => __('Urgent'), 'important' => __('Important'), 'info' => __('Info')];
    $canPostCollege = auth()->user()->can('administer', \App\Models\Lms\Course::class);
@endphp

<section class="flex flex-col items-start gap-8 lg:flex-row lg:gap-12">
    <div class="min-w-0 shrink-0 space-y-4 lg:w-72">
        <p class="scm-label flex items-center gap-2 text-signal"><span class="inline-block h-px w-8 bg-signal" aria-hidden="true"></span>{{ __('Noticeboard') }}</p>
        <h2 class="font-display text-4xl font-bold leading-[1.05] tracking-tight xl:text-5xl">{{ __('Notices.') }}</h2>
    </div>

    <div class="min-w-0 flex-1 space-y-4">
        @if ($postCourses->isNotEmpty() || $canPostCollege)
            <details class="rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <summary class="cursor-pointer list-none px-5 py-4 font-medium text-signal">+ {{ __('Post an announcement') }}</summary>
                <form method="POST" action="{{ route('lms.announcements.store') }}" class="space-y-4 border-t border-paper-200 p-5 dark:border-ink-700">
                    @csrf
                    <x-academy.field name="title" :label="__('Title')" dir="auto" required maxlength="255" />
                    <x-academy.field name="content" type="textarea" rows="4" :label="__('Message')" dir="auto" required maxlength="10000" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-academy.field name="course_id" type="select" :label="__('For')"
                            :options="($canPostCollege ? ['' => __('The whole college')] : []) + $postCourses->mapWithKeys(fn ($course) => [$course->id => $course->code.' · '.$course->translated('title')])->all()" />
                        <x-academy.field name="priority" type="select" :label="__('Priority')" value="info" :options="$labels" />
                    </div>
                    <button type="submit" class="scm-btn-primary">{{ __('Post') }}</button>
                </form>
            </details>
        @endif

        @forelse ($announcements as $announcement)
            <article class="relative rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $styles[$announcement->priority] ?? $styles['info'] }}">{{ $labels[$announcement->priority] ?? $labels['info'] }}</span>
                    <span class="text-dust">{{ $announcement->course ? $announcement->course->code : __('The whole college') }}</span>
                    <span class="text-dust" dir="ltr">· {{ $announcement->created_at->diffForHumans() }}</span>
                    <span class="ms-auto flex items-center gap-3">
                        @if ($announcement->author_id === auth()->id() || $canPostCollege || ($announcement->course && auth()->user()->can('teach', $announcement->course)))
                            <form method="POST" action="{{ route('lms.announcements.destroy', $announcement) }}" onsubmit="return confirm(@js(__('Delete this announcement for everyone?')))">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-dust underline hover:text-signal">{{ __('Delete') }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('lms.announcements.dismiss', $announcement) }}">
                            @csrf
                            <button type="submit" class="text-dust hover:text-signal" aria-label="{{ __('Dismiss') }}" title="{{ __('Dismiss') }}">✕</button>
                        </form>
                    </span>
                </div>
                <h3 class="mt-2 font-display text-lg font-semibold" dir="auto">{{ $announcement->title }}</h3>
                <p class="mt-1 whitespace-pre-line leading-relaxed text-dust" dir="auto">{{ $announcement->content }}</p>
                <p class="mt-3 text-xs text-dust">{{ $announcement->author?->name }}</p>
            </article>
        @empty
            <p class="rounded-2xl bg-paper-50 px-8 py-10 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No announcements.') }}</p>
        @endforelse
    </div>
</section>
