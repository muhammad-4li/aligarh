<?php

namespace App\Http\Controllers\Spa\V1\Guardians;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Guardians\StoreGuardianRequest;
use App\Model\Guardian;
use App\OpenApi\Spa\GuardianOption;
use Illuminate\Http\JsonResponse;
use OpenApi\Spec as OA;

/** Parents and other guardians. The full module comes in 6.4d; adding one is needed by the admission form. */
class GuardianController extends Controller
{
    #[OA\Operation\Post(path: '/guardians', operationId: 'addGuardian', summary: 'Add a guardian', tags: ['Guardians'])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['name'],
        properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', maxLength: 255)),
            new OA\Property(property: 'phone', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'email', schema: new OA\Schema(type: ['string', 'null'], format: 'email')),
            new OA\Property(property: 'profession', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'address', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'income', schema: new OA\Schema(type: ['integer', 'null'], description: 'Monthly, whole rupees')),
        ],
    ))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\MediaType\Json(
        required: ['data'],
        properties: [new OA\Property(property: 'data', schema: new OA\Schema\Ref(GuardianOption::class))],
    ))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(StoreGuardianRequest $request): JsonResponse
    {
        $guardian = new Guardian;
        $guardian->forceFill($request->validated() + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => [
            'id' => $guardian->id,
            'name' => $guardian->name,
            'phone' => $guardian->phone ?: null,
            'email' => $guardian->email ?: null,
        ]], 201);
    }
}
