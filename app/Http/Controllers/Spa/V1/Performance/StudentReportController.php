<?php

namespace App\Http\Controllers\Spa\V1\Performance;

use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Subject;
use App\OpenApi\Spa\AttendanceAnalysisResponse;
use App\OpenApi\Spa\AttentionReportResponse;
use App\OpenApi\Spa\ClassReportResponse;
use App\OpenApi\Spa\ClassStudentsReportResponse;
use App\OpenApi\Spa\StudentPerformanceReportResponse;
use App\OpenApi\Spa\SubjectReportResponse;
use App\Services\Performance\Period;
use App\Services\Performance\StudentReports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/**
 * The student performance reports (D38), for the academic session the user works in. Figures are worked out
 * on every request, so they are never out of date. `from` and `to` narrow the period.
 *
 * StudentReports is asked for in each method, not in a constructor: controllers are built before the request's
 * school is known, and the reports read the school's own rules and grades when they are made.
 */
class StudentReportController extends Controller
{
    #[OA\Operation\Get(path: '/performance/students/{id}', operationId: 'studentPerformance', summary: "One student's performance report", tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentPerformanceReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'The student was not in a class in this session')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function student(StudentReports $reports, Request $request, int $id): JsonResponse
    {
        $report = $reports->student(Period::fromRequest($request), $id);
        abort_if($report === null, 404, 'This student was not in a class in the academic session you are working in.');

        return response()->json(['data' => $report]);
    }

    #[OA\Operation\Get(path: '/performance/classes/{id}', operationId: 'classPerformance', summary: "A class's performance: subjects, bands and every student", tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No class with this id')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function classOverview(StudentReports $reports, Request $request, int $id): JsonResponse
    {
        $class = $this->class($id);

        return response()->json(['data' => $class + $reports->classOverview(Period::fromRequest($request), $id, $this->section($request, $id))]);
    }

    #[OA\Operation\Get(path: '/performance/classes/{id}/students', operationId: 'classStudentsPerformance', summary: "Every student's report of a class, for printing", tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassStudentsReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No class with this id')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function classStudents(StudentReports $reports, Request $request, int $id): JsonResponse
    {
        $class = $this->class($id);

        return response()->json(['data' => $class + $reports->classStudents(Period::fromRequest($request), $id, $this->section($request, $id))]);
    }

    #[OA\Operation\Get(path: '/performance/classes/{id}/subjects/{subject}', operationId: 'subjectPerformance', summary: 'One subject in a class, exam by exam and student by student', tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Path(name: 'subject', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SubjectReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such class, or the subject is not one of its subjects')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function subject(StudentReports $reports, Request $request, int $id, int $subject): JsonResponse
    {
        $class = $this->class($id);
        $subject = Subject::query()->where('class_id', $id)->findOrFail($subject, ['id', 'name']);

        return response()->json(['data' => $class + ['subject' => ['id' => $subject->id, 'name' => $subject->name]]
            + $reports->subject(Period::fromRequest($request), $id, $subject->id, $this->section($request, $id))]);
    }

    #[OA\Operation\Get(path: '/performance/attention', operationId: 'studentsNeedingAttention', summary: 'Students who need help, most urgent first, with the reasons', tags: ['Performance'])]
    #[OA\Parameter\Query(name: 'class_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttentionReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function attention(StudentReports $reports, Request $request): JsonResponse
    {
        return response()->json(['data' => $reports->attention(Period::fromRequest($request), $this->optionalClass($request))]);
    }

    #[OA\Operation\Get(path: '/performance/attendance', operationId: 'attendanceAnalysis', summary: 'Student attendance by class, month and weekday, and who misses most', tags: ['Performance'])]
    #[OA\Parameter\Query(name: 'class_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceAnalysisResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function attendance(StudentReports $reports, Request $request): JsonResponse
    {
        return response()->json(['data' => $reports->attendance(Period::fromRequest($request), $this->optionalClass($request))]);
    }

    private function class(int $id): array
    {
        return ['class' => Classe::query()->findOrFail($id, ['id', 'name'])->only(['id', 'name'])];
    }

    private function section(Request $request, int $classId): ?int
    {
        $data = $request->validate(['section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('class_id', $classId)]]);

        return isset($data['section_id']) ? (int) $data['section_id'] : null;
    }

    private function optionalClass(Request $request): ?int
    {
        $data = $request->validate(['class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')]]);

        return isset($data['class_id']) ? (int) $data['class_id'] : null;
    }
}
