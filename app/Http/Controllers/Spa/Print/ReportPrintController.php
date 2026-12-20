<?php

namespace App\Http\Controllers\Spa\Print;

use App\Http\Controllers\Admin\SeatsReportController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;

/** Other printable reports for the new UI (D23), using the school's print templates. */
class ReportPrintController extends Controller
{
    public function seats(): Response
    {
        $result = app(SeatsReportController::class)->GetSeatsStatus();

        return $result instanceof Response ? $result : response($result);
    }

    /** The school's bills for using the system, as a PDF. */
    public function systemInvoices(): Response
    {
        $result = app(SystemSettingController::class)->PrintInvoiceHistory();

        return $result instanceof Response ? $result : response($result);
    }
}
