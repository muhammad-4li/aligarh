<?php

namespace App\Http\Controllers\Spa\V1\Communication;

use App\Http\Controllers\Controller;
use App\Model\NoticeBoard;
use App\OpenApi\Spa\NoticeInput;
use App\OpenApi\Spa\NoticeListResponse;
use App\OpenApi\Spa\NoticeResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Spec as OA;

/**
 * The notice board (D30). A notice shows on the dashboard and in the guardian app until its last day.
 * Running notices come first, the one ending soonest on top; ended ones follow, latest first.
 */
class NoticeController extends Controller
{
    #[OA\Operation\Get(path: '/notices', operationId: 'listNotices', summary: 'Notices on the notice board', tags: ['Communication'])]
    #[OA\Parameter\Query(name: 'filter[status]', schema: new OA\Schema(type: 'string', enum: ['running', 'ended']))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(NoticeListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $status = $request->input('filter.status');
        $notices = NoticeBoard::query()
            ->leftJoin('users', 'users.id', '=', 'notice_boards.user_id')
            ->select('notice_boards.*', 'users.name as author_name')
            ->when($status === 'running', fn ($q) => $q->where('till_date', '>=', $today))
            ->when($status === 'ended', fn ($q) => $q->where('till_date', '<', $today))
            ->orderByRaw('till_date < ?', [$today])
            ->orderByRaw('CASE WHEN till_date >= ? THEN till_date END ASC', [$today])
            ->orderByDesc('till_date')
            ->orderByDesc('notice_boards.id')
            ->limit(200)
            ->get();

        return response()->json(['data' => $notices->map(fn (NoticeBoard $notice) => $this->toApi($notice, $today))->values()]);
    }

    #[OA\Operation\Post(path: '/notices', operationId: 'addNotice', summary: 'Put up a notice', tags: ['Communication'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(NoticeInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(NoticeResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:1024'],
            'notice' => ['required', 'string', 'max:9999'],
            'till_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], ['till_date.after_or_equal' => 'The last day cannot be in the past.', 'notice.required' => 'Write the notice.']);

        $notice = new NoticeBoard();
        $notice->forceFill($data + ['user_id' => $request->user()->id])->save();
        $notice->author_name = $request->user()->name;

        return response()->json(['data' => $this->toApi($notice, now()->toDateString())], 201);
    }

    #[OA\Operation\Delete(path: '/notices/{id}', operationId: 'deleteNotice', summary: 'Take a notice down', description: 'It also goes from the dashboard and the guardian app.', tags: ['Communication'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Deleted')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id): Response
    {
        NoticeBoard::query()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function toApi(NoticeBoard $notice, string $today): array
    {
        $till = substr((string) $notice->getRawOriginal('till_date'), 0, 10);

        return [
            'id' => $notice->id,
            'title' => $notice->title,
            'notice' => $notice->notice,
            'till_date' => $till,
            'running' => $till >= $today,
            'posted_on' => $notice->created_at?->toDateString(),
            'posted_by' => $notice->author_name,
        ];
    }
}
