<?php

namespace App\Http\Controllers\Spa\V1\Communication;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Spa\V1\Finance\PagedJson;
use App\Model\Notification;
use App\OpenApi\Spa\NotificationListResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Spec as OA;

/** The signed-in user's own notifications (D31; the classic page listed everyone's). */
class NotificationController extends Controller
{
    use PagedJson;

    #[OA\Operation\Get(path: '/notifications', operationId: 'listNotifications', summary: 'My notifications, newest first', tags: ['Communication'])]
    #[OA\Parameter\Query(name: 'filter[unread]', description: '1 for unread only', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(NotificationListResponse::class))]
    public function index(Request $request): JsonResponse
    {
        $mine = fn () => Notification::query()->where('user_id', $request->user()->id);
        $query = $mine()->when($request->input('filter.unread'), fn ($q) => $q->where('is_read', 0));
        $request->query->set('filter', []);
        $page = ListQuery::for($request)->sortable(['created' => 'id'])->defaultSort('-created')->paginate($query);

        return $this->pageJson($page, fn (Notification $item) => [
            'id' => $item->id,
            'text' => $item->notification,
            'link' => str_starts_with((string) $item->link, '/') && ! str_starts_with((string) $item->link, '//') ? $item->link : null,
            'read' => (bool) $item->is_read,
            'created_at' => $item->created_at?->toIso8601String(),
        ], ['unread' => $mine()->where('is_read', 0)->count()]);
    }

    #[OA\Operation\Post(path: '/notifications/{id}/read', operationId: 'readNotification', summary: 'Mark one of my notifications as read', tags: ['Communication'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Done')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function read(Request $request, int $id): Response
    {
        Notification::query()->where('user_id', $request->user()->id)->findOrFail($id)->forceFill(['is_read' => 1])->save();

        return response()->noContent();
    }

    #[OA\Operation\Post(path: '/notifications/read-all', operationId: 'readAllNotifications', summary: 'Mark all my notifications as read', tags: ['Communication'])]
    #[OA\Response(response: 204, description: 'Done')]
    public function readAll(Request $request): Response
    {
        Notification::query()->where('user_id', $request->user()->id)->where('is_read', 0)->update(['is_read' => 1]);

        return response()->noContent();
    }
}
