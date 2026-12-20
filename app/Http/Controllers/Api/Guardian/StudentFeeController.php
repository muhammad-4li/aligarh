<?php

namespace App\Http\Controllers\Api\Guardian;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Model\InvoiceMaster;
use Illuminate\Support\Facades\Validator;

class StudentFeeController extends Controller
{
    use OwnStudents;

    public function GetFeeInvoices(Request $request)
    {

        $validator = Validator::make(
            $request->all(),
            [
                'student_id' => 'required|integer',
            ],
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        $student = $this->ownStudent($request, $request->input('student_id'));
        $Invoice = InvoiceMaster::where('student_id', $student->id)->with('InvoiceDetail')->orderBy('payment_month', 'desc')->first();
        return response()->json($Invoice);
    }
}
