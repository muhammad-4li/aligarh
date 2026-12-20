<?php

namespace App\Http\Controllers\Spa\V1\Academics;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\OpenApi\Spa\AcademicSessionsResponse;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** Academic sessions (school years). Only developers manage them, as in the classic screens. */
class AcademicSessionController extends Controller
{
    #[OA\Operation\Get(path: '/academic-sessions', operationId: 'listAcademicSessions', summary: 'All academic sessions, newest first', tags: ['Academics'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AcademicSessionsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(): JsonResponse
    {
        $sessions = AcademicSession::query()->orderByDesc('start')->get();

        return response()->json(['data' => $sessions->map(fn ($session) => $this->toApi($session))]);
    }

    #[OA\Operation\Post(path: '/academic-sessions', operationId: 'addAcademicSession', summary: 'Add an academic session', description: 'The title is made from the years, e.g. 2026-2027. The developer who adds it may use it straight away.', tags: ['Academics'])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(required: ['start', 'end'], properties: [
        new OA\Property(property: 'start', schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Property(property: 'end', schema: new OA\Schema(type: 'string', format: 'date')),
    ]))]
    #[OA\Response(response: 201, description: 'Added')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after:start'],
        ], ['end.after' => 'The session must end after it starts.']);

        $overlap = AcademicSession::query()->where('start', '<=', $data['end'])->where('end', '>=', $data['start'])->first();
        if ($overlap) {
            return response()->json([
                'message' => "These dates overlap session {$overlap->title}.",
                'errors' => ['start' => ["These dates overlap session {$overlap->title}."]],
            ], 422);
        }

        $session = AcademicSession::create($data + [
            'title' => CarbonImmutable::parse($data['start'])->year . '-' . CarbonImmutable::parse($data['end'])->year,
        ]);

        $user = $request->user();
        $user->update(['allow_session' => collect($user->allow_session)->push((string) $session->id)->unique()->values()->all()]);

        return response()->json(['data' => $this->toApi($session)], 201);
    }

    private function toApi(AcademicSession $session): array
    {
        return [
            'id' => $session->id,
            'title' => $session->title,
            'start' => Dates::iso($session->getRawOriginal('start')),
            'end' => Dates::iso($session->getRawOriginal('end')),
        ];
    }
}
