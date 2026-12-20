<?php

namespace App\Http\Controllers\Spa\V1\Academics;

use App\Http\Controllers\Controller;
use App\Model\Grade;
use App\OpenApi\Spa\GradesResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/** Exam grades: which percentage gives which grade on result cards. */
class GradeController extends Controller
{
    #[OA\Operation\Get(path: '/grades', operationId: 'listGrades', summary: 'Exam grades, highest first', tags: ['Academics'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(GradesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->all()]);
    }

    #[OA\Operation\Put(path: '/grades', operationId: 'replaceGrades', summary: 'Replace the whole grade scale', tags: ['Academics'])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(required: ['grades'], properties: [
        new OA\Property(property: 'grades', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', required: ['from_percent', 'to_percent', 'grade', 'name'], properties: [
            new OA\Property(property: 'from_percent', schema: new OA\Schema(type: 'number')),
            new OA\Property(property: 'to_percent', schema: new OA\Schema(type: 'number')),
            new OA\Property(property: 'grade', schema: new OA\Schema(type: 'string', maxLength: 2, example: 'A+')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', maxLength: 11, example: 'Excellent')),
        ]))),
    ]))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(GradesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'grades' => ['required', 'array', 'min:1', 'max:20'],
            'grades.*.from_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'grades.*.to_percent' => ['required', 'numeric', 'min:0', 'max:100', 'gte:grades.*.from_percent'],
            'grades.*.grade' => ['required', 'string', 'max:2', 'distinct'],
            'grades.*.name' => ['required', 'string', 'max:11'],
        ], [
            'grades.*.to_percent.gte' => 'The top of the range must be at least the bottom.',
            'grades.*.grade.distinct' => 'Two grades have the same letter.',
            'grades.*.grade.max' => 'Use up to 2 characters, e.g. A+.',
            'grades.*.name.max' => 'Use up to 11 characters.',
        ]);

        // Ranges may not overlap, or a percentage would fall into two grades.
        $sorted = collect($data['grades'])->map(fn ($row, $index) => $row + ['index' => $index])->sortBy('from_percent')->values();
        for ($i = 1; $i < $sorted->count(); $i++) {
            if ($sorted[$i]['from_percent'] <= $sorted[$i - 1]['to_percent']) {
                throw ValidationException::withMessages([
                    "grades.{$sorted[$i]['index']}.from_percent" => "This range overlaps grade {$sorted[$i - 1]['grade']}.",
                ]);
            }
        }

        DB::transaction(function () use ($data) {
            Grade::query()->delete();
            foreach ($data['grades'] as $row) {
                (new Grade)->forceFill([
                    'from_percent' => $row['from_percent'],
                    'to_percent' => $row['to_percent'],
                    'prifix' => $row['grade'],
                    'name' => $row['name'],
                ])->save();
            }
        });

        return response()->json(['data' => $this->all()]);
    }

    private function all(): array
    {
        return Grade::query()->orderByDesc('to_percent')->get()->map(fn ($grade) => [
            'id' => $grade->id,
            'from_percent' => (float) $grade->from_percent,
            'to_percent' => (float) $grade->to_percent,
            'grade' => $grade->prifix,
            'name' => $grade->name,
        ])->all();
    }
}
