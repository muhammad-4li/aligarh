<?php

namespace App\Http\Controllers\Spa\V1;

use App\Http\Controllers\Controller;
use App\Model\Classe;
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
            ->with(['Section' => fn ($query) => $query->select('id', 'class_id', 'name')->orderBy('name')])
            ->orderBy('numeric_name')
            ->orderBy('name')
            ->get(['id', 'name', 'numeric_name']);

        return response()->json(['data' => $classes->map(fn ($class) => [
            'id' => $class->id,
            'name' => $class->name,
            'sections' => $class->Section->map(fn ($section) => ['id' => $section->id, 'name' => $section->name])->values(),
        ])]);
    }
}
