<?php

namespace App\Http\Controllers\Spa\V1\Communication;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Spa\V1\Finance\PagedJson;
use App\Model\NotificationLog;
use App\Model\SmsLog;
use App\OpenApi\Spa\MessageLogListResponse;
use App\OpenApi\Spa\SmsHistoryListResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** What was sent: the message log (each SMS and email, with whether it went) and the older SMS history. */
class MessageLogController extends Controller
{
    use PagedJson;

    #[OA\Operation\Get(path: '/message-logs', operationId: 'listMessageLogs', summary: 'Each SMS and email sent, newest first', tags: ['Communication'])]
    #[OA\Parameter\Query(name: 'search', description: 'Phone, email or words in the message', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[type]', schema: new OA\Schema(type: 'string', enum: ['sms', 'mail', 'whatsapp']))]
    #[OA\Parameter\Query(name: 'filter[status]', schema: new OA\Schema(type: 'string', enum: ['sent', 'failed']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(MessageLogListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('filter.status');
        $query = NotificationLog::query()->with('user:id,name')
            ->when($status === 'sent', fn ($q) => $q->whereBetween('status_code', [200, 299]))
            ->when($status === 'failed', fn ($q) => $q->where(fn ($inner) => $inner->whereNull('status_code')->orWhereNotBetween('status_code', [200, 299])));
        $request->query->set('filter', array_diff_key((array) $request->query('filter', []), ['status' => true]));
        $page = ListQuery::for($request)->searchable('phone', 'email', 'message')
            ->sortable(['sent_at' => 'created_at'])->filterable(['type' => 'type'])->defaultSort('-sent_at')->paginate($query);

        return $this->pageJson($page, fn (NotificationLog $log) => [
            'id' => $log->id,
            'type' => $log->type,
            'to' => $log->type === 'mail' ? $log->email : $log->phone,
            'message' => $log->message,
            'sent' => $log->status_code !== null && $log->status_code >= 200 && $log->status_code < 300,
            'status_code' => $log->status_code,
            'detail' => $this->detail($log->response),
            'sent_at' => $log->created_at?->toIso8601String(),
            'sent_by' => $log->user?->name,
        ]);
    }

    #[OA\Operation\Get(path: '/sms-history', operationId: 'listSmsHistory', summary: 'SMS sent from the classic SMS screen, newest first', tags: ['Communication'])]
    #[OA\Parameter\Query(name: 'filter[from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SmsHistoryListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function smsHistory(Request $request): JsonResponse
    {
        $filters = (array) $request->query('filter', []);
        $query = SmsLog::query()->with('User:id,name')
            ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', $filters['from'] . ' 00:00:00'))
            ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', $filters['to'] . ' 23:59:59'));
        $request->query->set('filter', []);
        $page = ListQuery::for($request)->sortable(['sent_at' => 'created_at'])->defaultSort('-sent_at')->paginate($query);

        return $this->pageJson($page, fn (SmsLog $log) => [
            'id' => $log->id,
            'message' => $log->message,
            'recipients' => collect((array) $log->phone_info)->map(fn ($phone) => trim(((array) $phone)['name'] ?? '') ?: (((array) $phone)['no'] ?? ''))->filter()->values(),
            'cost' => (int) $log->total_price,
            'sent_at' => $log->created_at?->toIso8601String(),
            'sent_by' => $log->User?->name,
        ]);
    }

    /** A short reason from the provider's answer, for failed messages. */
    private function detail(mixed $response): ?string
    {
        $text = is_array($response) ? implode(' ', array_filter(array_map(fn ($part) => is_scalar($part) ? (string) $part : null, $response))) : (is_scalar($response) ? (string) $response : '');

        return $text === '' ? null : mb_strimwidth(strip_tags($text), 0, 300, '…');
    }
}
