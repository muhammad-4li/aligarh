<?php

namespace App\Http\Controllers\Spa\V1\Fees;

use App\Http\Controllers\Controller;
use App\Model\Student;
use App\OpenApi\Spa\FeeScenarioInput;
use App\OpenApi\Spa\FeeScenarioResponse;
use App\Services\Fees\FeeScenario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/**
 * The school's default fees (D28). "new" saves the defaults the admission form starts with;
 * "all" gives every studying student these fees now, as the classic "Apply to all students" does.
 */
class FeeScenarioController extends Controller
{
    #[OA\Operation\Get(path: '/fees/scenario', operationId: 'feeScenario', summary: "The school's default fees", tags: ['Fees'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(FeeScenarioResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function show(FeeScenario $scenario): JsonResponse
    {
        return response()->json(['data' => $this->toApi($scenario, $scenario->current())]);
    }

    #[OA\Operation\Put(path: '/fees/scenario', operationId: 'updateFeeScenario', summary: "Save the school's default fees", description: 'apply_to "new" saves the defaults for new students. "all" gives every studying student these fees now (each keeps their own discount) and leaves the defaults as they were.', tags: ['Fees'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(FeeScenarioInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(FeeScenarioResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, FeeScenario $scenario): JsonResponse
    {
        $data = $request->validate([
            'apply_to' => ['required', 'in:new,all'],
            'tuition_fee' => ['required', 'integer', 'min:0'],
            'late_fee' => ['required', 'integer', 'min:0'],
            'additional_fees' => ['present', 'array', 'max:20'],
            'additional_fees.*.name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'additional_fees.*.amount' => ['required', 'integer', 'min:0'],
            'additional_fees.*.one_time' => ['required', 'boolean'],
            'additional_fees.*.active' => ['required', 'boolean'],
        ], ['additional_fees.*.name.distinct' => 'Two fees have the same name.', 'additional_fees.*.name.required' => 'Name the fee, e.g. Transport.']);

        $fees = ['tuition_fee' => $data['tuition_fee'], 'late_fee' => $data['late_fee'], 'additional_fees' => array_values($data['additional_fees'])];
        if ($data['apply_to'] === 'new') {
            $scenario->saveForNewStudents($fees);

            return response()->json(['data' => $this->toApi($scenario, $scenario->current())]);
        }

        $updated = $scenario->applyToAllStudents($fees);

        return response()->json(['data' => $this->toApi($scenario, $scenario->current()), 'students_updated' => $updated]);
    }

    private function toApi(FeeScenario $scenario, array $fees): array
    {
        return $fees + [
            'total' => FeeScenario::total($fees),
            'studying' => Student::query()->active()->count(),
        ];
    }
}
