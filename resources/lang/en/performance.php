<?php

/*
 * The remarks the performance reports write by themselves (StudentRemarks and StaffRemarks in
 * App\Services\Performance).
 * They name subjects and figures, never "he" or "she".
 */
return [

    'and' => ':list and :last',

    'student' => [
        'strength' => [
            'overall' => 'Excellent overall result, with a score of :score.',
            'subjects' => 'Strong in :subjects.',
            'above_class' => 'Well above the class average in :subjects.',
            'exams_up' => 'The exam result rose from :before% to :now%.',
            'subject_up' => ':subject improved from :before% to :now%.',
            'attendance' => 'Attends very regularly (:percent%).',
            'reviews' => 'Teachers rate :points highly.',
        ],
        'concern' => [
            'overall' => 'The overall score of :score is low, and support is needed.',
            'exam_missed' => 'Missed the whole of :exams.',
            'subject_absent' => 'Did not sit :subjects in :exam.',
            'subject_low' => 'Weak in :subjects.',
            'subject_below_class' => ':subject is :points points below the class average.',
            'subject_drop' => ':subject fell from :before% to :now%.',
            'exams_down' => 'The exam result fell from :before% to :now%.',
            'attendance' => 'Attendance is only :percent%, with :days absent without leave.',
            'attendance_leave' => 'Attendance is only :percent%, mostly because of leave.',
            'quizzes_missed' => 'Missed :missed of :total quizzes.',
            'reviews' => 'Teachers rate :points low.',
        ],
        'suggestion' => [
            'overall' => 'Meet the parents and agree a plan for the next month.',
            'exam_missed' => 'Find out why the papers were missed, and arrange a make-up test if the school allows it.',
            'subject_low' => 'Arrange extra lessons in :subjects, starting with the basics.',
            'subject_drop' => 'Arrange extra practice in :subject and check again at the next quiz.',
            'subject_below_class' => 'Give short daily practice in :subject to catch up with the class.',
            'attendance' => 'Talk to the parents about regular attendance. Missed lessons need to be caught up.',
            'quizzes_missed' => 'Let the student take the missed quizzes, so gaps are found early.',
            'exam_practice' => 'Quizzes (:quizzes%) go better than exams (:exams%). Practise whole papers against the clock.',
            'quiz_practice' => 'Exams (:exams%) go better than quizzes (:quizzes%). Encourage steady revision between exams.',
            'participation' => 'Ask easy questions in class to build the confidence to take part.',
            'homework' => 'Ask the parents to check the homework diary every day.',
            'behaviour' => 'Agree clear rules for behaviour with the student and the parents.',
            'effort' => 'Set small weekly targets and praise every one that is met.',
            'punctuality' => 'Ask the parents to help the student arrive and hand in work on time.',
            'stretch' => 'Ready for harder work in :subjects: offer extra questions or a competition.',
            'keep_going' => 'Keep up the steady work and aim for the next band.',
        ],
        'days' => '{1} 1 day|[2,*] :count days',
        'days_none' => 'no day',
    ],

    // Teachers and employees (StaffRemarks).
    'staff' => [
        'strength' => [
            'overall' => 'Excellent overall, with a score of :score.',
            'appraisal' => 'Rated highly for :points.',
            'attendance' => 'Attends very regularly (:percent%).',
            'results_above' => ':subjects: well above the same class in other subjects.',
            'results_up' => ':subject improved from :before% to :now%.',
            'records' => 'Keeps the records complete: marks, quizzes and monthly ratings.',
        ],
        'concern' => [
            'overall' => 'The overall score of :score is low, and support is needed.',
            'appraisal' => 'Rated low for :points.',
            'appraisal_down' => 'The appraisal fell from :before to :now out of 5.',
            'attendance' => 'Attendance is only :percent%, with :days absent without leave.',
            'attendance_leave' => 'Attendance is only :percent%, mostly because of leave.',
            'results_below' => ':subjects: well below the same class in other subjects.',
            'results_down' => ':subject fell from :before% to :now%.',
            'marks' => 'Marks are not entered for :papers.',
            'reviews' => 'Monthly ratings are filled in for :done of :expected.',
            'quizzes' => 'No quiz yet in :subjects.',
        ],
        'suggestion' => [
            'overall' => 'Agree two or three clear goals and meet again in a month.',
            'appraisal_down' => 'Ask what has changed since the last appraisal, and what would help.',
            'appraise' => 'Add an appraisal, so the report has a full picture.',
            'attendance' => 'Talk about the reasons for the absences and agree what will change.',
            'results_below' => 'Visit a lesson in :subjects and plan the next unit together.',
            'results_down' => 'Go through the last papers in :subject to find which topics were weak.',
            'marks' => 'Ask for the missing marks before the results are printed.',
            'reviews' => 'Set a fixed day each month for rating the students.',
            'quizzes' => 'Plan a short quiz each month, so weak topics show before the exam.',
            'share' => 'Ask this teacher to share what works in :subjects with colleagues.',
            'teaching' => 'Pair with an experienced colleague and offer training in teaching methods.',
            'class_control' => 'Agree classroom rules and give support in the hardest classes.',
            'planning' => 'Look at the lesson plans together every week for a month.',
            'teamwork' => 'Give a shared task with a colleague and talk about how it went.',
            'punctuality' => 'Agree on the arrival time and look at it again after two weeks.',
            'quality' => 'Show what good work looks like and check it weekly for a month.',
            'responsibility' => 'Give clear tasks with dates, and follow up on them.',
            'conduct' => 'Speak in private about what is expected, and write down what was agreed.',
            'keep_going' => 'Keep up the steady work, and say thank you for it.',
        ],
        'days' => '{1} 1 day|[2,*] :count days',
        'days_none' => 'no day',
        'paper' => ':subject (:class) in :exam',
        'more' => ':list and :count more',
    ],

];
