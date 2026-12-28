<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PerformanceRulesInput', required: ['student_weights', 'subject_weights', 'teacher_weights', 'employee_weights', 'bands', 'subjects', 'attendance'])]
class PerformanceRulesInput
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
}
