@php($prefix = 'program-'.($program?->id ?? 'new'))
<x-academy.field name="qualification" type="select" :id="$prefix.'-qualification'" :label="__('Qualification')" :value="$program?->qualification" required :live="$live"
    :options="['' => __('Choose a level')] + \App\Models\Lms\Program::qualificationOptions()" />
<x-academy.field name="name_ar" :id="$prefix.'-name-ar'" :label="__('Name in Arabic')" :value="$program?->name_ar" dir="rtl" required maxlength="255" :live="$live" />
<x-academy.field name="name_en" :id="$prefix.'-name-en'" :label="__('Name in English')" :value="$program?->name_en" dir="ltr" required maxlength="255" :live="$live" />
<x-academy.field name="description_ar" :id="$prefix.'-desc-ar'" type="textarea" rows="2" :label="__('Description in Arabic')" :value="$program?->description_ar" dir="rtl" :live="$live" />
<x-academy.field name="description_en" :id="$prefix.'-desc-en'" type="textarea" rows="2" :label="__('Description in English')" :value="$program?->description_en" dir="ltr" :live="$live" />
