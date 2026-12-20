<?php

namespace App\OpenApi\Mobile;

use OpenApi\Spec as OA;

/** Guardian app operations (App\Http\Controllers\Api\Guardian). */
class GuardianApi
{
    #[OA\Operation\Post(path: '/guardian/login', operationId: 'guardianLogin', summary: 'Sign in as a guardian', tags: ['Guardian'], security: [])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref('#/components/schemas/LoginInput'))]
    #[OA\Response(response: 200, description: 'Signed in', content: new OA\Schema(type: 'object', properties: [
        'User' => new OA\Schema(type: 'object', properties: ['User' => new OA\Schema\Ref('#/components/schemas/User'), 'Profile' => new OA\Schema\Ref('#/components/schemas/Guardian')]),
        'token' => new OA\Schema(type: 'string'),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/LoginRefused')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function login() {}

    #[OA\Operation\Post(path: '/guardian/logout', operationId: 'guardianLogout', summary: 'Sign out this token', tags: ['Guardian'])]
    #[OA\Response(response: 200, description: 'Signed out', content: new OA\Schema(type: 'object', properties: ['msg' => new OA\Schema(type: 'string', example: 'Logout')]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function logout() {}

    #[OA\Operation\Get(path: '/guardian/user', operationId: 'guardianUser', summary: 'The signed-in guardian', tags: ['Guardian'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: ['User' => new OA\Schema\Ref('#/components/schemas/User'), 'Profile' => new OA\Schema\Ref('#/components/schemas/Guardian')]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    public function user() {}

    #[OA\Operation\Get(path: '/guardian/home', operationId: 'guardianHome', summary: 'Start screen: the guardian, their studying children and their photos', tags: ['Guardian'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: [
        'User' => new OA\Schema(type: 'object', properties: ['User' => new OA\Schema\Ref('#/components/schemas/User'), 'Profile' => new OA\Schema\Ref('#/components/schemas/Guardian')]),
        'Students' => new OA\Schema(type: 'array', description: 'Studying children with their class and active additional fees', items: new OA\Schema\Ref('#/components/schemas/Student')),
        'ImagesBase64' => new OA\Schema(type: 'object', description: 'Photo of each child as a data URL, by student id', additionalProperties: new OA\Schema(type: 'string')),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    public function home() {}

    #[OA\Operation\Post(path: '/guardian/students', operationId: 'guardianStudents', summary: 'All the guardian\'s children, with this month\'s fee, attendance and last grade', tags: ['Guardian'])]
    #[OA\RequestBody(required: false, content: new OA\Schema(type: 'object', properties: [
        'guardian_id' => new OA\Schema(type: 'integer', description: 'Optional, kept for older app builds. Only the signed-in guardian\'s own id is accepted (404 otherwise).'),
    ]))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: [
        'students' => new OA\Schema(type: 'array', items: new OA\Schema(allOf: [new OA\Schema\Ref('#/components/schemas/Student'), new OA\Schema(type: 'object', properties: [
            'current_month_fee' => new OA\Schema(type: ['number', 'null']),
            'attendance_percentage' => new OA\Schema(type: ['number', 'null']),
            'last_exam_grade' => new OA\Schema(type: ['string', 'null']),
        ])])),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, description: 'Another guardian\'s id was sent')]
    public function students() {}

    #[OA\Operation\Get(path: '/guardian/attendance/{student_id}', operationId: 'guardianAttendance', summary: 'A child\'s attendance this month', tags: ['Guardian'])]
    #[OA\Parameter\Path(name: 'student_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: [
        'message' => new OA\Schema(type: 'string', example: 'Attendance fetched successfully.'),
        'data' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            'date' => new OA\Schema(type: 'string', format: 'date'),
            'status' => new OA\Schema(type: 'boolean', description: 'true present, false absent'),
        ])),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, ref: '#/components/responses/StudentNotFound')]
    public function attendance() {}

    #[OA\Operation\Post(path: '/guardian/student-profile', operationId: 'guardianStudentProfile', summary: 'A child\'s attendance, this week, fee due and last exam result', tags: ['Guardian'])]
    #[OA\RequestBody(required: true, content: new OA\Schema(type: 'object', required: ['id'], properties: ['id' => new OA\Schema(type: 'integer', description: 'Student id')]))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: [
        'Profile' => new OA\Schema(type: 'object', properties: [
            'Attendance' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: ['date' => new OA\Schema(type: 'string', format: 'date'), 'status' => new OA\Schema(type: 'boolean')])),
            'WeekAttendance' => new OA\Schema(type: 'array', description: 'Monday to Friday of the last week with attendance (this week if none yet); a day without a mark has only `day`', items: new OA\Schema(type: 'object', properties: [
                'day' => new OA\Schema(type: 'string', enum: ['mon', 'tue', 'wed', 'thu', 'fri']),
                'date' => new OA\Schema(type: 'string', format: 'date'),
                'status' => new OA\Schema(type: 'boolean'),
            ])),
            'Fees' => new OA\Schema(type: 'object', properties: [
                'Amount' => new OA\Schema(type: 'number', description: 'Fee due since the last invoice, or the monthly fee when nothing is due'),
                'Paid' => new OA\Schema(type: 'boolean'),
            ]),
        ]),
        'ExamResults' => new OA\Schema(type: ['object', 'null'], description: 'The latest exam remark with its subject results'),
        'ExamGrades' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            'name' => new OA\Schema(type: 'string', example: 'A+'),
            'from_percent' => new OA\Schema(type: 'number'),
            'to_percent' => new OA\Schema(type: 'number'),
        ])),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, ref: '#/components/responses/StudentNotFound')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function studentProfile() {}

    #[OA\Operation\Post(path: '/guardian/fee', operationId: 'guardianFee', summary: 'A child\'s latest fee invoice', tags: ['Guardian'])]
    #[OA\RequestBody(required: true, content: new OA\Schema(type: 'object', required: ['student_id'], properties: ['student_id' => new OA\Schema(type: 'integer')]))]
    #[OA\Response(response: 200, description: 'The invoice, or an empty object when there is none', content: new OA\Schema\Ref('#/components/schemas/Invoice'))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, ref: '#/components/responses/StudentNotFound')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function fee() {}

    #[OA\Operation\Post(path: '/guardian/student-invoices', operationId: 'guardianStudentInvoices', summary: 'Same as POST /guardian/fee (older name)', tags: ['Guardian'])]
    #[OA\RequestBody(required: true, content: new OA\Schema(type: 'object', required: ['student_id'], properties: ['student_id' => new OA\Schema(type: 'integer')]))]
    #[OA\Response(response: 200, description: 'The invoice, or an empty object when there is none', content: new OA\Schema\Ref('#/components/schemas/Invoice'))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, ref: '#/components/responses/StudentNotFound')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function studentInvoices() {}

    #[OA\Operation\Post(path: '/guardian/exams', operationId: 'guardianExams', summary: 'A child\'s results in each exam of a session', tags: ['Guardian'])]
    #[OA\RequestBody(required: true, content: new OA\Schema(type: 'object', required: ['student_id', 'session_id'], properties: [
        'student_id' => new OA\Schema(type: 'integer'),
        'session_id' => new OA\Schema(type: 'integer', description: 'Academic session id'),
    ]))]
    #[OA\Response(response: 200, description: 'Exams, newest first', content: new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
        'id' => new OA\Schema(type: 'integer'),
        'name' => new OA\Schema(type: 'string', example: 'First Term Exam'),
        'student_results' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            'subject' => new OA\Schema(type: 'object', properties: ['id' => new OA\Schema(type: 'integer'), 'name' => new OA\Schema(type: 'string')]),
            'total_obtain_marks' => new OA\Schema(type: ['number', 'null']),
            'percentage' => new OA\Schema(type: 'number'),
            'grade' => new OA\Schema(type: ['string', 'null']),
        ])),
        'total_obtain_marks' => new OA\Schema(type: 'number'),
        'total_marks' => new OA\Schema(type: 'number'),
        'percentage' => new OA\Schema(type: 'number'),
        'grade' => new OA\Schema(type: ['string', 'null']),
    ])))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, ref: '#/components/responses/StudentNotFound')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function exams() {}

    #[OA\Operation\Get(path: '/guardian/quiz/{student_id}', operationId: 'guardianQuiz', summary: 'A child\'s quiz results', tags: ['Guardian'])]
    #[OA\Parameter\Path(name: 'student_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: ['data' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object'))]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, ref: '#/components/responses/StudentNotFound')]
    public function quiz() {}

    #[OA\Operation\Get(path: '/guardian/students/image/{image}', operationId: 'guardianStudentPhoto', summary: 'A child\'s photo', tags: ['Guardian'])]
    #[OA\Parameter\Path(name: 'image', description: 'Student id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'The picture', content: [new OA\MediaType(mediaType: 'image/*', schema: new OA\Schema(type: 'string', format: 'binary'))])]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 404, description: 'No such child, or the child has no photo')]
    public function photo() {}

    #[OA\Operation\Get(path: '/guardian/routines', operationId: 'guardianRoutines', summary: 'The weekly timetable of every class', tags: ['Guardian'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: [
        'Routines' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            'class_id' => new OA\Schema(type: 'integer'),
            'day' => new OA\Schema(type: 'string', example: 'Monday'),
            'from_time' => new OA\Schema(type: 'string', example: '08:00'),
            'to_time' => new OA\Schema(type: 'string', example: '08:40'),
            'subject' => new OA\Schema(type: 'object', properties: ['id' => new OA\Schema(type: 'integer'), 'name' => new OA\Schema(type: 'string')]),
        ])),
        'Classes' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: ['id' => new OA\Schema(type: 'integer'), 'name' => new OA\Schema(type: 'string')])),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    public function routines() {}

    #[OA\Operation\Get(path: '/guardian/noticeboard', operationId: 'guardianNotices', summary: 'Notice board, newest first', tags: ['Guardian'])]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', default: 15))]
    #[OA\Response(response: 200, description: 'One page (no total count)', content: new OA\Schema(type: 'object', properties: [
        'data' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            'id' => new OA\Schema(type: 'integer'),
            'title' => new OA\Schema(type: 'string'),
            'notice' => new OA\Schema(type: 'string'),
            'till_date' => new OA\Schema(type: 'string', format: 'date'),
            'created_at' => new OA\Schema(type: 'string'),
        ])),
        'current_page' => new OA\Schema(type: 'integer'),
        'per_page' => new OA\Schema(type: 'integer'),
        'next_page_url' => new OA\Schema(type: ['string', 'null']),
        'prev_page_url' => new OA\Schema(type: ['string', 'null']),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    public function notices() {}
}
