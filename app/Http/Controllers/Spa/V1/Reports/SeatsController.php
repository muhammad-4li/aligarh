<?php

namespace App\Http\Controllers\Spa\V1\Reports;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\Model\Classe;
use App\Model\Student;
use App\OpenApi\Spa\SeatsReportResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/**
 * Seats in each section, counted exactly as the classic printed seats report counts them: students
 * without and with a discount, each split into those admitted before the session, admitted in it,
 * who left during it and who study now; then all who study now and the seats still free.
 */
class SeatsController extends Controller
{
    #[OA\Operation\Get(path: '/reports/seats', operationId: 'seatsReport', summary: 'Seats taken and free in each section', tags: ['Students'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SeatsReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function __invoke(Request $request): JsonResponse
    {
        $session = AcademicSession::query()->findOrFail($request->user()->academic_session);
        // One grouped count per figure for all sections at once (the classic report ran 9 queries per section).
        $counts = [];
        foreach (['regular', 'discounted'] as $kind) {
            foreach (['before', 'admitted', 'left', 'now'] as $when) {
                $counts[$kind][$when] = $this->countBySection($session, $kind, $when);
            }
        }
        $studying = Student::query()->active()->whereNotNull('section_id')
            ->selectRaw('section_id, count(*) as aggregate')->groupBy('section_id')->pluck('aggregate', 'section_id');

        $rows = [];
        foreach (Classe::query()->orderBy('numeric_name')->with('Section')->get() as $class) {
            foreach ($class->Section as $section) {
                $count = fn (string $kind, string $when) => (int) ($counts[$kind][$when][$section->id] ?? 0);
                $current = (int) ($studying[$section->id] ?? 0);
                $rows[] = [
                    'class' => ['id' => $class->id, 'name' => $class->name],
                    'section' => ['id' => $section->id, 'name' => $section->name, 'nick_name' => $section->nick_name],
                    'capacity' => (int) $section->capacity,
                    'regular' => ['before' => $count('regular', 'before'), 'admitted' => $count('regular', 'admitted'), 'left' => $count('regular', 'left'), 'now' => $count('regular', 'now')],
                    'discounted' => ['before' => $count('discounted', 'before'), 'admitted' => $count('discounted', 'admitted'), 'left' => $count('discounted', 'left'), 'now' => $count('discounted', 'now')],
                    'studying' => $current,
                    'vacant' => (int) $section->capacity - $current,
                ];
            }
        }

        return response()->json(['data' => ['session' => ['id' => $session->id, 'title' => $session->title], 'rows' => $rows]]);
    }

    /** @return \Illuminate\Support\Collection<int, int> students per section id */
    private function countBySection(AcademicSession $session, string $kind, string $when)
    {
        $query = Student::query()->whereNotNull('section_id');
        $kind === 'regular' ? $query->withOutDiscount() : $query->withDiscount();

        $query = match ($when) {
            'before' => $query->active()->oldAdmission($session),
            'admitted' => $query->active()->newAdmission($session),
            'left' => $query->inActiveOnSelectedSession($session),
            'now' => $query->active(),
        };

        return $query->selectRaw('section_id, count(*) as aggregate')->groupBy('section_id')->pluck('aggregate', 'section_id');
    }
}
