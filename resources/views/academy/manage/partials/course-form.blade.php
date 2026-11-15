{{--
    Shared by create and edit.
    @var \App\Models\Course|null $course
    @var array<string, string> $categories
    @var array<string, string> $formats
--}}
@php($course ??= null)

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="space-y-6">
        <x-academy.panel :title="__('Title and description')" :description="__('Write both languages. Visitors see the one matching their language, and the other is used as a fallback.')">
            <div class="grid gap-5 md:grid-cols-2">
                <x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$course?->title_ar" dir="rtl" required maxlength="255" />
                <x-academy.field name="title_en" :label="__('Title in English')" :value="$course?->title_en" dir="ltr" required maxlength="255" />
                <x-academy.field name="description_ar" type="textarea" rows="6" :label="__('Description in Arabic')" :value="$course?->description_ar" dir="rtl" maxlength="5000" />
                <x-academy.field name="description_en" type="textarea" rows="6" :label="__('Description in English')" :value="$course?->description_en" dir="ltr" maxlength="5000" />
            </div>
        </x-academy.panel>
    </div>

    <div class="space-y-6">
        <x-academy.panel :title="__('Publishing')">
            <div class="space-y-5">
                <x-academy.field name="status" type="select" :label="__('Status')" :value="$course?->status ?? \App\Models\Course::STATUS_DRAFT"
                    :options="[\App\Models\Course::STATUS_DRAFT => __('Draft — only staff can see it'), \App\Models\Course::STATUS_PUBLISHED => __('Published — visible in the catalog')]" />
            </div>
        </x-academy.panel>

        <x-academy.panel :title="__('Course setup')">
            <div class="space-y-5">
                <x-academy.field name="category" type="select" :label="__('Discipline')" :value="$course?->category"
                    :options="collect($categories)->map(fn ($label) => __($label))->all()" />
                <x-academy.field name="format" type="select" :label="__('Format')" :value="$course?->format"
                    :options="collect($formats)->map(fn ($label) => __($label))->all()" />
                <x-academy.field name="price" type="number" :label="__('Fee (USD)')" :value="$course ? $course->price_cents / 100 : 0"
                    min="0" max="999999" step="0.01" dir="ltr" required :hint="__('Enter 0 for a free course.')" />
                <x-academy.field name="ends_at" type="date" :label="__('Course end date')" :value="$course?->ends_at?->format('Y-m-d')" dir="ltr"
                    :hint="__('Filmmaking courses give students ATHEER and the Film Simulation until this date. Without a date, they get no tool access.')" />
                <label class="flex items-start gap-3 text-sm">
                    <input type="hidden" name="allow_self_signup" value="0">
                    <input type="checkbox" name="allow_self_signup" value="1" class="mt-1 size-4 rounded accent-signal" @checked(old('allow_self_signup', $course?->allow_self_signup))>
                    <span>
                        <span class="font-medium">{{ __('Let people register themselves') }}</span>
                        <span class="block text-dust">{{ __('They create an account on the course page. Every request still waits for your approval.') }}</span>
                    </span>
                </label>
            </div>
        </x-academy.panel>

        <button type="submit" class="scm-btn-primary w-full !py-3 text-base">{{ $course ? __('Save changes') : __('Create course') }}</button>
    </div>
</div>
