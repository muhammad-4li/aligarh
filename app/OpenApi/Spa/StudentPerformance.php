<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentPerformance', required: ['student', 'listed', 'score', 'band', 'parts', 'subjects', 'exams', 'quizzes', 'attendance', 'reviews', 'remarks'])]
class StudentPerformance
{
    #[OA\Property]
    public PerformanceStudent $student;

    #[OA\Schema(description: 'On the class list in the period')]
    public bool $listed;

    #[OA\Schema(description: 'Null without any exam or quiz marks')]
    public ?int $score;

    #[OA\Schema(enum: ['excellent', 'good', 'satisfactory', 'needs_support', null])]
    public ?string $band;

    #[OA\Property]
    public PerformanceParts $parts;

    #[OA\Schema\Items(ref: SubjectPerformance::class)]
    public array $subjects;

    #[OA\Schema\Items(ref: ExamPerformance::class)]
    public array $exams;

    #[OA\Property]
    public QuizTotals $quizzes;

    #[OA\Property]
    public ?StudentAttendanceTotals $attendance;

    #[OA\Property]
    public ?ReviewAverages $reviews;

    #[OA\Property]
    public PerformanceRemarks $remarks;
}
