<?php

namespace App\Http\Controllers\Spa\V1\Performance;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\Model\Student;
use App\Model\StudentReview;
use App\OpenApi\Spa\StudentReviewsInput;
use App\OpenApi\Spa\StudentReviewsResponse;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Teachers' monthly ratings of a class, used by the performance reports. A student has one review a month,
 * with every point rated or none. The class list is the one attendance uses for that month.
 */
class StudentReviewController extends Controller
{
    #[OA\Operation\Get(path: '/student-reviews', operationId: 'studentReviews', summary: "A class's ratings for one month", tags: ['Performance'])]
    #[OA\Parameter\Query(name: 'month', required: true, schema: new OA\Schema(type: 'string', example: '2025-10'))]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentReviewsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate($this->listRules($request));

        return response()->json(['data' => $this->sheet($request, $data, $this->month($request, $data['month']))]);
    }

    #[OA\Operation\Put(path: '/student-reviews', operationId: 'saveStudentReviews', summary: "Save a class's ratings for one month", description: 'Only the students sent are changed. Ratings of null remove the review.', tags: ['Performance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StudentReviewsInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the month as it now stands', content: new OA\Schema\Ref(StudentReviewsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request): JsonResponse
    {
        $rules = [
            ...$this->listRules($request),
            'reviews' => ['required', 'array', 'max:500'],
            'reviews.*.student_id' => ['required', 'integer', 'distinct'],
            'reviews.*.ratings' => ['present', 'nullable', 'array'],
            'reviews.*.comment' => ['nullable', 'string', 'max:500'],
        ];
        foreach (array_keys(StudentReview::POINTS) as $point) {
            $rules["reviews.*.ratings.{$point}"] = ['required_with:reviews.*.ratings', 'integer', 'between:' . StudentReview::LOWEST . ',' . StudentReview::HIGHEST];
        }
        $data = $request->validate($rules, [
            'reviews.*.ratings.*.required_with' => 'Rate every point, or clear them all.',
            'reviews.*.ratings.*.between' => 'Ratings go from 1 to 5.',
        ]);
        $month = $this->month($request, $data['month']);
        $students = $this->students($request, $data, $month)->keyBy('id');

        foreach ($data['reviews'] as $index => $row) {
            if (! $students->has($row['student_id'])) {
                throw ValidationException::withMessages(["reviews.{$index}.student_id" => 'This student was not in the class in this month.']);
            }
            if (! $row['ratings'] && trim((string) ($row['comment'] ?? '')) !== '') {
                throw ValidationException::withMessages(["reviews.{$index}.ratings" => "{$students[$row['student_id']]->name}: rate every point to keep the comment."]);
            }
        }

        DB::transaction(function () use ($request, $data, $month, $students) {
            $existing = StudentReview::query()->whereIn('student_id', array_column($data['reviews'], 'student_id'))
                ->where('month', $month->toDateString())->get()->keyBy('student_id');
            foreach ($data['reviews'] as $row) {
                $review = $existing->get($row['student_id']);
                if (! $row['ratings']) {
                    $review?->delete();
                    continue;
                }
                $by = $review ? ['updated_by' => $request->user()->id] : ['created_by' => $request->user()->id];
                ($review ?? new StudentReview())->fill([
                    ...array_intersect_key($row['ratings'], StudentReview::POINTS),
                    ...$by,
                    'student_id' => $row['student_id'],
                    'academic_session_id' => $request->user()->academic_session,
                    'class_id' => $data['class_id'],
                    'section_id' => $students[$row['student_id']]->section_id,
                    'month' => $month->toDateString(),
                    'comment' => trim((string) ($row['comment'] ?? '')) ?: null,
                ])->save();
            }
        });

        return response()->json(['data' => $this->sheet($request, $data, $month)]);
    }

    private function listRules(Request $request): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('class_id', $request->integer('class_id'))],
        ];
    }

    /** The first day of the month, which must have begun and be in the user's academic session. */
    private function month(Request $request, string $month): CarbonImmutable
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $session = AcademicSession::query()->find($request->user()->academic_session);
        if (! $session || $start->endOfMonth()->toDateString() < $session->getRawOriginal('start') || $start->toDateString() > $session->getRawOriginal('end')) {
            throw ValidationException::withMessages(['month' => 'Choose a month in the academic session you are working in.']);
        }
        if ($start->isFuture()) {
            throw ValidationException::withMessages(['month' => 'Students cannot be rated for a month that has not come yet.']);
        }

        return $start;
    }

    private function students(Request $request, array $data, CarbonImmutable $month): Collection
    {
        return Student::query()
            ->join('academic_session_history as history', 'students.id', '=', 'history.student_id')
            ->where('history.academic_session_id', $request->user()->academic_session)
            ->where('history.class_id', $data['class_id'])
            ->when($data['section_id'] ?? null, fn ($query, $section) => $query->where('students.section_id', $section))
            ->where('students.date_of_enrolled', '<=', $month->endOfMonth()->toDateString())
            ->where(fn ($query) => $query->where('students.active', 1)->orWhere('students.date_of_leaving', '>=', $month->toDateString()))
            ->orderBy('students.name')
            ->get(['students.id', 'students.name', 'students.gr_no', 'students.image_dir', 'students.section_id']);
    }

    private function sheet(Request $request, array $data, CarbonImmutable $month): array
    {
        $students = $this->students($request, $data, $month);
        $reviews = StudentReview::query()->whereIn('student_id', $students->modelKeys() ?: [0])
            ->where('month', $month->toDateString())->get()->keyBy('student_id');

        return [
            'month' => $month->format('Y-m'),
            'points' => collect(StudentReview::POINTS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'students' => $students->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'gr_no' => $student->gr_no ?: null,
                'photo_url' => $student->image_dir ? url("spa-api/v1/students/{$student->id}/photo") : null,
                'ratings' => $reviews->get($student->id)?->ratings(),
                'comment' => $reviews->get($student->id)?->comment,
            ])->values()->all(),
        ];
    }
}
