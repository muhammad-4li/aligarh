<?php

namespace App\Http\Controllers\Admin;

use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\Request;
use App\Model\Teacher;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Auth;
use DB;
use App\Http\Controllers\Controller;

class TeacherController extends Controller
{

  public function GetImage($id)
  {
    $teacher = Teacher::findOrFail($id);

    // Check if file exists in the current tenant's storage
    if (!Storage::exists($teacher->image_dir)) {
      abort(404, 'Image not found.');
    }
    // Get the image content using the default storage (which handles tenancy)
    $image = Storage::get($teacher->image_dir);

    // Get MIME type
    $mime = Storage::mimeType($teacher->image_dir);
		return response($image, 200)->header('Content-Type', $mime ?? 'image/jpeg');

  }

  public function GetProfile($id){
    $data['teacher']  = Teacher::findorfail($id);
    return view('admin.teacher_profile', $data);
  }

  protected function PostValidate($request){
    $this->validate($request, [
        'name'      =>  'required',
        //'subject'   =>  'required',
        'gender'    =>  'required',
        //'email'     =>  'required|email',
        'qualification'  =>  'required',
        'salary'      =>  'required|numeric',
        'img'       => 	'image|mimes:jpg,jpeg,png|max:100',
        'date_of_birth' => 'nullable|date|date_format:Y-m-d',
        'date_of_joining' => 'nullable|date|date_format:Y-m-d',
        'id_card' => 'nullable|string|max:255|unique:teachers,id_card'. (($request->route('id'))? ','.$request->route('id') : ''),
    ]);
  }

  public function GetTeacher(Request $request){
    $data['teachers'] = Teacher::select('name', 'email', 'address', 'id', 'phone')->get();
    if($request->ajax()){
      return DataTables::query(DB::table('teachers')
                                          ->leftJoin('users', 'teachers.user_id', '=', 'users.id')
                                          ->select('teachers.name', 'teachers.email', 'teachers.address', 'teachers.id', 'teachers.phone', 'users.active', 'users.id AS user_id'))->make(true);
    }
    
    return view('admin.teacher', $data);
  }

  public function Grid(Request $request){

    $Teachers = Teacher::query(); 

		if ($request->filled('search_teachers')) {
			$search = $request->input('search_teachers');

			$Teachers->where(fn($query) => 
			$query->where('name', 'like', "%{$search}%")
				->orWhere('email', 'like', "%{$search}%")
				->orWhere('phone', 'like', "%{$search}%")
				->orWhere('gender', 'like', "%{$search}%")
				->orWhere('qualification', 'like', "%{$search}%")
			);
		}

		$Teachers = $request->filled('per_page') ? $Teachers->paginate($request->input('per_page')) : $Teachers->get();
		
		return response()->json($Teachers);
  }

  public function FindTeacher(Request $request){
    if ($request->ajax()) {
      $teachers = Teacher::where('name', 'LIKE', '%'.$request->input('q').'%')
                ->orwhere('email', 'LIKE', '%'.$request->input('q').'%')
                  ->get();
                  $k=0;
      foreach ($teachers as $teacher) {
        if ($teacher->user == null) {
          $data[$k]['id'] = $teacher->id;
          $data[$k]['text'] = $teacher->name.' | '.$teacher->email;
          $data[$k]['email']  = $teacher->email;
          $data[$k]['name']  = $teacher->name;
          $data[$k]['role']  = "Teacher";
          // $data[$k]['htm1'] = '<span class="text-danger">';
          // $data[$k]['htm2'] = '</span>';
          $k++;
        }
      }
      return response(isset($data)? $data : [0 => ['text' => 'No Data Available']]);
    }
    return abort(404);
  }

  public function EditTeacher($id){
    if(Teacher::where('id', $id)->count() == 0){
    return  redirect('teacher')->with([
        'toastrmsg' => [
          'type' => 'warning', 
          'title'  =>  __('modules.teacher_invalid_url_title'),
          'msg' =>  __('modules.common_url_error')
          ]
      ]);
    }

    $data['teacher'] = Teacher::find($id);
    return view('admin.edit_teacher', $data);
  }

  public function PostEditTeacher(Request $request, $id){

    if(Teacher::where('id', $id)->count() == 0){
    return  redirect('teacher')->with([
        'toastrmsg' => [
          'type' => 'warning', 
          'title'  =>  __('modules.teacher_invalid_url_title'),
          'msg' =>  __('modules.common_url_error')
          ]
      ]);
    }

    $Teacher = Teacher::find($id);
    $this->PostValidate($request);
    $this->SetAttributes($Teacher, $request);

    if($request->hasFile('img')){
      $this->SaveImage($Teacher, $request);
    } else if($request->input('removeImage')){
			$this->DeleteImage($Teacher);
		}

    $Teacher->updated_by  = Auth::user()->id;
    $Teacher->save();
    if ($Teacher->user) {
      $Teacher->user->email   =  $Teacher->email;
      $Teacher->user->contact_no   =  $Teacher->phone;
      $Teacher->user->save();
    }

    return redirect('teacher')->with([
        'toastrmsg' => [
          'type' => 'success', 
          'title'  =>  __('modules.teacher_update_title'),
          'msg' =>  __('modules.common_save_success')
          ]
      ]);
  }

  public function AddTeacher(Request $request){

    $this->PostValidate($request);
    $Teacher = new Teacher;
    $this->SetAttributes($Teacher, $request);
    $Teacher->created_by  = Auth::user()->id;
    $Teacher->save();
    if($request->hasFile('img')){
      $this->SaveImage($Teacher, $request);
    }

    $Teacher->save();

    return redirect('teacher')->with([
        'toastrmsg' => [
          'type' => 'success', 
          'title'  =>  __('modules.teacher_registration_title'),
          'msg' =>  __('modules.common_register_success')
          ]
      ]);

  }

  protected function SetAttributes($Teacher, $request){
    $Teacher->name = $request->input('name');
    $Teacher->f_name = $request->input('f_name');
    $Teacher->husband_name = $request->input('husband_name');
    $Teacher->subject = $request->input('subject');
    $Teacher->gender = $request->input('gender');
    $Teacher->email = $request->input('email');
    $Teacher->qualification = $request->input('qualification');
    $Teacher->religion = $request->input('religion');
    $Teacher->salary = $request->input('salary');
    $Teacher->address = $request->input('address');
    $Teacher->phone = $request->input('phone');
    $Teacher->date_of_birth = $request->input('date_of_birth');
    $Teacher->date_of_joining = $request->input('date_of_joining');
    $Teacher->id_card = $request->input('id_card');
  }


  protected function SaveImage($Teacher, $request)
  {
    $file = $request->file('img');

    if ($Teacher->image_dir && Storage::exists($Teacher->image_dir)) {
      Storage::delete($Teacher->image_dir);
    }
    
    $extension = $file->getClientOriginalExtension();
    $filename = $Teacher->id;

    $path = 'teacher/' . $filename;
    Storage::put($path . '.' . $extension, File::get($file));

    $Teacher->image_dir = "{$path}" . '.' . $extension;
    $Teacher->image_url = 'teacher/image/' . $filename;
  }

  protected function DeleteImage($Teacher)
  {
    if ($Teacher->image_dir) {
      Storage::delete($Teacher->image_dir);
      $Teacher->image_dir = null;
      $Teacher->image_url = null;
      $Teacher->save();
    }
  }
}
