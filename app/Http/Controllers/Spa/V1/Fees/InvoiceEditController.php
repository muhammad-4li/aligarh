<?php

namespace App\Http\Controllers\Spa\V1\Fees;

use App\Http\Controllers\Controller;
use App\Model\InvoiceDetail;
use App\Model\InvoiceMaster;
use App\Model\InvoiceMonth;
use App\OpenApi\Spa\FeeInvoiceResponse;
use App\OpenApi\Spa\InvoiceEditInput;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Changing an invoice, as the classic "edit invoice" screen did: dates, months, its lines (tuition,
 * arrears and other fees), discount and late fee. The total is the sum of the lines and the net amount
 * is the total less the discount, worked out on the server. A recorded payment stays as it is.
 * New (D27): a month already on another invoice of the student cannot be added.
 */
class InvoiceEditController extends Controller
{
    #[OA\Operation\Put(path: '/invoices/{id}', operationId: 'updateInvoice', summary: 'Change an invoice', tags: ['Fees'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(InvoiceEditInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(FeeInvoiceResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function __invoke(Request $request, int $id): JsonResponse
    {
        $invoice = InvoiceMaster::query()->findOrFail($id);
        $data = $request->validate([
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issue_date'],
            'months' => ['required', 'array', 'min:1', 'max:24'],
            'months.*' => ['required', 'date_format:Y-m', 'distinct'],
            'lines' => ['required', 'array', 'min:1', 'max:20'],
            'lines.*.name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'lines.*.amount' => ['required', 'integer', 'min:0'],
            'discount' => ['required', 'integer', 'min:0'],
            'late_fee' => ['required', 'integer', 'min:0'],
        ], [
            'due_date.after_or_equal' => 'The due date cannot be before the issue date.',
            'lines.*.name.distinct' => 'Two lines have the same name.',
        ]);

        $months = array_map(fn ($month) => $month . '-01', $data['months']);
        $taken = InvoiceMonth::query()->where('student_id', $invoice->student_id)->where('invoice_id', '!=', $invoice->id)->whereIn('month', $months)->pluck('month');
        if ($taken->isNotEmpty()) {
            throw ValidationException::withMessages(['months' => 'Already on another invoice: ' . $taken->map(fn ($month) => Carbon::parse($month)->format('M Y'))->implode(', ') . '.']);
        }
        $total = array_sum(array_map(fn ($line) => (int) $line['amount'], $data['lines']));
        if ($data['discount'] > $total) {
            throw ValidationException::withMessages(['discount' => 'The discount cannot be more than the total.']);
        }

        DB::transaction(function () use ($invoice, $data, $months, $total, $request) {
            $invoice->forceFill([
                'created_at' => Carbon::parse($data['issue_date'])->startOfDay(),
                'date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'total_amount' => $total,
                'discount' => $data['discount'],
                'net_amount' => $total - $data['discount'],
                'late_fee' => $data['late_fee'],
                'updated_by' => $request->user()->id,
            ])->save();

            InvoiceDetail::query()->where('invoice_id', $invoice->id)->delete();
            foreach ($data['lines'] as $line) {
                InvoiceDetail::query()->create(['invoice_id' => $invoice->id, 'fee_name' => trim($line['name']), 'amount' => (int) $line['amount']]);
            }
            InvoiceMonth::query()->where('invoice_id', $invoice->id)->delete();
            foreach ($months as $month) {
                InvoiceMonth::query()->create(['invoice_id' => $invoice->id, 'month' => $month, 'student_id' => $invoice->student_id]);
            }
        });

        return app(InvoiceController::class)->show($invoice->id);
    }
}
