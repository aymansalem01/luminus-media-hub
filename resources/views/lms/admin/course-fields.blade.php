@php($chosenPrograms = collect(old('program_ids', $course?->programs->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id)->all())
<x-academy.field name="code" :label="__('Subject code')" :value="$course?->code" dir="ltr" required maxlength="32" placeholder="610111401" />
<div class="grid gap-4 sm:grid-cols-2">
    <x-academy.field name="intake_id" type="select" :label="__('Intake')" :value="$course?->intake_id" :hint="__('Empty for a study plan subject.')"
        :options="['' => '—'] + $intakes->mapWithKeys(fn ($intake) => [$intake->id => $intake->code])->all()" />
    <x-academy.field name="semester_id" type="select" :label="__('Semester')" :value="$course?->semester_id"
        :options="['' => '—'] + $semesters->mapWithKeys(fn ($semester) => [$semester->id => $semester->label()])->all()" />
</div>
<x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$course?->title_ar" dir="rtl" maxlength="255" />
<x-academy.field name="title_en" :label="__('Title in English')" :value="$course?->title_en" dir="ltr" maxlength="255" :hint="__('At least one title is needed.')" />
<x-academy.field name="description_ar" type="textarea" rows="3" :label="__('Description in Arabic')" :value="$course?->description_ar" dir="rtl" />
<x-academy.field name="description_en" type="textarea" rows="3" :label="__('Description in English')" :value="$course?->description_en" dir="ltr" />
<div class="grid gap-4 sm:grid-cols-2">
    <x-academy.field name="requirement" type="select" :label="__('Requirement type')" :value="$course?->requirement ?? 'program'" :options="\App\Models\Lms\Course::requirementOptions()" />
    <x-academy.field name="credit_hours" type="number" min="0" max="60" :label="__('Credit hours')" :value="$course?->credit_hours" dir="ltr" />
</div>
<fieldset>
    <legend class="text-sm font-medium">{{ __('In the study plan of') }}</legend>
    <div class="mt-2 max-h-48 space-y-1.5 overflow-y-auto rounded-xl p-3 ring-1 ring-paper-200 dark:ring-ink-700">
        @forelse ($programs as $program)
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="program_ids[]" value="{{ $program->id }}" class="mt-0.5 size-4 rounded accent-signal" @checked(in_array($program->id, $chosenPrograms, true))>
                <span>{{ $program->label() }}</span>
            </label>
        @empty
            <p class="text-sm text-dust">{{ __('No programs yet.') }}</p>
        @endforelse
    </div>
    @error('program_ids') <p class="mt-1 text-sm text-signal-600">{{ $message }}</p> @enderror
</fieldset>
<x-academy.field name="prerequisite_codes" :label="__('Prerequisites')" :value="$course?->prerequisites->pluck('code')->join(' ')" dir="ltr" maxlength="500"
    :hint="__('Subject codes of the courses to pass first, separated by spaces.')" />
<x-academy.field name="status" type="select" :label="__('Status')" :value="$course?->status ?? 'draft'"
    :options="['draft' => __('Draft — only staff can see it'), 'published' => __('Published — students can open it')]" />
