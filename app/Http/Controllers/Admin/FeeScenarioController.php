<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Support\TenantSettings;

use App\Model\Student;
use App\Model\AdditionalFee;

class FeeScenarioController extends Controller
{
	public function Index(){
		return view('admin.fee_scenario');
	}

	public function UpdateScenario(Request $request){

		$this->validate($request, [
			'type'	=>	'required',
			'tuition_fee'  =>  'required',
			'fee'	=>	'required',
		]);

		switch ($request->input('type')) {
			case 1:
			// Saved for this school only (was written to config/feeses.php, shared by all schools).
			app(TenantSettings::class)->put('feeses', $this->SetFeeses($request));
			return redirect('fee-scenario')->with([
				'toastrmsg' => [
					'type' => 'success', 
					'title'  =>  __('modules.fees_title'),
					'msg' =>  __('modules.fees_scenario_new_students_updated')
				]
			]);
			break;			case 2:
				return $this->ApplyAllStudent($request);
				break;
		}


	}

	protected function SetFeeses($request){
		$feeses = [
				'compulsory'	=>	[
					'tuition_fee'	=>	(int)$request->input('tuition_fee'),
					'late_fee'		=>	(int)$request->input('late_fee')
				],
			];

		foreach ($request->input('fee') as $key => $value) {
			$feeses['additional_fee'][$key]['fee_name']	=	$value['fee_name'];
			$feeses['additional_fee'][$key]['amount']	=	(int)$value['amount'];
			$feeses['additional_fee'][$key]['active']	=	isset($value['active'])? 1 : 0;
			$feeses['additional_fee'][$key]['onetime']	=	isset($value['onetime'])? 1 : 0;
		}

		$feeses['additional_fee'] = json_encode($feeses['additional_fee']);

		return $feeses;
	}

	protected function ApplyAllStudent($request){

		Student::Active()->chunk(200, function($students) use ($request){
			foreach ($students as $key => $student) {
				$student->tuition_fee	=	$request->input('tuition_fee');
				$student->total_amount	=	$request->input('total_amount');
				$student->net_amount	=	($request->input('total_amount') - $student->discount);
				$student->late_fee	=	$request->input('late_fee');
				$student->save();

			$student->AdditionalFee()->delete();
			if ($request->input('fee') && count($request->input('fee')) >= 1) {
				foreach ($request->input('fee') as $key => $value) {
					$AdditionalFee = new AdditionalFee;
					$AdditionalFee->student_id = $student->id;
					$AdditionalFee->fee_name = $value['fee_name'];
					$AdditionalFee->amount = $value['amount'];
						$AdditionalFee->onetime = isset($value['onetime'])? 1 : 0;
						$AdditionalFee->active = isset($value['active'])? 1 : 0;
						$AdditionalFee->save();
					}
				}
			}
		});

		return redirect('fee-scenario')->with([
			'toastrmsg' => [
				'type' => 'success', 
				'title'  =>  'System Settings',
				'msg' =>  __('modules.fees_scenario_all_students_updated')
			]
		]);

	}


}
