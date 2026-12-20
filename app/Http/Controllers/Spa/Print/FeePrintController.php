<?php

namespace App\Http\Controllers\Spa\Print;

use App\Http\Controllers\Admin\FeesController;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;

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

    private function wrap(mixed $result): Response
    {
        return $result instanceof Response ? $result : response($result);
    }
}
