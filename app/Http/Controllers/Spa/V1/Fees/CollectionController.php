<?php

namespace App\Http\Controllers\Spa\V1\Fees;

use App\Http\Controllers\Controller;
use App\Model\InvoiceMaster;
use App\OpenApi\Spa\CollectionInput;
use App\OpenApi\Spa\CollectionResultResponse;
use App\OpenApi\Spa\InvoicesToCollectResponse;
use App\Services\Fees\Payments;
use App\Support\Dates;
use App\Support\GridChanges;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenApi\Spec as OA;

/**
 * The fee collection sheet: many payments at once, for a class or for invoices scanned one after another
 * (the barcode on a fee voucher is the invoice number). Same limits as a single payment. An invoice that
 * a newer one already carries is not collected here, so the same balance is not taken twice.
 */
class CollectionController extends Controller
{
    private const MOST = 500;

    public function __construct(private Payments $payments) {}

    #[OA\Operation\Get(path: '/invoices/to-collect', operationId: 'invoicesToCollect', summary: 'Unpaid invoices for the collection sheet', description: "A class's (the latest unpaid invoice of each studying student), or the ones with the given numbers; `refused` says why a number cannot be collected.", tags: ['Fees'])]
    #[OA\Parameter\Query(name: 'class_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'ids', description: 'Invoice numbers, separated by commas', schema: new OA\Schema(type: 'string'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(InvoicesToCollectResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class_id' => ['required_without:ids', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'ids' => ['nullable', 'string', 'regex:/^\d{1,10}(,\d{1,10})*$/'],
        ]);
        $query = InvoiceMaster::query()->with(['InvoiceMonths', 'Student:id,name,gr_no,class_id', 'Student.StudentClass:id,name']);

        if (empty($data['ids'])) {
            $invoices = $query->where('paid_amount', '<=', 0)->where('net_amount', '>', 0)
                ->whereHas('Student', fn ($student) => $student->active()->where('class_id', $data['class_id'])
                    ->when($data['section_id'] ?? null, fn ($inner, $section) => $inner->where('section_id', $section)))
                ->whereNotExists(fn ($newer) => $newer->from('invoice_master as newer')->whereColumn('newer.student_id', 'invoice_master.student_id')->whereColumn('newer.id', '>', 'invoice_master.id'))
                ->limit(self::MOST)->get()->sortBy(fn ($invoice) => mb_strtolower($invoice->Student->name))->values();

            return response()->json(['data' => ['invoices' => $invoices->map($this->row(...)), 'refused' => []]]);
        }

        $ids = collect(explode(',', $data['ids']))->map(fn ($id) => (int) $id)->unique()->take(self::MOST);
        $found = $query->whereKey($ids)->get()->keyBy('id');
        $refused = [];
        foreach ($ids as $id) {
            $reason = $found->has($id) ? $this->cannotCollect($found[$id]) : "There is no invoice #{$id}.";
            if ($reason !== null) {
                $refused[] = ['id' => $id, 'reason' => $reason];
                $found->forget($id);
            }
        }

        return response()->json(['data' => [
            'invoices' => $ids->filter(fn ($id) => $found->has($id))->map(fn ($id) => $this->row($found[$id]))->values(),
            'refused' => $refused,
        ]]);
    }

    #[OA\Operation\Post(path: '/invoices/payments', operationId: 'recordPayments', summary: 'Record many payments', description: 'All or nothing. Problems come back as errors named "<invoice id>|<field>".', tags: ['Fees'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(CollectionInput::class))]
    #[OA\Response(response: 200, description: 'Recorded', content: new OA\Schema\Ref(CollectionResultResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $payments = collect($request->validate([
            'payments' => ['required', 'array', 'max:' . self::MOST],
            'payments.*.id' => ['required', 'integer', 'distinct'],
            'payments.*.amount' => ['present'],
            'payments.*.paid_on' => ['present'],
            'payments.*.method' => ['present'],
        ])['payments'])->keyBy('id');

        $problems = [];
        foreach ($payments as $id => $payment) {
            $errors = Validator::make($payment, [
                'amount' => ['required', 'integer', 'min:1'],
                'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'method' => ['required', 'in:' . implode(',', Payments::METHODS)],
            ], [
                'amount.*' => 'Enter the amount in whole rupees.',
                'paid_on.before_or_equal' => 'The payment date cannot be in the future.',
                'paid_on.*' => 'Enter the day it was paid.',
                'method.*' => 'Choose cash or bank.',
            ])->errors();
            foreach ($errors->keys() as $field) {
                $problems[GridChanges::key((int) $id, $field)] = $errors->first($field);
            }
        }
        GridChanges::refuse($problems);

        DB::transaction(function () use ($payments, $request) {
            $invoices = InvoiceMaster::query()->whereKey($payments->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $problems = [];
            foreach ($payments as $id => $payment) {
                $invoice = $invoices->get($id);
                $reason = $invoice === null ? "There is no invoice #{$id}." : ($this->cannotCollect($invoice) ?? $this->payments->problem($invoice, $payment['paid_on'], (int) $payment['amount']));
                if ($reason !== null) {
                    $problems[GridChanges::key((int) $id, 'amount')] = $reason;
                }
            }
            GridChanges::refuse($problems);
            foreach ($payments as $id => $payment) {
                $this->payments->record($invoices[$id], $payment['paid_on'], (int) $payment['amount'], $payment['method'], (int) $request->user()->id);
            }
        });

        return response()->json(['data' => ['count' => $payments->count(), 'total' => Money::toApi((int) $payments->sum('amount'))]]);
    }

    private function cannotCollect(InvoiceMaster $invoice): ?string
    {
        if ((int) $invoice->paid_amount > 0) {
            return "Invoice #{$invoice->id} is already paid.";
        }
        if (($newer = $this->payments->newer($invoice)) !== null) {
            return "Invoice #{$newer} is newer and already includes what is left on #{$invoice->id}. Collect that one.";
        }

        return (int) $invoice->net_amount > 0 ? null : "There is nothing to pay on invoice #{$invoice->id}.";
    }

    private function row(InvoiceMaster $invoice): array
    {
        $student = $invoice->Student;

        return [
            'id' => $invoice->id,
            'student' => $student ? ['id' => $student->id, 'name' => $student->name, 'gr_no' => $student->gr_no ?: null, 'class' => $student->StudentClass ? ['id' => $student->StudentClass->id, 'name' => $student->StudentClass->name] : null] : null,
            'months' => $invoice->InvoiceMonths->map(fn ($month) => substr((string) Dates::iso($month->getRawOriginal('month')), 0, 7))->filter()->sort()->values(),
            'due_date' => Dates::iso($invoice->getRawOriginal('due_date')),
            'net' => Money::toApi((int) $invoice->net_amount),
            'late_fee' => Money::toApi((int) $invoice->late_fee),
        ];
    }
}
