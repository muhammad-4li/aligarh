<?php

namespace App\Http\Controllers\Spa\V1\Fees;

use App\Http\Controllers\Controller;
use App\Model\InvoiceMaster;
use App\OpenApi\Spa\FeeInvoiceListResponse;
use App\OpenApi\Spa\FeeInvoiceResponse;
use App\OpenApi\Spa\PaymentInput;
use App\Services\Fees\InvoiceFilters;
use App\Support\Dates;
use App\Support\ListQuery;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Fee invoices: the list, one invoice, and recording or removing its payment (the classic "Fee" screen).
 * An invoice is payable at its net amount up to the due date, and with the late fee added after it.
 * New (D25): a payment must be more than 0 and not more than what is payable on the payment day; a part
 * payment is allowed and the rest carries to the next invoice as arrears, as before.
 */
class InvoiceController extends Controller
{
    #[OA\Operation\Get(path: '/invoices', operationId: 'listInvoices', summary: 'Fee invoices, newest first', tags: ['Fees'])]
    #[OA\Parameter\Query(name: 'search', description: 'Invoice number, student name or GR number', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[class_id]', description: "The student's class now", schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[guardian_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[student_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[status]', schema: new OA\Schema(type: 'string', enum: ['unpaid', 'overdue', 'partly_paid', 'paid']))]
    #[OA\Parameter\Query(name: 'filter[from]', description: 'Issued on or after this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', description: 'Issued on or before this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[section_id]', description: 'The student\'s section now', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[due_from]', description: 'Due on or after this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[due_to]', description: 'Due on or before this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[paid_from]', description: 'Paid on or after this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[paid_to]', description: 'Paid on or before this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[month]', description: 'Invoices for this month\'s fee (YYYY-MM)', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[method]', description: 'How it was paid; Chalan is by bank', schema: new OA\Schema(type: 'string', enum: ['Cash', 'Chalan']))]
    #[OA\Parameter\Query(name: 'filter[amount_from]', description: 'Net amount, at least', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[amount_to]', description: 'Net amount, at most', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[arrears]', description: '1 with arrears from before, 0 without', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['id', '-id', 'due_date', '-due_date']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(FeeInvoiceListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $query = InvoiceMaster::query()->with(['InvoiceMonths', 'Student:id,name,gr_no,class_id,guardian_id', 'Student.StudentClass:id,name']);

        $term = trim((string) $request->query('search', ''));
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn (Builder $inner) => $inner
                ->when(ctype_digit($term), fn ($q) => $q->orWhere('invoice_master.id', (int) $term))
                ->orWhere('invoice_master.gr_no', 'like', $like)
                ->orWhereHas('Student', fn ($q) => $q->where('name', 'like', $like)));
        }
        $filters = (array) $request->query('filter', []);
        InvoiceFilters::apply($query, $filters);

        $request->query->set('filter', []);
        $request->query->set('search', null);
        $page = ListQuery::for($request)->sortable(['id' => 'invoice_master.id', 'due_date' => 'invoice_master.due_date'])->defaultSort('-id')->paginate($query);

        return response()->json([
            'data' => collect($page->items())->map(fn (InvoiceMaster $invoice) => $this->summary($invoice))->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(), 'path' => $page->path(),
            ],
        ]);
    }

    #[OA\Operation\Get(path: '/invoices/{id}', operationId: 'showInvoice', summary: 'One invoice with its fee lines and months', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(FeeInvoiceResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->detail($this->find($id))]);
    }

    #[OA\Operation\Post(path: '/invoices/{id}/payment', operationId: 'payInvoice', summary: 'Record the payment of an invoice', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(PaymentInput::class))]
    #[OA\Response(response: 200, description: 'Paid', content: new OA\Schema\Ref(FeeInvoiceResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function pay(Request $request, int $id): JsonResponse
    {
        $invoice = $this->find($id);
        $data = $request->validate([
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'in:Cash,Chalan'],
        ], ['paid_on.before_or_equal' => 'The payment date cannot be in the future.']);

        if ((int) $invoice->paid_amount > 0) {
            throw ValidationException::withMessages(['amount' => 'This invoice is already paid. Remove that payment first to record a new one.']);
        }
        $payable = $this->payableOn($invoice, $data['paid_on']);
        if ($data['amount'] > $payable) {
            throw ValidationException::withMessages(['amount' => 'The amount payable on that day is Rs ' . number_format($payable) . '.']);
        }

        $invoice->date_of_payment = $data['paid_on'];
        $invoice->paid_amount = $data['amount'];
        $invoice->payment_type = $data['method'];
        $invoice->updated_by = $request->user()->id;
        $invoice->save();

        return response()->json(['data' => $this->detail($this->find($id))]);
    }

    #[OA\Operation\Delete(path: '/invoices/{id}/payment', operationId: 'removeInvoicePayment', summary: 'Remove a payment recorded by mistake', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Unpaid again', content: new OA\Schema\Ref(FeeInvoiceResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function unpay(Request $request, int $id): JsonResponse
    {
        $invoice = $this->find($id);
        $newer = InvoiceMaster::query()->where('student_id', $invoice->student_id)->where('id', '>', $invoice->id)->exists();
        if ($newer) {
            throw ValidationException::withMessages(['amount' => 'A newer invoice already carries this one\'s balance, so its payment cannot be removed here. Change it from the newer invoice instead.']);
        }
        $invoice->date_of_payment = '0000-00-00';
        $invoice->paid_amount = 0;
        $invoice->payment_type = '';
        $invoice->updated_by = $request->user()->id;
        $invoice->save();

        return response()->json(['data' => $this->detail($this->find($id))]);
    }

    private function find(int $id): InvoiceMaster
    {
        return InvoiceMaster::query()->with(['InvoiceDetail', 'InvoiceMonths', 'Student:id,name,gr_no,class_id,guardian_id', 'Student.StudentClass:id,name'])->findOrFail($id);
    }

    /** What clears the invoice on $date: the net amount, with the late fee after the due date. */
    private function payableOn(InvoiceMaster $invoice, string $date): int
    {
        return (int) $invoice->net_amount + ($date > $invoice->getRawOriginal('due_date') ? (int) $invoice->late_fee : 0);
    }

    private function status(InvoiceMaster $invoice): string
    {
        $paid = (int) $invoice->paid_amount;
        if ($paid <= 0) {
            return $invoice->getRawOriginal('due_date') < now()->toDateString() ? 'overdue' : 'unpaid';
        }

        return $paid < $this->payableOn($invoice, (string) $invoice->getRawOriginal('date_of_payment')) ? 'partly_paid' : 'paid';
    }

    private function summary(InvoiceMaster $invoice): array
    {
        $student = $invoice->Student;
        $paid = (int) $invoice->paid_amount;

        return [
            'id' => $invoice->id,
            'student' => $student ? ['id' => $student->id, 'name' => $student->name, 'gr_no' => $student->gr_no ?: null, 'class' => $student->StudentClass ? ['id' => $student->StudentClass->id, 'name' => $student->StudentClass->name] : null] : null,
            'months' => $invoice->InvoiceMonths->map(fn ($month) => substr((string) Dates::iso($month->getRawOriginal('month')), 0, 7))->filter()->sort()->values(),
            'issued_on' => Dates::iso($invoice->getRawOriginal('date')),
            'due_date' => Dates::iso($invoice->getRawOriginal('due_date')),
            'net' => Money::toApi((int) $invoice->net_amount),
            'late_fee' => Money::toApi((int) $invoice->late_fee),
            'paid' => Money::toApi($paid),
            'paid_on' => $paid > 0 ? Dates::iso($invoice->getRawOriginal('date_of_payment')) : null,
            'status' => $this->status($invoice),
        ];
    }

    private function detail(InvoiceMaster $invoice): array
    {
        $paid = (int) $invoice->paid_amount;
        $arrears = (int) optional($invoice->InvoiceDetail->firstWhere('fee_name', 'Arrears'))->amount;

        return $this->summary($invoice) + [
            'lines' => $invoice->InvoiceDetail
                ->filter(fn ($line) => (int) $line->amount !== 0 || $line->fee_name === 'Tuition Fee')
                ->map(fn ($line) => ['name' => $line->fee_name, 'amount' => Money::toApi((int) $line->amount)])->values(),
            'total' => Money::toApi((int) $invoice->total_amount),
            'arrears' => Money::toApi($arrears),
            'discount' => Money::toApi((int) $invoice->discount),
            'payable_after_due' => Money::toApi((int) $invoice->net_amount + (int) $invoice->late_fee),
            'method' => $paid > 0 && $invoice->payment_type ? $invoice->payment_type : null,
            'can_remove_payment' => $paid > 0 && ! InvoiceMaster::query()->where('student_id', $invoice->student_id)->where('id', '>', $invoice->id)->exists(),
        ];
    }
}
