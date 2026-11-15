<?php

/*
| SAMPLE content for the hub's marketing home page, in English and Arabic.
| The marketing team replaces it from Administration → Home page content.
| Both languages must keep exactly the same keys.
*/

return [
    'en' => [
        'hero' => [
            'eyebrow' => 'School of Creative Media',
            'title' => 'Create. Learn.',
            'title_accent' => 'Get hired.',
            'text' => 'A media-first school for the next generation of filmmakers, audio engineers, digital media artists and game designers.',
        ],
        'stats' => [
            'items' => [
                ['value' => '92%', 'label' => 'Graduate employment rate'],
                ['value' => '38', 'label' => 'Industry partners'],
                ['value' => '4,128', 'label' => 'Students enrolled'],
                ['value' => '5', 'label' => 'Programs'],
            ],
        ],
        'programs' => [
            'eyebrow' => 'Programs',
            'title' => 'Five disciplines. One creative ecosystem.',
            'text' => 'Each program is run by working industry professionals, with real briefs and real clients from day one.',
            'items' => [
                ['name' => 'Film Production', 'desc' => 'Direction, cinematography, editing and documentary, on purpose-built sound stages.'],
                ['name' => 'Audio Engineering', 'desc' => 'Studio, live and post-production in treated tracking rooms and a mix suite.'],
                ['name' => 'Digital Media', 'desc' => 'Motion, visual effects, user experience and brand systems.'],
                ['name' => 'Game Design', 'desc' => 'Unity, Unreal, game art and narrative design, working on real titles.'],
                ['name' => 'E-Sports & Performance', 'desc' => 'Competitive play, broadcasting, team operations and performance coaching.'],
            ],
        ],
        'faculty' => [
            'eyebrow' => 'Faculty',
            'title' => 'Taught by people who are still in the industry.',
            'text' => 'Directors, mixers, designers and engineers who teach in the morning and work on productions in the afternoon.',
            'items' => [
                ['name' => 'Layla Habash', 'role' => 'Senior Lecturer · Sound Design', 'bio' => 'Foley and re-recording mixer with feature film and TV drama credits.'],
                ['name' => 'Ramzi Al-Ameen', 'role' => 'Programme Lead · Film', 'bio' => 'Director and cinematographer. Runs the first-year cinematography intensive.'],
                ['name' => 'Noor Khateeb', 'role' => 'Lecturer · Game Design', 'bio' => 'Game engineer. Teaches narrative systems and procedural generation.'],
                ['name' => 'Faisal Tarawneh', 'role' => 'Adjunct · Digital Media', 'bio' => 'Brand systems and motion designer for regional brands.'],
            ],
        ],
        'work' => [
            'eyebrow' => 'Student work',
            'title' => 'Look at what they made.',
            'text' => 'A slice of recent graduate work across the programs.',
            'items' => [
                ['title' => 'Tabaqat', 'by' => 'Salma Odeh', 'kind' => 'Short film · 14 min'],
                ['title' => 'Ghost Frequencies', 'by' => 'Yousef Marar', 'kind' => 'Album · 9 tracks'],
                ['title' => 'Cardamom', 'by' => 'Hala Saadeh', 'kind' => 'Brand system'],
                ['title' => 'Sahel/Sahel', 'by' => 'Eyad Hammad', 'kind' => 'Playable demo'],
            ],
        ],
        'quote' => [
            'eyebrow' => 'Alumni',
            'text' => 'I came in not knowing how to hold a camera. Two years later I was on set as second assistant camera on a feature shooting in Wadi Rum. The school treated us like working professionals from week one.',
            'name' => 'Karim Al-Sayed',
            'role' => 'Class of 2022 · Film Production',
        ],
        'faq' => [
            'eyebrow' => 'Questions',
            'title' => 'Things people ask before they apply.',
            'items' => [
                ['q' => 'Do I need a portfolio to apply?', 'a' => 'For Film Production, Digital Media and Game Design we ask for 3–5 pieces. Other programs only need a short statement of intent.'],
                ['q' => 'Are scholarships available?', 'a' => 'Yes. Merit and need-based scholarships are available. Contact admissions for the current terms.'],
                ['q' => 'What does the LMS do for current students?', 'a' => 'One sign-in for courses, assignments, grades, class sessions and messages from your instructors.'],
                ['q' => 'Can I take a short course without being a full-time student?', 'a' => 'Yes. Short courses are open to everyone and run separately from the degree programs.'],
            ],
        ],
        'cta' => [
            'title' => 'Build a real reel. Right here.',
            'text' => 'Applications are open. Talk to admissions or start with a short course.',
            'button' => 'Browse short courses',
        ],
    ],

    'ar' => [
        'hero' => [
            'eyebrow' => 'كلية الإعلام الإبداعي',
            'title' => 'ابتكر. تعلّم.',
            'title_accent' => 'واحصل على وظيفة.',
            'text' => 'كلية تضع الإعلام أولًا، للجيل القادم من صنّاع الأفلام ومهندسي الصوت وفنّاني الميديا الرقمية ومصمّمي الألعاب.',
        ],
        'stats' => [
            'items' => [
                ['value' => '92%', 'label' => 'نسبة توظيف الخرّيجين'],
                ['value' => '38', 'label' => 'الشركاء في الصناعة'],
                ['value' => '4,128', 'label' => 'الطلبة المسجّلون'],
                ['value' => '5', 'label' => 'البرامج'],
            ],
        ],
        'programs' => [
            'eyebrow' => 'البرامج',
            'title' => 'خمسة تخصّصات. منظومة إبداعية واحدة.',
            'text' => 'يقود كل برنامج مختصّون يعملون في الصناعة، بمشاريع حقيقية وعملاء حقيقيين منذ اليوم الأول.',
            'items' => [
                ['name' => 'الإنتاج السينمائي', 'desc' => 'الإخراج والتصوير والمونتاج والوثائقي، في استوديوهات تصوير مخصّصة.'],
                ['name' => 'هندسة الصوت', 'desc' => 'الاستوديو والعروض الحيّة وما بعد الإنتاج، في غرف تسجيل معالَجة واستوديو مكساج.'],
                ['name' => 'الميديا الرقمية', 'desc' => 'الموشن والمؤثرات البصرية وتجربة المستخدم وأنظمة الهوية.'],
                ['name' => 'تصميم الألعاب', 'desc' => 'Unity وUnreal وفنون الألعاب والتصميم السردي، بالعمل على ألعاب حقيقية.'],
                ['name' => 'الرياضات الإلكترونية والأداء', 'desc' => 'اللعب التنافسي والبث وإدارة الفِرق وتدريب الأداء.'],
            ],
        ],
        'faculty' => [
            'eyebrow' => 'الكادر التدريسي',
            'title' => 'يدرّسك من لا يزال في الميدان.',
            'text' => 'مخرجون ومهندسو مكساج ومصمّمون ومهندسون يدرّسون صباحًا ويعملون في الإنتاج عصرًا.',
            'items' => [
                ['name' => 'ليلى حبش', 'role' => 'محاضِرة رئيسية · تصميم الصوت', 'bio' => 'مختصّة فولي ومكساج، لها أعمال في أفلام طويلة ودراما تلفزيونية.'],
                ['name' => 'رمزي الأمين', 'role' => 'مدير برنامج · السينما', 'bio' => 'مخرج ومدير تصوير. يقود مكثّف التصوير للسنة الأولى.'],
                ['name' => 'نور خطيب', 'role' => 'محاضِرة · تصميم الألعاب', 'bio' => 'مهندسة ألعاب. تدرّس الأنظمة السردية والتوليد الإجرائي.'],
                ['name' => 'فيصل طراونة', 'role' => 'محاضِر مساعد · الميديا الرقمية', 'bio' => 'مصمّم أنظمة هوية وموشن لعلامات تجارية في المنطقة.'],
            ],
        ],
        'work' => [
            'eyebrow' => 'أعمال الطلبة',
            'title' => 'انظر إلى ما صنعوه.',
            'text' => 'لمحة من أعمال الخرّيجين الأخيرة في مختلف البرامج.',
            'items' => [
                ['title' => 'طبقات', 'by' => 'سلمى عودة', 'kind' => 'فيلم قصير · 14 دقيقة'],
                ['title' => 'ترددات شبحيّة', 'by' => 'يوسف مرار', 'kind' => 'ألبوم · 9 مقطوعات'],
                ['title' => 'هيل', 'by' => 'هلا سعادة', 'kind' => 'نظام هوية'],
                ['title' => 'ساحل/ساحل', 'by' => 'إياد حمّاد', 'kind' => 'عرض قابل للعب'],
            ],
        ],
        'quote' => [
            'eyebrow' => 'الخرّيجون',
            'text' => 'دخلت ولم أكن أعرف كيف أمسك الكاميرا. بعد سنتين كنت في موقع التصوير مساعد كاميرا ثانيًا في فيلم طويل يُصوَّر في وادي رم. عاملتنا الكلية كمحترفين منذ الأسبوع الأول.',
            'name' => 'كريم السيّد',
            'role' => 'دفعة 2022 · الإنتاج السينمائي',
        ],
        'faq' => [
            'eyebrow' => 'الأسئلة الشائعة',
            'title' => 'ما يسأله الناس قبل أن يقدّموا.',
            'items' => [
                ['q' => 'هل أحتاج ملف أعمال للتقديم؟', 'a' => 'لبرامج الإنتاج السينمائي والميديا الرقمية وتصميم الألعاب نطلب 3 إلى 5 أعمال. البرامج الأخرى تكفيها رسالة نوايا قصيرة.'],
                ['q' => 'هل المنح متاحة؟', 'a' => 'نعم. تتوفّر منح على أساس الاستحقاق والحاجة. تواصل مع القبول لمعرفة الشروط الحالية.'],
                ['q' => 'ما الذي تقدّمه منصة التعلّم للطلبة الحاليين؟', 'a' => 'دخول واحد إلى المواد والواجبات والعلامات والمحاضرات ورسائل المحاضرين.'],
                ['q' => 'هل أستطيع أخذ دورة قصيرة دون أن أكون طالبًا متفرّغًا؟', 'a' => 'نعم. الدورات القصيرة مفتوحة للجميع وتُدار بشكل مستقل عن برامج الدرجات.'],
            ],
        ],
        'cta' => [
            'title' => 'اصنع أعمالًا حقيقية. هنا تمامًا.',
            'text' => 'باب التقديم مفتوح. تحدّث مع القبول أو ابدأ بدورة قصيرة.',
            'button' => 'تصفّح الدورات القصيرة',
        ],
    ],

    // Image slots (same for both languages). Empty until marketing uploads them.
    'images' => [
        'faculty.items.0', 'faculty.items.1', 'faculty.items.2', 'faculty.items.3',
        'work.items.0', 'work.items.1', 'work.items.2', 'work.items.3',
        'quote',
    ],
];
