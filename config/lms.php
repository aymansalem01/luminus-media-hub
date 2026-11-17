<?php

return [

    /*
    | Qualification levels a program can lead to. Add a level here and it
    | appears in the program form, the program list and the CSV imports.
    | The short form (e.g. "BA") is what a CSV may use after a program name.
    */
    'qualifications' => [
        'ba' => ['en' => 'Bachelor (BA)', 'ar' => 'بكالوريوس', 'short' => 'BA'],
        'diploma_2' => ['en' => 'Diploma (2 years)', 'ar' => 'دبلوم (سنتان)', 'short' => 'Diploma 2'],
        'diploma_1' => ['en' => 'Diploma (1 year)', 'ar' => 'دبلوم (سنة واحدة)', 'short' => 'Diploma 1'],
    ],

    /*
    | What kind of requirement a course is in the study plan. "aliases" are
    | the words a CSV may use in its course_type column.
    */
    'requirements' => [
        'university' => ['en' => 'University requirement', 'ar' => 'متطلب جامعة', 'aliases' => ['university', 'university requirement', 'university requisites', 'متطلب جامعة', 'متطلبات الجامعة']],
        // Shown as "College requirement"; the stored key stays "faculty".
        'faculty' => ['en' => 'College requirement', 'ar' => 'متطلب كلية', 'aliases' => ['college', 'college requirement', 'college requisites', 'faculty', 'faculty requirement', 'faculty requisites', 'core', 'sae_core', 'متطلب كلية', 'متطلبات الكلية']],
        'program' => ['en' => 'Program requirement', 'ar' => 'متطلب تخصص', 'aliases' => ['program', 'program requirement', 'stream', 'stream requisites', 'major', 'متطلب تخصص', 'متطلبات التخصص']],
    ],

];
