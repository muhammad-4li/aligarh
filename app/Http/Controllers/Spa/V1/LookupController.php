<?php

namespace App\Http\Controllers\Spa\V1;

use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Guardian;
use App\Model\Teacher;
use App\OpenApi\Spa\GuardianOptionsResponse;
use App\OpenApi\Spa\ClassOptionsResponse;
use Illuminate\Http\JsonResponse;
use OpenApi\Spec as OA;

/** Short option lists that many screens need (filters, forms). Any signed-in staff user may read them. */
class LookupController extends Controller
{
    #[OA\Operation\Get(path: '/lookups/classes', operationId: 'classOptions', summary: 'Classes with their sections, in class order', tags: ['Lookups'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassOptionsResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function classes(): JsonResponse
    {
        $classes = Classe::query()
            ->with(['Section' => fn ($query) => $query->select('id', 'class_id', 'name', 'nick_name')->orderBy('name')])
            ->orderBy('numeric_name')
            ->orderBy('name')
            ->get(['id', 'name', 'numeric_name', 'prifix']);

        return response()->json(['data' => $classes->map(fn ($class) => [
            'id' => $class->id,
            'name' => $class->name,
            'gr_prefix' => (string) $class->prifix,
            'sections' => $class->Section->map(fn ($section) => [
                'id' => $section->id,
                'name' => $section->name,
                'gr_part' => (string) $section->nick_name,
            ])->values(),
        ])]);
    }

    #[OA\Operation\Get(path: '/lookups/guardians', operationId: 'guardianOptions', summary: 'Every guardian, by name, for picking one on a form', tags: ['Lookups'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(GuardianOptionsResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function guardians(): JsonResponse
    {
        $guardians = Guardian::query()->orderBy('name')->get(['id', 'name', 'phone', 'email']);

        return response()->json(['data' => $guardians->map(fn ($guardian) => [
            'id' => $guardian->id,
            'name' => $guardian->name,
            'phone' => $guardian->phone ?: null,
            'email' => $guardian->email ?: null,
        ])]);
    }

    #[OA\Operation\Get(path: '/lookups/teachers', operationId: 'teacherOptions', summary: 'Every teacher, by name, for picking a class or subject teacher', tags: ['Lookups'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(\App\OpenApi\Spa\IdNameListResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function teachers(): JsonResponse
    {
        return response()->json(['data' => Teacher::query()->orderBy('name')->get(['id', 'name'])->map(fn ($teacher) => ['id' => $teacher->id, 'name' => $teacher->name])]);
    }

    #[OA\Operation\Get(path: '/lookups/students', operationId: 'studentOptions', summary: 'Students still studying, by name, with GR number and class', tags: ['Lookups'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(\App\OpenApi\Spa\PersonOptionsResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function students(): JsonResponse
    {
        $students = \App\Model\Student::query()->active()->with('StudentClass:id,name')
            ->orderBy('name')->get(['id', 'name', 'gr_no', 'class_id']);

        return response()->json(['data' => $students->map(fn ($student) => [
            'id' => $student->id,
            'name' => $student->name,
            'detail' => trim(implode(' · ', array_filter([$student->gr_no, $student->StudentClass?->name]))) ?: null,
        ])]);
    }

    #[OA\Operation\Get(path: '/lookups/employees', operationId: 'employeeOptions', summary: 'Every employee, by name, with their job', tags: ['Lookups'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(\App\OpenApi\Spa\PersonOptionsResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function employees(): JsonResponse
    {
        return response()->json(['data' => \App\Model\Employee::query()->notDeveloper()->orderBy('name')->get(['id', 'name', 'role'])
            ->map(fn ($employee) => ['id' => $employee->id, 'name' => $employee->name, 'detail' => $employee->role ?: null])]);
    }

    #[OA\Operation\Get(path: '/lookups/exams', operationId: 'examOptions', summary: 'Active exams of the academic session, by start date', tags: ['Lookups'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(\App\OpenApi\Spa\IdNameListResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function exams(\Illuminate\Http\Request $request): JsonResponse
    {
        return response()->json(['data' => \App\Model\Exam::query()
            ->where('academic_session_id', $request->user()->academic_session)->where('active', 1)
            ->orderBy('start_date')->get(['id', 'name'])
            ->map(fn ($exam) => ['id' => $exam->id, 'name' => $exam->name])]);
    }

    #[OA\Operation\Get(path: '/lookups/subjects', operationId: 'subjectOptions', summary: "A class's subjects that are marked in exams, or all of them", tags: ['Lookups'])]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'all', description: '1: also the subjects without exams', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(\App\OpenApi\Spa\IdNameListResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function subjects(\Illuminate\Http\Request $request): JsonResponse
    {
        $request->validate(['class_id' => ['required', 'integer'], 'all' => ['nullable', 'boolean']]);

        return response()->json(['data' => \App\Model\Subject::query()
            ->where('class_id', $request->integer('class_id'))
            ->when(! $request->boolean('all'), fn ($query) => $query->where('examinable', 1))
            ->orderBy('id')->get(['id', 'name'])
            ->map(fn ($subject) => ['id' => $subject->id, 'name' => $subject->name])]);
    }
}
