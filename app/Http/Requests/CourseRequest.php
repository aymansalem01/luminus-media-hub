<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    /**
     * Authorization is handled by the controller against CoursePolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', Rule::in(array_keys(Course::categories()))],
            'format' => ['required', Rule::in(array_keys(Course::formats()))],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'status' => ['required', Rule::in([Course::STATUS_DRAFT, Course::STATUS_PUBLISHED])],
            'ends_at' => ['nullable', 'date'],
            'allow_self_signup' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The validated attributes, mapped onto course columns.
     *
     * @return array<string, mixed>
     */
    public function courseAttributes(): array
    {
        $data = $this->validated();

        return [
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'],
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'category' => $data['category'],
            'format' => $data['format'],
            'price_cents' => (int) round((float) $data['price'] * 100),
            'status' => $data['status'],
            'ends_at' => $data['ends_at'] ?? null,
            'allow_self_signup' => (bool) ($data['allow_self_signup'] ?? false),
        ];
    }
}
