<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Landing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Editing the marketing home page: every text in both languages, plus images.
 */
class LandingController extends Controller
{
    private const DISK = 'local';

    private const FOLDER = 'landing';

    public function edit(): View
    {
        Gate::authorize('manage-site');

        $defaults = Landing::defaults();
        $saved = Landing::saved();

        // Group fields by section ("faq.items.0.q" → section "faq").
        $sections = [];
        foreach (Landing::fields() as $field) {
            $sections[Str::before($field, '.')][] = $field;
        }

        return view('admin.landing', [
            'sections' => $sections,
            'defaults' => ['en' => Arr::dot($defaults['en']), 'ar' => Arr::dot($defaults['ar'])],
            'saved' => $saved,
            'imageSlots' => Landing::imageSlots(),
            'images' => Landing::images(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-site');

        $request->validate([
            'text' => ['array'],
            'text.en' => ['array'],
            'text.ar' => ['array'],
            'text.*.*' => ['nullable', 'string', 'max:2000'],
            'images' => ['array'],
            'images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $saved = Landing::saved();
        $fields = Landing::fields();

        // Only known fields are stored. The form posts keys with "." as "__".
        foreach (['en', 'ar'] as $locale) {
            $saved[$locale] = [];
            foreach ((array) $request->input("text.$locale", []) as $posted => $value) {
                $field = str_replace('__', '.', (string) $posted);
                if (in_array($field, $fields, true) && is_string($value) && trim($value) !== '') {
                    $saved[$locale][$field] = trim($value);
                }
            }
        }

        foreach ((array) $request->file('images', []) as $posted => $file) {
            $slot = str_replace('__', '.', (string) $posted);
            if ($file && in_array($slot, Landing::imageSlots(), true)) {
                if ($old = $saved['images'][$slot] ?? null) {
                    Storage::disk(self::DISK)->delete(self::FOLDER.'/'.$old);
                }
                // A random name: the uploaded file name is never trusted.
                $name = Str::random(40).'.'.$file->extension();
                $file->storeAs(self::FOLDER, $name, self::DISK);
                $saved['images'][$slot] = $name;
            }
        }

        DB::table('site_content')->updateOrInsert(
            ['key' => Landing::KEY],
            ['data' => json_encode($saved, JSON_UNESCAPED_UNICODE), 'updated_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()],
        );

        return back()->with('success', __('Home page content saved.'));
    }

    /**
     * Public: serves an uploaded home page image.
     */
    public function media(string $file): StreamedResponse
    {
        abort_unless(in_array($file, Landing::saved()['images'] ?? [], true), 404);

        return Storage::disk(self::DISK)->response(self::FOLDER.'/'.$file, null, ['Cache-Control' => 'public, max-age=86400']);
    }
}
