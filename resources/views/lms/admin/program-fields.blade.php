@php($prefix = 'program-'.($program?->id ?? 'new'))
<div class="grid gap-4 sm:grid-cols-2">
    <x-academy.field name="code" :id="$prefix.'-code'" :label="__('Program code')" :value="$program?->code" dir="ltr" maxlength="32" placeholder="6101" :live="$live" />
    <x-academy.field name="credit_hours" :id="$prefix.'-hours'" type="number" min="1" max="400" :label="__('Credit hours')" :value="$program?->credit_hours" dir="ltr" :live="$live" />
</div>
<x-academy.field name="intake_prefix" :id="$prefix.'-intake-prefix'" :label="__('Intake prefix')" :value="$program?->intake_prefix" dir="ltr" maxlength="8" placeholder="F" :live="$live"
    :hint="__('Letters intake codes start with: F makes F1026 for October 2026; a BA program makes BA1026-F.')" />
<x-academy.field name="qualification" type="select" :id="$prefix.'-qualification'" :label="__('Qualification')" :value="$program?->qualification" required :live="$live"
    :options="['' => __('Choose a level')] + \App\Models\Lms\Program::qualificationOptions()" />
<x-academy.field name="name_ar" :id="$prefix.'-name-ar'" :label="__('Name in Arabic')" :value="$program?->name_ar" dir="rtl" maxlength="255" :live="$live" />
<x-academy.field name="name_en" :id="$prefix.'-name-en'" :label="__('Name in English')" :value="$program?->name_en" dir="ltr" maxlength="255" :live="$live" :hint="__('At least one name is needed.')" />
<x-academy.field name="description_ar" :id="$prefix.'-desc-ar'" type="textarea" rows="2" :label="__('Description in Arabic')" :value="$program?->description_ar" dir="rtl" :live="$live" />
<x-academy.field name="description_en" :id="$prefix.'-desc-en'" type="textarea" rows="2" :label="__('Description in English')" :value="$program?->description_en" dir="ltr" :live="$live" />
