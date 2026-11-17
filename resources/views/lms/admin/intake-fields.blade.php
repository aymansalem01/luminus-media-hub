@php($prefix = 'intake-'.($intake?->id ?? 'new'))
<x-academy.field name="program_id" type="select" :id="$prefix.'-program'" :label="__('Program')" :value="$intake?->program_id" required :live="false"
    :options="['' => __('Choose a program')] + $programs->mapWithKeys(fn ($program) => [$program->id => $program->label().($program->intake_prefix ? ' ('.$program->intake_prefix.')' : '')])->all()" />
<x-academy.field name="starts_on" type="month" :id="$prefix.'-start'" :label="__('Starts in')" :value="$intake?->starts_on?->format('Y-m')" required dir="ltr" :live="false" />
<x-academy.field name="code" :id="$prefix.'-code'" :label="__('Code')" :value="$intake?->code" dir="ltr" maxlength="32" placeholder="F1026" :live="false" :hint="__('Leave empty to make it from the program\'s intake prefix.')" />
