<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Model\Student;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class QuizController extends Controller
{
    use OwnStudents;

    public function GetQuiz(Request $request, $student_id)
    {
        $student = $this->ownStudent($request, $student_id)->load('quizResults');

        $quizzes = $student->quizResults;

        return response()->json(['data' => $quizzes]);
    }
}
