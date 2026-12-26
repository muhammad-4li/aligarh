<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Services\Files\Photos;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

//use Illuminate\Support\Facades\Auth;
use App\Model\Guardian;

class HomeController extends Controller
{

    /**
     * Get Guardian Home Dashboard
     *
     * @return \Illuminate\Http\Response
     */
    public function Home(Request $request){
//                return $request->user()->token()->id;
//				return response('error',	404);
//				return $request->user();
		$images_base64 = [];
        $guardian   =    Guardian::where('id', $request->user()->foreign_id)
        ->with(['Students' => function($query){
            $query->with(['StdClass' => function($qry){
                $qry->select('id', 'name');
            }])
            ->with(['AdditionalFee' => function($qry){
                $qry->Active();
            }])
            ->Active();
        }])->first();

        foreach ($guardian->Students as $key => $student) {
			if($photo = app(Photos::class)->dataUri($student->image_dir)){
				$images_base64[$student->id] = $photo;
			}
        }

        return response()->json(['User' => ['User'  =>  $request->user(), 'Profile' =>  $guardian], 'Students' => $guardian->Students, 'ImagesBase64' => $images_base64], 200, ['Content-Type' => 'application/json'], JSON_NUMERIC_CHECK);
    }

}
