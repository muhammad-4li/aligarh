<?php

namespace App\Http\Controllers\Spa\V1\Fees;

use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Guardian;
use App\Model\InvoiceMonth;
use App\Model\Student;
use App\OpenApi\Spa\BulkInvoiceInput;
use App\OpenApi\Spa\BulkInvoiceResponse;
use App\OpenApi\Spa\NewInvoiceInput;
use App\OpenApi\Spa\NewInvoicePreviewResponse;
use App\Services\Fees\InvoiceCreator;
use App\Support\Dates;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;

/** Making fee invoices: for one student, for a whole class, or for every child of a guardian (D26). */
class NewInvoiceController extends Controller
{
    public function __construct(private InvoiceCreator $creator) {}

    #[OA\Operation\Get(path: '/students/{id}/new-invoice', operationId: 'newInvoicePreview', summary: "What a new invoice for the student would hold", description: 'Lists the months that can be invoiced and, for the months given, the amounts. `blocked` explains why no invoice can be made now.', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'months[]', description: 'Months as YYYY-MM', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: 'string')))]
    #[OA\Parameter\Query(name: 'tuition', description: 'Total tuition instead of monthly fee x months', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'discount', description: 'Total discount instead of monthly discount x months', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(NewInvoicePreviewResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function preview(Request $request, int $id): JsonResponse
    {
        $student = Student::query()->with(['AdditionalFee', 'StudentClass:id,name'])->findOrFail($id);
        $data = $request->validate($this->amountRules());
        $months = $this->months($data['months'] ?? []);
        $amounts = $this->creator->amounts($student, count($months), $data['tuition'] ?? null, $data['discount'] ?? null);
        $last = $this->creator->lastInvoice($student);

        return response()->json(['data' => [
            'student' => ['id' => $student->id, 'name' => $student->name, 'gr_no' => $student->gr_no ?: null, 'class' => $student->StudentClass ? ['id' => $student->StudentClass->id, 'name' => $student->StudentClass->name] : null],
            'blocked' => $last && $last->getRawOriginal('due_date') >= now()->toDateString() ? "Invoice #{$last->id} is not past its due date yet." : null,
            'last_invoice' => $last ? ['id' => $last->id, 'due_date' => Dates::iso($last->getRawOriginal('due_date'))] : null,
            'months' => $this->openMonths($student),
            'monthly' => ['tuition' => Money::toApi((int) $student->tuition_fee), 'discount' => Money::toApi((int) $student->discount)],
            'amounts' => $this->amountsToApi($amounts),
        ]]);
    }

    #[OA\Operation\Post(path: '/students/{id}/invoices', operationId: 'createInvoice', summary: 'Make an invoice for one student', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(NewInvoiceInput::class))]
    #[OA\Response(response: 201, description: 'Made', content: new OA\Schema\Ref(\App\OpenApi\Spa\FeeInvoiceResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request, int $id): JsonResponse
    {
        $student = Student::query()->with('AdditionalFee')->findOrFail($id);
        $data = $request->validate([...$this->amountRules(), 'months' => ['required', 'array', 'min:1', 'max:24'], ...$this->dateRules()]);
        $months = $this->months($data['months']);
        if ($reason = $this->creator->blocker($student, $months)) {
            throw ValidationException::withMessages(['months' => $reason]);
        }
        $invoice = $this->creator->create($student, $months, $data['issue_date'], $data['due_date'], $request->user()->id, $data['tuition'] ?? null, $data['discount'] ?? null);

        return app(InvoiceController::class)->show($invoice->id)->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Operation\Post(path: '/invoices/bulk', operationId: 'createBulkInvoices', summary: 'Make invoices for every studying student of a class, or every studying child of a guardian', description: 'Students who already have an invoice for one of the months, or whose last invoice is not past its due date, are skipped and listed with the reason.', tags: ['Fees'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(BulkInvoiceInput::class))]
    #[OA\Response(response: 200, description: 'Done', content: new OA\Schema\Ref(BulkInvoiceResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class_id' => ['required_without:guardian_id', 'prohibits:guardian_id', 'integer', Rule::exists('classes', 'id')],
            'guardian_id' => ['required_without:class_id', 'integer', Rule::exists('guardians', 'id')],
            'months' => ['required', 'array', 'min:1', 'max:24'],
            'months.*' => ['required', 'date_format:Y-m'],
            ...$this->dateRules(),
        ]);
        $permission = isset($data['class_id']) ? 'fee.bulk.create.invoice' : 'fee.bulk.create.group.invoice';
        abort_unless(app(\App\Support\Permissions::class)->allows($request->user(), $permission), 403, __('messages.error_permission_denied'));

        $months = $this->months($data['months']);
        $students = isset($data['class_id'])
            ? Classe::query()->findOrFail($data['class_id'])->ActiveStudents()->with('AdditionalFee')->orderBy('name')->get()
            : Guardian::query()->findOrFail($data['guardian_id'])->ActiveStudents()->with('AdditionalFee')->orderBy('name')->get();

        $made = [];
        $skipped = [];
        foreach ($students as $student) {
            if ($reason = $this->creator->blocker($student, $months)) {
                $skipped[] = ['student' => ['id' => $student->id, 'name' => $student->name], 'reason' => $reason];
                continue;
            }
            $invoice = $this->creator->create($student, $months, $data['issue_date'], $data['due_date'], $request->user()->id);
            $made[] = ['id' => $invoice->id, 'student' => ['id' => $student->id, 'name' => $student->name], 'net' => Money::toApi((int) $invoice->net_amount)];
        }

        return response()->json(['data' => ['made' => $made, 'skipped' => $skipped]]);
    }

    private function amountRules(): array
    {
        return [
            'months' => ['sometimes', 'array', 'max:24'],
            'months.*' => ['required', 'date_format:Y-m', 'distinct'],
            'tuition' => ['nullable', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    private function dateRules(): array
    {
        return [
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issue_date'],
        ];
    }

    /** "2025-10" → "2025-10-01" */
    private function months(array $months): array
    {
        return array_values(array_unique(array_map(fn ($month) => $month . '-01', $months)));
    }

    /** From the enrolment month to a year ahead, as the classic form offered, with each month's invoice if any. */
    private function openMonths(Student $student): array
    {
        $start = Carbon::parse($student->getRawOriginal('date_of_enrolled') ?: now())->startOfMonth();
        $end = now()->addYear()->startOfMonth();
        $taken = InvoiceMonth::query()->where('student_id', $student->id)->whereBetween('month', [$start->toDateString(), $end->toDateString()])
            ->get(['month', 'invoice_id'])->keyBy(fn ($month) => substr($month->getRawOriginal('month'), 0, 7));
        $result = [];
        for ($month = $start->copy(); $month <= $end; $month->addMonth()) {
            $key = $month->format('Y-m');
            $result[] = ['month' => $key, 'invoice_id' => $taken->has($key) ? (int) $taken[$key]->invoice_id : null];
        }

        return $result;
    }

    private function amountsToApi(array $amounts): array
    {
        return [
            'tuition' => Money::toApi($amounts['tuition']),
            'others' => array_map(fn ($fee) => ['name' => $fee['name'], 'amount' => Money::toApi($fee['amount']), 'onetime' => $fee['onetime']], $amounts['others']),
            'total' => Money::toApi($amounts['total']),
            'discount' => Money::toApi($amounts['discount']),
            'arrears' => Money::toApi($amounts['arrears']),
            'net' => Money::toApi($amounts['net']),
            'late_fee' => Money::toApi($amounts['late_fee']),
        ];
    }
}
