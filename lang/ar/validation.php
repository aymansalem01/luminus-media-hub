<?php

/*
 * Arabic validation messages for the rules this application uses.
 * Anything missing here falls back to Laravel's English messages.
 */
return [
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'current_password' => 'كلمة المرور غير صحيحة.',
    'email' => 'يجب أن يكون :attribute عنوان بريد إلكتروني صحيحًا.',
    'exists' => 'قيمة :attribute المختارة غير موجودة.',
    'file' => 'يجب أن يكون :attribute ملفًا.',
    'in' => 'قيمة :attribute غير صالحة.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'lowercase' => 'يجب أن يكون :attribute بأحرف صغيرة.',
    'max' => [
        'file' => 'يجب ألا يتجاوز حجم :attribute :max كيلوبايت.',
        'numeric' => 'يجب ألا تتجاوز قيمة :attribute :max.',
        'string' => 'يجب ألا يتجاوز طول :attribute :max حرفًا.',
    ],
    'mimes' => 'يجب أن يكون :attribute ملفًا من نوع: :values.',
    'min' => [
        'numeric' => 'يجب ألا تقل قيمة :attribute عن :min.',
        'string' => 'يجب ألا يقل طول :attribute عن :min أحرف.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'password' => [
        'letters' => 'يجب أن تحتوي :attribute على حرف واحد على الأقل.',
        'mixed' => 'يجب أن تحتوي :attribute على حرف كبير وحرف صغير على الأقل.',
        'numbers' => 'يجب أن تحتوي :attribute على رقم واحد على الأقل.',
        'symbols' => 'يجب أن تحتوي :attribute على رمز واحد على الأقل.',
        'uncompromised' => 'ظهرت :attribute هذه في تسريب بيانات. اختر :attribute مختلفة.',
    ],
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصًا.',
    'unique' => ':attribute مستخدم من قبل.',
    'url' => 'يجب أن يكون :attribute رابطًا صحيحًا يبدأ بـ https://.',
    'required_with' => 'حقل :attribute مطلوب عند إدخال :values.',
    'date_format' => 'صيغة :attribute غير صحيحة.',
    'array' => 'قيمة :attribute غير صالحة.',

    'attributes' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'title_ar' => 'العنوان بالعربية',
        'title_en' => 'العنوان بالإنجليزية',
        'description_ar' => 'الوصف بالعربية',
        'description_en' => 'الوصف بالإنجليزية',
        'content_ar' => 'نص الدرس بالعربية',
        'content_en' => 'نص الدرس بالإنجليزية',
        'category' => 'التخصص',
        'format' => 'النمط',
        'price' => 'الرسوم',
        'status' => 'الحالة',
        'attachment' => 'المرفق',
        'course_id' => 'الدورة',
        'direction' => 'الاتجاه',
        'code' => 'الرمز',
        'meeting_url' => 'رابط الاجتماع',
        'session_starts_at' => 'التاريخ والوقت',
        'session_duration_minutes' => 'المدة',
        'links.*.label' => 'اسم الرابط',
        'links.*.url' => 'الرابط',
        'recovery_code' => 'رمز الاسترداد',
    ],
];
