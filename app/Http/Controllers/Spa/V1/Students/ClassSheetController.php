<?php

namespace App\Http\Controllers\Spa\V1\Students;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Students\StudentDetailsRules;
use App\Model\Classe;
use App\Model\Section;
use App\Model\Student;
use App\OpenApi\Spa\ClassSheetResponse;
use App\OpenApi\Spa\GridChangesInput;
use App\Support\Dates;
use App\Support\GridChanges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenApi\Spec as OA;

/**
 * One value of many students at once: a class's monthly fees, or its students' details. The same rules as
 * the single forms; only changed cells are sent, and a cell someone else changed is not overwritten.
 */
class ClassSheetController extends Controller
{
    use StudentDetailsRules;

    private const FEES = ['tuition_fee', 'discount', 'late_fee'];

    private const DETAILS = ['father_name', 'gender', 'date_of_birth', 'phone', 'address', 'religion', 'place_of_birth'];

    #[OA\Operation\Get(path: '/classes/{class}/fee-sheet', operationId: 'classFeeSheet', summary: "The monthly fees of a class's students", description: 'Cells: tuition_fee, discount, late_fee, and other_fees (their other monthly fees; read only). Whole rupees.', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function fees(int $class): JsonResponse
    {
        return response()->json(['data' => $this->sheet(Classe::query()->findOrFail($class), $this->feeCells(...))]);
    }

    #[OA\Operation\Put(path: '/classes/{class}/fee-sheet', operationId: 'saveClassFeeSheet', summary: 'Save the changed fees of a class', description: 'All or nothing. Invoices already made do not change.', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(GridChangesInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the sheet as it now stands', content: new OA\Schema\Ref(ClassSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 409, description: 'Someone else changed one of these meanwhile; nothing is saved', content: new OA\Schema\Ref(\App\OpenApi\Spa\Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function saveFees(Request $request, int $class): JsonResponse
    {
        $amount = ['required', 'integer', 'min:0', 'max:10000000'];

        return $this->save($request, $class, self::FEES, $this->feeCells(...), array_fill_keys(self::FEES, $amount), ['*.required' => 'Enter an amount, or 0.', '*.integer' => 'Whole rupees.'], function (Student $student, array $cells) {
            $total = (int) $cells['tuition_fee'] + (int) $cells['other_fees'];
            if ((int) $cells['discount'] > $total) {
                return ['discount' => 'More than the monthly total.'];
            }
            $student->forceFill(array_map(intval(...), Arr::only($cells, self::FEES)) + ['total_amount' => $total, 'net_amount' => $total - (int) $cells['discount']]);

            return [];
        });
    }

    #[OA\Operation\Get(path: '/classes/{class}/detail-sheet', operationId: 'classDetailSheet', summary: "Details of a class's students", description: 'Cells: father_name, gender, date_of_birth (YYYY-MM-DD), phone, address, religion, place_of_birth.', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function details(int $class): JsonResponse
    {
        return response()->json(['data' => $this->sheet(Classe::query()->findOrFail($class), $this->detailCells(...))]);
    }

    #[OA\Operation\Put(path: '/classes/{class}/detail-sheet', operationId: 'saveClassDetailSheet', summary: "Save the changed details of a class's students", description: 'All or nothing.', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(GridChangesInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the sheet as it now stands', content: new OA\Schema\Ref(ClassSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 409, description: 'Someone else changed one of these meanwhile; nothing is saved', content: new OA\Schema\Ref(\App\OpenApi\Spa\Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function saveDetails(Request $request, int $class): JsonResponse
    {
        $messages = $this->detailMessages() + ['*.required' => 'This is needed.', 'gender.in' => 'Male or Female.', 'date_of_birth.date_format' => 'Enter a date.'];

        return $this->save($request, $class, self::DETAILS, $this->detailCells(...), Arr::only($this->detailRules(), self::DETAILS), $messages, function (Student $student, array $cells) {
            $admitted = Dates::iso($student->getRawOriginal('date_of_admission'));
            if ($admitted !== null && $student->isDirty('date_of_birth') && $cells['date_of_birth'] >= $admitted) {
                return ['date_of_birth' => 'Must be before the admission date.'];
            }

            return [];
        });
    }

    /**
     * Saves the changed cells of studying students of the class. Only changed columns are checked and
     * written, so an old record with an empty field elsewhere does not stop a save.
     *
     * @param  list<string>  $columns  the ones that may be changed
     * @param  callable(Student): array<string, string>  $cellsOf
     * @param  callable(Student, array<string, string>): array<string, string>  $finish  last checks and worked-out columns; gives problems by column
     */
    private function save(Request $request, int $classId, array $columns, callable $cellsOf, array $rules, array $messages, callable $finish): JsonResponse
    {
        $class = Classe::query()->findOrFail($classId);
        $changes = GridChanges::read($request);

        DB::transaction(function () use ($class, $changes, $columns, $cellsOf, $rules, $messages, $finish, $request) {
            $students = $this->students($class, $changes->byRow()->keys())->lockForUpdate()->get()->keyBy('id');
            $cells = $students->map($cellsOf);
            $problems = [];
            foreach ($changes->byRow() as $id => $texts) {
                $unknown = $texts->keys()->diff($columns)->first();
                if (! $students->has($id) || $unknown !== null) {
                    $problems[GridChanges::key($id, $unknown ?? $texts->keys()->first())] = 'This student is not in the class any more. Open the page again.';
                }
            }
            GridChanges::refuse($problems);
            $changes->refuseIfChanged(fn (int $id, string $column) => $cells[$id][$column]);

            foreach ($changes->byRow() as $id => $texts) {
                $values = $texts->map(fn (string $text) => $text === '' ? null : $text)->all();
                $errors = Validator::make($values, Arr::only($rules, array_keys($values)), $messages)->errors();
                foreach ($errors->keys() as $column) {
                    $problems[GridChanges::key($id, $column)] = $errors->first($column);
                }
                if ($errors->isEmpty()) {
                    $students[$id]->forceFill($values + ['updated_by' => $request->user()->id]);
                    foreach ($finish($students[$id], $texts->all() + $cells[$id]) as $column => $message) {
                        $problems[GridChanges::key($id, $column)] = $message;
                    }
                }
            }
            GridChanges::refuse($problems);
            $changes->byRow()->keys()->each(fn (int $id) => $students[$id]->save());
        });

        return response()->json(['data' => $this->sheet($class, $cellsOf)]);
    }

    private function students(Classe $class, ?Collection $only = null)
    {
        return Student::query()->active()->with('AdditionalFee')->where('class_id', $class->id)->when($only, fn ($query) => $query->whereKey($only))->orderBy('name');
    }

    private function sheet(Classe $class, callable $cellsOf): array
    {
        $sections = Section::query()->where('class_id', $class->id)->pluck('name', 'id');

        return [
            'class' => ['id' => $class->id, 'name' => $class->name],
            'students' => $this->students($class)->get()->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'gr_no' => $student->gr_no ?: null,
                'section' => $sections[$student->section_id] ?? null,
                'cells' => $cellsOf($student),
            ])->values(),
        ];
    }

    /** @return array<string, string> */
    private function feeCells(Student $student): array
    {
        return array_map(fn (string $column) => (string) (int) $student->{$column}, array_combine(self::FEES, self::FEES))
            + ['other_fees' => (string) (int) $student->AdditionalFee->filter(fn ($fee) => (bool) $fee->active)->sum('amount')];
    }

    /** @return array<string, string> */
    private function detailCells(Student $student): array
    {
        return ['date_of_birth' => (string) Dates::iso($student->getRawOriginal('date_of_birth'))]
            + array_map(fn (string $column) => trim((string) $student->{$column}), array_combine(self::DETAILS, self::DETAILS));
    }
}
