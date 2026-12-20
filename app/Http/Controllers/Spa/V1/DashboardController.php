<?php

namespace App\Http\Controllers\Spa\V1;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\OpenApi\Spa\DashboardResponse;
use App\Services\Dashboard\DashboardData;
use App\Support\Permissions;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/**
 * The dashboard. Each part has its own permission, as on the legacy screen
 * (dashboard.top_content, .timeline, .monthly_attendance, .fee_Collection, .monthly_expenses);
 * a part the user may not see is null.
 */
class DashboardController extends Controller
{
    public function __construct(private Permissions $permissions) {}

    #[OA\Operation\Get(path: '/dashboard', operationId: 'dashboard', summary: 'Figures for the dashboard, for the user\'s academic session', tags: ['Dashboard'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(DashboardResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $session = AcademicSession::find($user->academic_session);

        if (! $session) {
            abort(409, 'Choose an academic session first.');
        }

        $data = new DashboardData($session, (int) $session->id);
        $can = fn (string $permission) => $this->permissions->allows($user, $permission);

        return response()->json(['data' => [
            'date' => CarbonImmutable::today()->toDateString(),
            'months' => $data->months(),
            'counts' => $can('dashboard.top_content') ? $data->counts() : null,
            'attendance_today' => $can('dashboard.top_content') ? $data->attendanceToday() : null,
            'attendance_trend' => $can('dashboard.monthly_attendance') ? $data->attendanceTrend() : null,
            'fees' => $can('dashboard.fee_Collection') ? $data->fees() : null,
            'expenses' => $can('dashboard.monthly_expenses') ? $data->expenses() : null,
            'notices' => $can('dashboard.timeline') ? $data->notices() : null,
        ]]);
    }
}
