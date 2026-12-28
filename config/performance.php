<?php

/*
 * How the performance reports work out scores (D38). These are the defaults; a school's own values are
 * kept in tenant_settings under "performance" and read through App\Services\Performance\PerformanceSettings.
 */
return [

    // What makes up a student's score, in percent. A part with no data is left out and the rest re-weighted.
    'student_weights' => ['exams' => 50, 'quizzes' => 20, 'attendance' => 15, 'reviews' => 15],

    // What makes up a student's score in one subject.
    'subject_weights' => ['exams' => 70, 'quizzes' => 30],

    // The lowest score of each band; anything lower is "Needs support".
    'bands' => ['excellent' => 85, 'good' => 70, 'satisfactory' => 55],

    // A subject is strong from `strong`. Below that, it needs work when it is under `weak`, this many points
    // under the class average, or down this many points since the exam before.
    'subjects' => ['strong' => 75, 'weak' => 50, 'below_class' => 15, 'drop' => 15],

    // Attendance in percent of the days marked.
    'attendance' => ['good' => 95, 'low' => 80],

    // Used for pass rates only when the school's exam grades do not cover a percentage.
    'pass_mark' => 40,

];
