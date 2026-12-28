<?php

namespace App\Http\Controllers\Spa\Print;

use App\Http\Controllers\Admin\FeesController;
use App\Http\Controllers\Controller;
use App\Services\Fees\InvoiceFilters;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Printable fee documents for the new UI (D23), using the school's print templates. */
class FeePrintController extends Controller
{
    public function chalan(int $id): Response
    {
        return $this->wrap(app(FeesController::class)->PrintChalan($id));
    }

    public function invoice(int $id): Response
    {
        return $this->wrap(app(FeesController::class)->PrintInvoice($id));
    }

    /** Several invoices on one page: the chosen ones (up to 50), or a class's, narrowed by the invoice list's filters. */
    public function invoices(Request $request): Response
    {
        $validator = validator($request->query(), [
            'ids' => ['required_without:class_id', 'array', 'max:50'],
            'ids.*' => ['integer', Rule::exists('invoice_master', 'id')],
            'class_id' => ['required_without:ids', 'integer', Rule::exists('classes', 'id')],
            'status' => ['nullable', Rule::in(InvoiceFilters::STATUSES)],
        ]);
        if ($validator->fails()) {
            return $this->nothing(isset($validator->failed()['ids']['Max']) ? 'Choose at most 50 invoices to print at once.' : 'Something is missing from the link. Go back and choose the invoices again.');
        }
        $data = $validator->validated();
        $input = isset($data['ids']) ? ['ids' => array_values($data['ids'])] : ['class_id' => $data['class_id']];
        $legacy = Request::create($request->url(), 'GET', $input);
        $legacy->setUserResolver($request->getUserResolver());
        if (! isset($data['ids'])) {
            $legacy->attributes->set('narrow', fn ($invoices) => InvoiceFilters::apply($invoices, $request->query()));
        }

        return $this->wrap(fn () => app(FeesController::class)->BulkPrintInvoice($legacy), 'No invoices match.');
    }

    /** One fee voucher for all the children of a family who have an invoice to pay. */
    public function familyChalan(Request $request, int $guardian): Response
    {
        return $this->wrap(fn () => app(FeesController::class)->GetGroupInvoice($request, $guardian), 'None of this family\'s children has an invoice to pay.');
    }

    private function wrap(mixed $result, string $none = 'There is nothing to print.'): Response
    {
        if ($result instanceof \Closure) {
            try {
                $result = $result();
            } catch (NotFoundHttpException) {
                return $this->nothing($none);
            }
        }

        return $result instanceof Response ? $result : response($result);
    }

    private function nothing(string $message): Response
    {
        return response()->view('spa.print-nothing', ['message' => $message], 422);
    }
}
