export type Lang = "en" | "ar";

export const translations = {
  en: {
    // Nav
    dashboard:     "Dashboard",
    projects:      "Projects",
    signOut:       "Sign out",
    activeProject: "Active project",

    // Dashboard
    totalProjects: "Total Projects",
    active:        "Active",
    completed:     "Completed",
    inDevelopment: "In Development",
    newProject:    "New Project",
    noProjects:    "No projects yet. Hit 'New Project' to create one.",

    // New project modal
    newProjectTitle:  "NEW PROJECT",
    titleLabel:       "Title",
    loglineLabel:     "Logline",
    loglinePlaceholder: "One-sentence story premise…",
    genreLabel:       "Genre",
    shootDaysLabel:   "Shoot Days",
    statusLabel:      "Status",
    cancel:           "Cancel",
    create:           "Create Project",
    creating:         "Creating…",

    // Project status
    development:     "Development",
    preProduction:   "Pre-Production",
    production:      "Production",
    post:            "Post",
    completedStatus: "Completed",

    // Screenplay tabs
    titlePage: "Title Page",
    script:    "Script",
    cards:     "Cards",

    // Screenplay toolbar
    tabCycleHint: "Tab = cycle format · Enter = new element",
    import:       "Import",
    export:       "Export",
    saved:        "● Saved",
    saving:       "Saving…",
    unsaved:      "○ Unsaved",

    // Format types
    sceneHeading:   "Scene Heading",
    action:         "Action",
    character:      "Character",
    parenthetical:  "Parenthetical",
    dialogue:       "Dialogue",
    transition:     "Transition",

    // Right panel
    format:     "Format",
    note:       "Note",
    notePlaceholder: "Scene notes, ideas…",
    navigator:  "Navigator",
    noScenes:   "No scenes yet",

    // Cards
    addScene:   "Add Scene",
    acts:       "Acts",
    defineActs: "Define Acts",
    scenes:     "scenes",
    addAct:     "Add act",
    apply:      "Apply",
    clear:      "Clear",
    writeScenes: "Write scene headings in the Script tab to populate cards.",

    // Title page
    clickToEdit:  "Click any field to edit",
    writtenBy:    "Written by",
    authorName:   "Author's Name",
    copyrightPlaceholder: `Copyright (c) ${new Date().getFullYear()}`,
    draftInfo:    "Draft information",
    contactInfo:  "Contact information",

    // Auth
    email:        "Email",
    password:     "Password",
    signIn:       "Sign In",
    signingIn:    "Signing in…",
    noAccount:    "No account?",
    register:     "Register",
    createAccount: "Create Account",
    creatingAccount: "Creating account…",
    alreadyAccount: "Already have an account?",
    checkEmail:   "CHECK YOUR EMAIL",
    checkEmailMsg: "We sent a confirmation link to",
    clickToActivate: "Click it to activate your account.",
    backToLogin:  "Back to login →",

    // Project sidebar nav
    screenplay: "Screenplay",
    schedule:   "Schedule",
    budget:     "Budget",
    crew:       "Crew",
    characters: "Cast",
    shotList:   "Shot List",
    callSheets: "Call Sheets",
    scratchpad: "Free Writing",
    workspace:  "Workspace",
    productionLabel: "Production",
    director:   "Director",
    preferences: "Preferences",
    appearance: "Appearance",
    theme: "Theme",
    themeDark: "Dark",
    themeLight: "Light",
    language: "Language",
    aiSection: "AI (optional)",
    aiProvider: "Provider",
    aiApiKey: "API key",
    aiModel: "Model",
    aiBaseUrl: "Base URL",
    aiApiKeyPh: "Paste your API key",
    aiHint: "Used for AI Convert (prose → screenplay). Your key is stored only on this computer and never inside project files. Leave empty to disable AI.",
    aiSaved: "Saved",
    share:      "Share project",

    // License
    license:      "License",
    licTitle:     "ATHEER LICENSE",
    licFull:      "FULL · Licensed",
    licTrial:     "TRIAL",
    licLocked:    "TRIAL ENDED",
    licDaysLeft:  "days left",
    licLastDay:   "last day",
    licMachine:   "Machine ID",
    licKeyLabel:  "Activation key",
    licKeyPh:     "Paste your activation key",
    licActivate:  "Activate",
    licActivating:"Activating…",
    licActiveMsg: "ATHEER is unlocked on this device. Thank you!",
    licTrialMsg:  "You're using the trial. Activate to keep ATHEER after it ends.",
    licLockedMsg: "Your trial has ended. Enter an activation key to continue.",
    licErrInvalid:"That key isn't valid.",
    licErrMachine:"This key was issued for a different device.",
    licErrExpired:"That key has expired.",
    licImport:    "Import key file…",
    licCopy:      "Copy",
    licCopied:    "Copied",
    licEdition:   "Edition",
    licExpires:   "Expires",
    licNever:     "Never",
    licHint:      "Activation is fully offline. Send the Machine ID above to Marwan Yassen to receive a key for this device.",

    // Common
    cAdd: "Add", cEdit: "Edit", cDelete: "Delete", cRemove: "Remove", cSave: "Save", cSaving: "Saving…",
    cSearch: "Search…", cExport: "Export", cPrint: "Print", cAll: "All", cStatus: "Status",
    cName: "Name", cRole: "Role", cEmail: "Email", cPhone: "Phone", cNotes: "Notes", cLoading: "Loading…",
    cConfirmed: "Confirmed", cPending: "Pending", cDeclined: "Declined", cCancel: "Cancel",

    // Crew
    crAddMember: "Add Member", crAddCrew: "Add Crew Member", crDepartment: "Department",
    crEmergency: "Emergency contact", crEmergencyShort: "Emergency", crCustomRole: "Custom role",
    crNameEn: "Name (EN)", crNameAr: "Name (AR)", crPosition: "Position",
    crAgency: "Agency, deal terms…", crNoCrew: "No crew yet.", crNamePh: "Type the position",
    crCrew: "crew", crConfirmedCount: "confirmed", crPendingCount: "pending",

    // Cast / Characters
    caTitle: "Characters · Casting", caPrintAll: "Print All", caAddCharacter: "Add Character",
    caUncast: "Uncast", caOffer: "Offer Out",
    caUncastDash: "— uncast —", caUnassigned: "— unassigned —", caNewActor: "+ New actor…",
    caCharacters: "characters", caCastCount: "cast", caUncastCount: "uncast", caScenesWord: "scenes",
    caEmpty: "No characters yet. Write character cues in the Screenplay (they auto-fill here), or add one.",
    caCastingStatus: "Casting status", caPlayedBy: "Played by", caBio: "Bio / Character Arc",
    caBioPh: "Age, background, arc, casting notes for the casting director…",
    caScenesN: "Scenes", caNotTagged: "Not tagged in any scene yet.", caLooks: "Looks",
    caHeadshot: "Headshot", caChangeHeadshot: "Change headshot", caPosePh: "+ pose / lighting / wardrobe",
    caAddTitle: "ADD CHARACTER", caCharacterName: "Character name",
    caActorPrompt: "Actor's name:", caLookPrompt: "Label this look (e.g. Pose, Lighting, Wardrobe):",

    // Schedule
    scAddDay: "Add Shoot Day", scStripBoard: "Strip Board", scList: "List", scCalendar: "Calendar",
    scShooting: "Shooting", scChrono: "Chronological", scUnscheduled: "Unscheduled",
    scScenesWord: "scenes", scNoScenes: "No scenes — write scene headings in the Screenplay.",
    scAddShootDay: "Add shoot day", scNoDate: "No date", scNoDateSet: "No date set", scNoDays: "No shoot days yet.",
    scPicked: "picked — click a day to place it (or Unscheduled to remove).", scSceneWord: "Scene",
    scDay: "Day", scShootDays: "shoot days", scUnscheduledCount: "unscheduled",
    scAddDayTitle: "ADD SHOOT DAY", scEditDay: "EDIT DAY", scDate: "Date", scLocationName: "Location name",
    scAddress: "Address", scParking: "Parking", scGeneralCall: "General Call", scEstHours: "Est. Hours",
    scAddDayBtn: "Add Day", scDeleteDayConfirm: "Delete this shoot day? Its scenes go back to unscheduled.",

    // Shot list
    shAddShot: "Add Shot", shScenesNav: "Scenes", shAllScenes: "All Scenes", shShotsWord: "shots",
    shSearch: "Search shots…", shShotBtn: "Shot", shAddFirst: "+ Add the first shot for this scene",
    shNoScenes: "No scenes yet.",
    shColFrame: "Frame", shColSize: "Size", shColAngle: "Angle", shColLens: "Lens", shColMove: "Move",
    shColDesc: "Description", shColStatus: "Status",
    shPending: "pending", shApproved: "approved", shFilmed: "filmed",
    shAddTitle: "ADD SHOT", shEditTitle: "EDIT SHOT", shShotNum: "Shot #", shScene: "Scene",
    shSize: "Shot Size", shMovement: "Movement", shAngle: "Camera Angle",
    shCharacters: "Characters in shot", shNoChars: "No characters yet — tag them in Breakdown or add in Cast.",
    shComments: "Comments / Dialogue", shCommentsPh: "Dialogue line, director note, blocking…",

    // Storyboard
    storyboard: "Storyboard",
    sbAddFrame: "Add Frame", sbNoFrames: "No frames for this scene yet.",
    sbCaptionPh: "Caption / action…", sbLensPh: "Lens",
    sbAddImage: "Add image", sbFramesWord: "frames",
    sbDeleteConfirm: "Delete this frame?",

    // Budget
    bdStandard: "Standard (ATL / BTL)", bdIndie: "Indie (flat list)",
    bdTotalEst: "Total Estimated", bdTotalAct: "Total Actual", bdVariance: "Variance",
    bdATL: "Above the Line", bdBTL: "Below the Line",
    bdItem: "Item", bdCategory: "Category", bdEstimated: "Estimated", bdActual: "Actual",
    bdAddLine: "Add line", bdLineItem: "Line item…", bdNoLines: 'No lines yet — click "Add line".',
    bdLines: "lines", bdEstShort: "Est", bdActShort: "Act",
  },

  ar: {
    // Nav
    dashboard:     "لوحة التحكم",
    projects:      "المشاريع",
    signOut:       "تسجيل الخروج",
    activeProject: "المشروع الحالي",

    // Dashboard
    totalProjects: "إجمالي المشاريع",
    active:        "نشط",
    completed:     "مكتمل",
    inDevelopment: "قيد التطوير",
    newProject:    "مشروع جديد",
    noProjects:    "لا توجد مشاريع بعد. اضغط \"مشروع جديد\" للبدء.",

    // New project modal
    newProjectTitle:  "مشروع جديد",
    titleLabel:       "العنوان",
    loglineLabel:     "الفكرة",
    loglinePlaceholder: "جملة واحدة تلخص القصة…",
    genreLabel:       "النوع",
    shootDaysLabel:   "أيام التصوير",
    statusLabel:      "الحالة",
    cancel:           "إلغاء",
    create:           "إنشاء مشروع",
    creating:         "جارٍ الإنشاء…",

    // Project status
    development:     "تطوير",
    preProduction:   "ما قبل الإنتاج",
    production:      "إنتاج",
    post:            "ما بعد الإنتاج",
    completedStatus: "مكتمل",

    // Screenplay tabs
    titlePage: "صفحة العنوان",
    script:    "السيناريو",
    cards:     "البطاقات",

    // Screenplay toolbar
    tabCycleHint: "Tab = تغيير النوع · Enter = عنصر جديد",
    import:       "استيراد",
    export:       "تصدير",
    saved:        "● محفوظ",
    saving:       "جارٍ الحفظ…",
    unsaved:      "○ غير محفوظ",

    // Format types
    sceneHeading:   "رأس المشهد",
    action:         "حدث",
    character:      "شخصية",
    parenthetical:  "توضيح",
    dialogue:       "حوار",
    transition:     "انتقال",

    // Right panel
    format:     "تنسيق",
    note:       "ملاحظة",
    notePlaceholder: "ملاحظات المشهد، أفكار…",
    navigator:  "التنقل",
    noScenes:   "لا توجد مشاهد بعد",

    // Cards
    addScene:    "إضافة مشهد",
    acts:        "الفصول",
    defineActs:  "تحديد الفصول",
    scenes:      "مشاهد",
    addAct:      "إضافة فصل",
    apply:       "تطبيق",
    clear:       "مسح",
    writeScenes: "اكتب رؤوس المشاهد في تبويب السيناريو لملء البطاقات.",

    // Title page
    clickToEdit:  "انقر على أي حقل للتعديل",
    writtenBy:    "كتابة",
    authorName:   "اسم كاتب السيناريو",
    copyrightPlaceholder: `حقوق الطبعة محفوظة لـ ${new Date().getFullYear()}`,
    draftInfo:    "معلومات المسودة",
    contactInfo:  "معلومات التواصل",

    // Auth
    email:        "البريد الإلكتروني",
    password:     "كلمة المرور",
    signIn:       "تسجيل الدخول",
    signingIn:    "جارٍ الدخول…",
    noAccount:    "ليس لديك حساب؟",
    register:     "تسجيل",
    createAccount: "إنشاء حساب",
    creatingAccount: "جارٍ الإنشاء…",
    alreadyAccount: "لديك حساب بالفعل؟",
    checkEmail:   "تحقق من بريدك الإلكتروني",
    checkEmailMsg: "أرسلنا رابط تأكيد إلى",
    clickToActivate: "انقر عليه لتفعيل حسابك.",
    backToLogin:  "العودة لتسجيل الدخول →",

    // Project sidebar nav
    screenplay: "السيناريو",
    schedule:   "الجدول الزمني",
    budget:     "الميزانية",
    crew:       "الفريق",
    characters: "الممثلون",
    shotList:   "قائمة اللقطات",
    callSheets: "أوراق النداء",
    scratchpad: "الكتابة الحرة",
    workspace:  "مساحة العمل",
    productionLabel: "الإنتاج",
    director:   "مخرج",
    preferences: "التفضيلات",
    appearance: "المظهر",
    theme: "السمة",
    themeDark: "داكن",
    themeLight: "فاتح",
    language: "اللغة",
    aiSection: "الذكاء الاصطناعي (اختياري)",
    aiProvider: "المزوّد",
    aiApiKey: "مفتاح API",
    aiModel: "النموذج",
    aiBaseUrl: "عنوان الخادم",
    aiApiKeyPh: "الصق مفتاح API",
    aiHint: "يُستخدم لتحويل النص إلى سيناريو. يُحفظ المفتاح على هذا الجهاز فقط ولا يُخزَّن داخل ملفات المشروع. اتركه فارغاً لتعطيل الذكاء الاصطناعي.",
    aiSaved: "تم الحفظ",
    share:      "مشاركة المشروع",

    // License
    license:      "الترخيص",
    licTitle:     "ترخيص أثير",
    licFull:      "كامل · مُرخّص",
    licTrial:     "تجريبي",
    licLocked:    "انتهى التجريبي",
    licDaysLeft:  "أيام متبقية",
    licLastDay:   "آخر يوم",
    licMachine:   "معرّف الجهاز",
    licKeyLabel:  "مفتاح التفعيل",
    licKeyPh:     "الصق مفتاح التفعيل",
    licActivate:  "تفعيل",
    licActivating:"جارٍ التفعيل…",
    licActiveMsg: "أثير مُفعّل على هذا الجهاز. شكراً لك!",
    licTrialMsg:  "أنت تستخدم النسخة التجريبية. فعّل لمواصلة استخدام أثير بعد انتهائها.",
    licLockedMsg: "انتهت فترة التجربة. أدخل مفتاح التفعيل للمتابعة.",
    licErrInvalid:"هذا المفتاح غير صالح.",
    licErrMachine:"صدر هذا المفتاح لجهاز آخر.",
    licErrExpired:"انتهت صلاحية هذا المفتاح.",
    licImport:    "استيراد ملف المفتاح…",
    licCopy:      "نسخ",
    licCopied:    "تم النسخ",
    licEdition:   "الإصدار",
    licExpires:   "تنتهي في",
    licNever:     "بدون انتهاء",
    licHint:      "التفعيل يعمل دون اتصال. أرسل معرّف الجهاز أعلاه إلى مروان ياسين للحصول على مفتاح لهذا الجهاز.",

    // Common
    cAdd: "إضافة", cEdit: "تعديل", cDelete: "حذف", cRemove: "إزالة", cSave: "حفظ", cSaving: "جارٍ الحفظ…",
    cSearch: "بحث…", cExport: "تصدير", cPrint: "طباعة", cAll: "الكل", cStatus: "الحالة",
    cName: "الاسم", cRole: "الدور", cEmail: "البريد", cPhone: "الهاتف", cNotes: "ملاحظات", cLoading: "جارٍ التحميل…",
    cConfirmed: "مؤكد", cPending: "قيد الانتظار", cDeclined: "مرفوض", cCancel: "إلغاء",

    // Crew
    crAddMember: "إضافة عضو", crAddCrew: "إضافة عضو فريق", crDepartment: "القسم",
    crEmergency: "جهة اتصال للطوارئ", crEmergencyShort: "طوارئ", crCustomRole: "دور مخصص",
    crNameEn: "الاسم (إنجليزي)", crNameAr: "الاسم (عربي)", crPosition: "المنصب",
    crAgency: "الوكالة، شروط الاتفاق…", crNoCrew: "لا يوجد فريق بعد.", crNamePh: "اكتب المنصب",
    crCrew: "فريق", crConfirmedCount: "مؤكد", crPendingCount: "قيد الانتظار",

    // Cast / Characters
    caTitle: "الشخصيات · التمثيل", caPrintAll: "طباعة الكل", caAddCharacter: "إضافة شخصية",
    caUncast: "غير مُسند", caOffer: "عرض مُرسل",
    caUncastDash: "— غير مُسند —", caUnassigned: "— غير مُسند —", caNewActor: "+ ممثل جديد…",
    caCharacters: "شخصيات", caCastCount: "مُسند", caUncastCount: "غير مُسند", caScenesWord: "مشاهد",
    caEmpty: "لا توجد شخصيات بعد. اكتب أسماء الشخصيات في السيناريو (تظهر هنا تلقائياً) أو أضف واحدة.",
    caCastingStatus: "حالة الإسناد", caPlayedBy: "يؤديها", caBio: "نبذة / تطوّر الشخصية",
    caBioPh: "العمر، الخلفية، التطور، ملاحظات لمدير التمثيل…",
    caScenesN: "المشاهد", caNotTagged: "لم تُوسم في أي مشهد بعد.", caLooks: "الإطلالات",
    caHeadshot: "صورة", caChangeHeadshot: "تغيير الصورة", caPosePh: "+ وضعية / إضاءة / أزياء",
    caAddTitle: "إضافة شخصية", caCharacterName: "اسم الشخصية",
    caActorPrompt: "اسم الممثل:", caLookPrompt: "سمِّ هذه الإطلالة (مثل: وضعية، إضاءة، أزياء):",

    // Schedule
    scAddDay: "إضافة يوم تصوير", scStripBoard: "لوحة الشرائح", scList: "قائمة", scCalendar: "تقويم",
    scShooting: "ترتيب التصوير", scChrono: "ترتيب القصة", scUnscheduled: "غير مجدول",
    scScenesWord: "مشاهد", scNoScenes: "لا مشاهد — اكتب عناوين المشاهد في السيناريو.",
    scAddShootDay: "إضافة يوم تصوير", scNoDate: "بلا تاريخ", scNoDateSet: "لم يُحدد تاريخ", scNoDays: "لا أيام تصوير بعد.",
    scPicked: "محدد — انقر على يوم لوضعه (أو غير مجدول لإزالته).", scSceneWord: "المشهد",
    scDay: "يوم", scShootDays: "أيام تصوير", scUnscheduledCount: "غير مجدول",
    scAddDayTitle: "إضافة يوم تصوير", scEditDay: "تعديل اليوم", scDate: "التاريخ", scLocationName: "اسم الموقع",
    scAddress: "العنوان", scParking: "موقف السيارات", scGeneralCall: "وقت الحضور العام", scEstHours: "الساعات المقدرة",
    scAddDayBtn: "إضافة يوم", scDeleteDayConfirm: "حذف يوم التصوير؟ ستعود مشاهده إلى غير المجدولة.",

    // Shot list
    shAddShot: "إضافة لقطة", shScenesNav: "المشاهد", shAllScenes: "كل المشاهد", shShotsWord: "لقطات",
    shSearch: "ابحث في اللقطات…", shShotBtn: "لقطة", shAddFirst: "+ أضف أول لقطة لهذا المشهد",
    shNoScenes: "لا مشاهد بعد.",
    shColFrame: "الإطار", shColSize: "الحجم", shColAngle: "الزاوية", shColLens: "العدسة", shColMove: "الحركة",
    shColDesc: "الوصف", shColStatus: "الحالة",
    shPending: "قيد الانتظار", shApproved: "معتمد", shFilmed: "مصوّر",
    shAddTitle: "إضافة لقطة", shEditTitle: "تعديل لقطة", shShotNum: "رقم اللقطة", shScene: "المشهد",
    shSize: "حجم اللقطة", shMovement: "الحركة", shAngle: "زاوية الكاميرا",
    shCharacters: "الشخصيات في اللقطة", shNoChars: "لا شخصيات بعد — وسّمها في التحليل أو أضفها في التمثيل.",
    shComments: "تعليقات / حوار", shCommentsPh: "سطر حوار، ملاحظة المخرج، حركة الممثلين…",

    // Budget
    // Storyboard
    storyboard: "ستوري بورد",
    sbAddFrame: "إضافة إطار", sbNoFrames: "لا توجد إطارات لهذا المشهد بعد.",
    sbCaptionPh: "الوصف / الحدث…", sbLensPh: "العدسة",
    sbAddImage: "إضافة صورة", sbFramesWord: "إطار",
    sbDeleteConfirm: "حذف هذا الإطار؟",

    bdStandard: "قياسي (فوق/تحت الخط)", bdIndie: "مستقل (قائمة بسيطة)",
    bdTotalEst: "إجمالي التقديري", bdTotalAct: "إجمالي الفعلي", bdVariance: "الفرق",
    bdATL: "فوق الخط", bdBTL: "تحت الخط",
    bdItem: "البند", bdCategory: "الفئة", bdEstimated: "تقديري", bdActual: "فعلي",
    bdAddLine: "إضافة بند", bdLineItem: "بند…", bdNoLines: "لا بنود بعد — اضغط \"إضافة بند\".",
    bdLines: "بنود", bdEstShort: "تقديري", bdActShort: "فعلي",
  },
} as const;

export type TranslationKey = keyof typeof translations.en;
