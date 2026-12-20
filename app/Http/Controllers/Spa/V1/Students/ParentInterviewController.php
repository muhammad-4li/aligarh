<?php

namespace App\Http\Controllers\Spa\V1\Students;

use App\Http\Controllers\Controller;
use App\Model\ParentInterview;
use App\Model\Student;
use App\OpenApi\Spa\ParentInterviewInput;
use App\OpenApi\Spa\ParentInterviewResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/** The interview with the parents at admission: education, work, family and the questions in config/parentInterviewQuestions.php. */
class ParentInterviewController extends Controller
{
    public const QUALIFICATIONS = ['Matric', 'Inter', 'Graduate', 'Master', 'Others'];

    public const FAMILY_STRUCTURES = ['Single', 'Join'];

    public const PARENTS_LIVING = ['Living Together', 'Separate', 'Divorced', 'Widow'];

    #[OA\Operation\Get(path: '/students/{student}/interview', operationId: 'parentInterview', summary: 'The parent interview, or an empty one with the school\'s questions', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ParentInterviewResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function show(Student $student): JsonResponse
    {
        return response()->json(['data' => $this->toApi($student, $student->ParentInterview)]);
    }

    #[OA\Operation\Put(path: '/students/{student}/interview', operationId: 'saveParentInterview', summary: 'Save the parent interview', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ParentInterviewInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(ParentInterviewResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'father_qualification' => ['nullable', Rule::in(self::QUALIFICATIONS)],
            'mother_qualification' => ['nullable', Rule::in(self::QUALIFICATIONS)],
            'father_occupation' => ['nullable', 'string', 'max:512'],
            'mother_occupation' => ['nullable', 'string', 'max:512'],
            'other_job_father' => ['nullable', 'string', 'max:512'],
            'other_job_mother' => ['nullable', 'string', 'max:512'],
            'monthly_income' => ['nullable', 'integer', 'min:0', 'max:2000000000'],
            'family_structure' => ['nullable', Rule::in(self::FAMILY_STRUCTURES)],
            'parents_living' => ['nullable', Rule::in(self::PARENTS_LIVING)],
            'boys' => ['required', 'integer', 'min:0', 'max:30'],
            'girls' => ['required', 'integer', 'min:0', 'max:30'],
            'questions' => ['array', 'max:50'],
            'questions.*.q' => ['required', 'string', 'max:500'],
            'questions.*.a' => ['nullable', 'string', 'max:2000'],
            'questions_montessori' => ['array', 'max:50'],
            'questions_montessori.*.q' => ['required', 'string', 'max:500'],
            'questions_montessori.*.a' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2048'],
        ]);

        $answers = fn (string $key) => collect($data[$key] ?? [])->map(fn ($row) => ['q' => $row['q'], 'a' => (string) ($row['a'] ?? '')])->values()->all();

        $interview = $student->ParentInterview ?? new ParentInterview(['student_id' => $student->id]);
        $interview->forceFill([
            'student_id' => $student->id,
            // The classic screen stores "-" for "not answered".
            'father_qualification' => $data['father_qualification'] ?? '-',
            'mother_qualification' => $data['mother_qualification'] ?? '-',
            'father_occupation' => $data['father_occupation'] ?? null,
            'mother_occupation' => $data['mother_occupation'] ?? null,
            'other_job_father' => $data['other_job_father'] ?? null,
            'other_job_mother' => $data['other_job_mother'] ?? null,
            'monthly_income' => $data['monthly_income'] ?? null,
            'family_structure' => $data['family_structure'] ?? '-',
            'parents_living' => $data['parents_living'] ?? '-',
            'no_of_children' => ['boys' => (int) $data['boys'], 'girls' => (int) $data['girls']],
            'questions' => $answers('questions'),
            'questions_montessori' => $answers('questions_montessori'),
            'remarks' => $data['remarks'] ?? null,
        ])->save();

        return response()->json(['data' => $this->toApi($student, $interview->refresh())]);
    }

    private function toApi(Student $student, ?ParentInterview $interview): array
    {
        $choice = fn ($value, array $allowed) => in_array($value, $allowed, true) ? $value : null;
        $answers = function ($saved, array $defaults): array {
            $rows = collect(json_decode(json_encode($saved ?? []), true) ?: $defaults);

            return $rows->map(fn ($row) => ['q' => (string) ($row['q'] ?? ''), 'a' => in_array($row['a'] ?? '', ['-', null], true) ? '' : (string) $row['a']])->values()->all();
        };
        $children = (array) ($interview?->no_of_children ?? []);
        $gender = strtolower((string) $student->gender) === 'female' ? 'female' : 'male';

        return [
            'saved' => $interview !== null,
            'student' => ['id' => $student->id, 'name' => $student->name, 'gender' => $student->gender],
            'father_qualification' => $choice($interview?->father_qualification, self::QUALIFICATIONS),
            'mother_qualification' => $choice($interview?->mother_qualification, self::QUALIFICATIONS),
            'father_occupation' => $interview?->father_occupation ?: null,
            'mother_occupation' => $interview?->mother_occupation ?: null,
            'other_job_father' => $interview?->other_job_father ?: null,
            'other_job_mother' => $interview?->other_job_mother ?: null,
            'monthly_income' => $interview?->monthly_income !== null ? (int) $interview->monthly_income : null,
            'family_structure' => $choice($interview?->family_structure, self::FAMILY_STRUCTURES),
            'parents_living' => $choice($interview?->parents_living, self::PARENTS_LIVING),
            'boys' => (int) ($children['boys'] ?? 0),
            'girls' => (int) ($children['girls'] ?? 0),
            'questions' => $answers($interview?->questions, (array) config('parentInterviewQuestions.questions')),
            'questions_montessori' => $answers($interview?->questions_montessori, (array) config("parentInterviewQuestions.questions_montessori_{$gender}")),
            'remarks' => $interview?->remarks ?: null,
            'options' => [
                'qualifications' => self::QUALIFICATIONS,
                'family_structures' => self::FAMILY_STRUCTURES,
                'parents_living' => self::PARENTS_LIVING,
            ],
        ];
    }
}
