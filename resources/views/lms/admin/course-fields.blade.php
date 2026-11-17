<x-academy.field name="code" :label="__('Subject code')" :value="$course?->code" dir="ltr" required maxlength="32" placeholder="FILM101" />
<x-academy.field name="intake" :label="__('Intake')" :value="$course?->intake" dir="auto" maxlength="100" :placeholder="__('e.g. Fall 2026')" />
<x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$course?->title_ar" dir="rtl" required maxlength="255" />
<x-academy.field name="title_en" :label="__('Title in English')" :value="$course?->title_en" dir="ltr" required maxlength="255" />
<x-academy.field name="description_ar" type="textarea" rows="3" :label="__('Description in Arabic')" :value="$course?->description_ar" dir="rtl" />
<x-academy.field name="description_en" type="textarea" rows="3" :label="__('Description in English')" :value="$course?->description_en" dir="ltr" />
<x-academy.field name="program_id" type="select" :label="__('Program')" :value="$course?->program_id"
    :options="['' => '—'] + $programs->mapWithKeys(fn ($program) => [$program->id => $program->translated('name')])->all()" />
<x-academy.field name="status" type="select" :label="__('Status')" :value="$course?->status ?? 'draft'"
    :options="['draft' => __('Draft — only staff can see it'), 'published' => __('Published — students can open it')]" />
