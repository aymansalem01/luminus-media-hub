<x-academy.field name="code" :label="__('Subject code')" :value="$course?->code" dir="ltr" required maxlength="32" placeholder="FILM101" />
<x-academy.field name="intake" :label="__('Intake')" :value="$course?->intake" dir="auto" maxlength="100" :placeholder="__('e.g. Fall 2026')" />
<x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$course?->title_ar" dir="rtl" required maxlength="255" />
<x-academy.field name="title_en" :label="__('Title in English')" :value="$course?->title_en" dir="ltr" required maxlength="255" />
<x-academy.field name="description_ar" type="textarea" rows="3" :label="__('Description in Arabic')" :value="$course?->description_ar" dir="rtl" />
<x-academy.field name="description_en" type="textarea" rows="3" :label="__('Description in English')" :value="$course?->description_en" dir="ltr" />
<label class="flex items-start gap-3 text-sm">
    <input type="hidden" name="is_university_requirement" value="0">
    <input type="checkbox" name="is_university_requirement" value="1" class="mt-1 size-4 rounded accent-signal" @checked(old('is_university_requirement', $course?->is_university_requirement))>
    <span><span class="font-medium">{{ __('University requirement') }}</span><span class="block text-dust">{{ __('A general subject for students of every program. It has no program of its own.') }}</span></span>
</label>
<x-academy.field name="program_id" type="select" :label="__('Program')" :value="$course?->program_id" :hint="__('Ignored for university requirements.')"
    :options="['' => '—'] + $programs->mapWithKeys(fn ($program) => [$program->id => $program->label()])->all()" />
<x-academy.field name="status" type="select" :label="__('Status')" :value="$course?->status ?? 'draft'"
    :options="['draft' => __('Draft — only staff can see it'), 'published' => __('Published — students can open it')]" />
