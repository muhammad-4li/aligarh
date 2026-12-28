<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** The weights and limits the reports are made with. */
#[OA\Schema(component: 'PerformanceRules', required: ['student_weights', 'subject_weights', 'teacher_weights', 'employee_weights', 'bands', 'subjects', 'attendance', 'pass_mark'])]
class PerformanceRules
{
    #[OA\Property]
    public StudentWeights $student_weights;

    #[OA\Property]
    public SubjectWeights $subject_weights;

    #[OA\Property]
    public TeacherWeights $teacher_weights;

    #[OA\Property]
    public EmployeeWeights $employee_weights;

    #[OA\Property]
    public PerformanceBandLimits $bands;

    #[OA\Property]
    public SubjectLimits $subjects;

    #[OA\Property]
    public AttendanceLimits $attendance;

    #[OA\Schema(description: 'Used when the exam grades do not cover a percentage')]
    public int $pass_mark;
}
