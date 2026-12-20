<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Model\Student;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

/**
 * A guardian sees only their own children. Before 6.14 every guardian endpoint took any
 * student or guardian id it was given, so one family could read another's records (B41).
 * Someone else's child answers 404, the same as an id that does not exist.
 */
trait OwnStudents
{
    protected function guardianId(Request $request): int
    {
        return (int) $request->user()->foreign_id;
    }

    protected function ownStudent(Request $request, mixed $studentId): Student
    {
        $student = is_numeric($studentId)
            ? Student::query()->where('guardian_id', $this->guardianId($request))->find((int) $studentId)
            : null;

        if (! $student) {
            throw new HttpResponseException(response()->json(['message' => 'Student not found.'], 404));
        }

        return $student;
    }
}
