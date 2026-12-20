<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\SmsLog;
use Illuminate\Http\Request;

/**
 * Only the SMS history print is left. The classic send screen never sent anything (its provider
 * call was switched off) and was retired in favour of Messages (D36, B38).
 */
class SmsController extends Controller
{
    public function History(Request $request)
    {
        $this->validate($request, [
            'start' => 'required',
            'end' => 'required',
        ]);

        $history = SmsLog::whereBetween('created_at', [$request->input('start') . ' 00:00:00', $request->input('end') . ' 23:59:59'])
            ->with([
                'User' => function ($qry) {
                    $qry->select('id', 'name');
                },
            ])
            ->get();

        return view('admin.printable.sms_history', ['history' => $history]);
    }
}
