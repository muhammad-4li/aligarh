<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/**
 * Dashboard figures for the user's academic session. Monthly arrays follow `months`.
 * A part is null when the user's role does not include it.
 */
#[OA\Schema(component: 'Dashboard', required: ['date', 'months', 'counts', 'attendance_today', 'attendance_trend', 'fees', 'expenses', 'notices'])]
class Dashboard
{
    #[OA\Schema(format: 'date')]
    public string $date;

    /** Months of the session, "YYYY-MM". */
    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'), example: ['2025-04', '2025-05'])]
    public array $months;

    #[OA\Schema(type: ['object', 'null'], properties: [
        new OA\Property(property: 'students', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'student_capacity', schema: new OA\Schema(type: ['integer', 'null'])),
        new OA\Property(property: 'teachers', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'employees', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'guardians', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'classes', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'users', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'books', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'items', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'vendors', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'vouchers', schema: new OA\Schema(type: 'integer')),
    ])]
    public ?object $counts;

    #[OA\Schema(type: ['object', 'null'], properties: [
        new OA\Property(property: 'students', schema: new OA\Schema(ref: AttendanceDay::class)),
        new OA\Property(property: 'teachers', schema: new OA\Schema(ref: AttendanceDay::class)),
        new OA\Property(property: 'employees', schema: new OA\Schema(ref: AttendanceDay::class)),
    ])]
    public ?object $attendance_today;

    /** Percentage present of marked attendance, per month (null: nothing marked). */
    #[OA\Schema(type: ['object', 'null'], properties: [
        new OA\Property(property: 'students', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: ['number', 'null']))),
        new OA\Property(property: 'teachers', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: ['number', 'null']))),
        new OA\Property(property: 'employees', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: ['number', 'null']))),
    ])]
    public ?object $attendance_trend;

    #[OA\Schema(type: ['object', 'null'], properties: [
        new OA\Property(property: 'collected', schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: Money::class), description: 'By month the money came in')),
        new OA\Property(property: 'billed', schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: Money::class), description: 'By invoice month, after discount, without arrears')),
        new OA\Property(property: 'collected_today', schema: new OA\Schema(ref: Money::class)),
        new OA\Property(property: 'collected_in_session', schema: new OA\Schema(ref: Money::class)),
        new OA\Property(property: 'outstanding', schema: new OA\Schema(ref: Money::class, description: 'Still owed on each active student\'s latest invoice')),
    ])]
    public ?object $fees;

    #[OA\Schema(type: ['object', 'null'], properties: [
        new OA\Property(property: 'by_type', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'type', schema: new OA\Schema(type: 'string', example: 'Salary')),
            new OA\Property(property: 'amounts', schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: Money::class))),
            new OA\Property(property: 'total', schema: new OA\Schema(ref: Money::class)),
        ]))),
        new OA\Property(property: 'total', schema: new OA\Schema(ref: Money::class)),
    ])]
    public ?object $expenses;

    #[OA\Schema(type: ['array', 'null'], items: new OA\Schema(ref: Notice::class))]
    public ?array $notices;
}
