<?php

namespace App\Http\Controllers\Spa\V1\Fees;

use App\Http\Controllers\Controller;
use App\Model\AdditionalFee;
use App\Model\Student;
use App\OpenApi\Spa\StudentFeeInput;
use App\OpenApi\Spa\StudentFeeResponse;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * A student's monthly fee: tuition, late fee, discount and other fees (monthly or one-time, on or off).
 * The monthly total is tuition plus the other fees that are on; the net is the total less the discount,
 * as at admission. Changes apply to invoices made from now on.
 */
class StudentFeeController extends Controller
{
    #[OA\Operation\Get(path: '/students/{id}/fees', operationId: 'studentFees', summary: "A student's monthly fee", tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentFeeResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->toApi(Student::query()->with('AdditionalFee')->findOrFail($id))]);
    }

    #[OA\Operation\Put(path: '/students/{id}/fees', operationId: 'updateStudentFees', summary: "Change a student's monthly fee", description: 'Other fees not sent are removed.', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StudentFeeInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StudentFeeResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $student = Student::query()->with('AdditionalFee')->findOrFail($id);
        $data = $request->validate([
            'tuition_fee' => ['required', 'integer', 'min:0'],
            'late_fee' => ['required', 'integer', 'min:0'],
            'discount' => ['required', 'integer', 'min:0'],
            'additional_fees' => ['present', 'array', 'max:20'],
            'additional_fees.*.id' => ['nullable', 'integer'],
            'additional_fees.*.name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'additional_fees.*.amount' => ['required', 'integer', 'min:0'],
            'additional_fees.*.one_time' => ['required', 'boolean'],
            'additional_fees.*.active' => ['required', 'boolean'],
        ], ['additional_fees.*.name.distinct' => 'Two fees have the same name.', 'additional_fees.*.name.required' => 'Name the fee, e.g. Transport.']);

        $total = (int) $data['tuition_fee'] + array_sum(array_map(fn ($fee) => $fee['active'] ? (int) $fee['amount'] : 0, $data['additional_fees']));
        if ($data['discount'] > $total) {
            throw ValidationException::withMessages(['discount' => 'The discount cannot be more than the monthly total.']);
        }
        $own = $student->AdditionalFee->keyBy('id');
        foreach ($data['additional_fees'] as $index => $fee) {
            if (! empty($fee['id']) && ! $own->has($fee['id'])) {
                throw ValidationException::withMessages(["additional_fees.{$index}.id" => 'This fee belongs to another student.']);
            }
        }

        DB::transaction(function () use ($student, $data, $total, $own) {
            $student->forceFill([
                'tuition_fee' => $data['tuition_fee'],
                'late_fee' => $data['late_fee'],
                'discount' => $data['discount'],
                'total_amount' => $total,
                'net_amount' => $total - $data['discount'],
            ])->save();

            $kept = [];
            foreach ($data['additional_fees'] as $fee) {
                $row = ! empty($fee['id']) ? $own[$fee['id']] : new AdditionalFee();
                $row->forceFill([
                    'student_id' => $student->id,
                    'fee_name' => trim($fee['name']),
                    'amount' => (int) $fee['amount'],
                    'onetime' => $fee['one_time'] ? 1 : 0,
                    'active' => $fee['active'] ? 1 : 0,
                ])->save();
                $kept[] = $row->id;
            }
            AdditionalFee::query()->where('student_id', $student->id)->whereNotIn('id', $kept ?: [0])->delete();
        });

        return response()->json(['data' => $this->toApi($student->refresh()->load('AdditionalFee'))]);
    }

    private function toApi(Student $student): array
    {
        return [
            'student' => ['id' => $student->id, 'name' => $student->name],
            'tuition_fee' => Money::toApi((int) $student->tuition_fee),
            'late_fee' => Money::toApi((int) $student->late_fee),
            'discount' => Money::toApi((int) $student->discount),
            'total' => Money::toApi((int) $student->total_amount),
            'net' => Money::toApi((int) $student->net_amount),
            'additional_fees' => $student->AdditionalFee->sortBy('id')->map(fn (AdditionalFee $fee) => [
                'id' => $fee->id,
                'name' => $fee->fee_name,
                'amount' => Money::toApi((int) $fee->amount),
                'one_time' => (bool) $fee->onetime,
                'active' => (bool) $fee->active,
            ])->values(),
        ];
    }
}
