@php($prefix = 'semester-'.($semester?->id ?? 'new'))
<x-academy.field name="type" type="select" :id="$prefix.'-type'" :label="__('Type')" :value="$semester?->type" required :live="false" :options="\App\Models\Lms\Semester::typeOptions()" />
<x-academy.field name="starts_on" type="date" :id="$prefix.'-start'" :label="__('Starts on')" :value="$semester?->starts_on?->toDateString()" required dir="ltr" :live="false" />
<x-academy.field name="ends_on" type="date" :id="$prefix.'-end'" :label="__('Ends on')" :value="$semester?->ends_on?->toDateString()" dir="ltr" :live="false" />
<x-academy.field name="code" :id="$prefix.'-code'" :label="__('Code')" :value="$semester?->code" dir="ltr" maxlength="16" placeholder="20261" :live="false" />
