<?php

namespace App\OpenApi\Mobile;

use OpenApi\Spec as OA;

/** Shapes shared by several operations. Records are the database rows, so they carry more fields than listed. */
#[OA\Components(schemas: [
    new OA\Schema(component: 'LoginInput', required: ['user_id', 'password'], type: 'object', properties: [
        'user_id' => new OA\Schema(type: 'string', minLength: 4, maxLength: 255, description: 'The sign-in name given by the school', example: 'tariq.guardian'),
        'password' => new OA\Schema(type: 'string', minLength: 6, maxLength: 255, example: 'secret123'),
    ]),
    new OA\Schema(component: 'User', type: 'object', description: 'The sign-in. The password is never included.', properties: [
        'id' => new OA\Schema(type: 'integer'),
        'name' => new OA\Schema(type: 'string', description: 'Sign-in name'),
        'email' => new OA\Schema(type: ['string', 'null']),
        'user_type' => new OA\Schema(type: 'string', enum: ['guardian', 'teacher', 'employee']),
        'foreign_id' => new OA\Schema(type: 'integer', description: 'The guardian, teacher or employee the sign-in belongs to'),
        'active' => new OA\Schema(type: 'integer', enum: [0, 1]),
    ]),
    new OA\Schema(component: 'Guardian', type: 'object', properties: [
        'id' => new OA\Schema(type: 'integer'),
        'name' => new OA\Schema(type: 'string', example: 'Tariq Mehmood'),
        'email' => new OA\Schema(type: ['string', 'null']),
        'phone' => new OA\Schema(type: ['string', 'null'], description: 'Digits; older records send it as a number'),
        'address' => new OA\Schema(type: ['string', 'null']),
        'profession' => new OA\Schema(type: ['string', 'null']),
    ]),
    new OA\Schema(component: 'Student', type: 'object', description: 'The student record', properties: [
        'id' => new OA\Schema(type: 'integer'),
        'name' => new OA\Schema(type: 'string', example: 'Ali Tariq'),
        'father_name' => new OA\Schema(type: ['string', 'null']),
        'gr_no' => new OA\Schema(type: 'string', example: 'GR-101'),
        'class_id' => new OA\Schema(type: 'integer'),
        'section_id' => new OA\Schema(type: 'integer'),
        'guardian_id' => new OA\Schema(type: 'integer'),
        'gender' => new OA\Schema(type: ['string', 'null']),
        'date_of_birth' => new OA\Schema(type: ['string', 'null'], description: 'DD/MM/YYYY', example: '10/03/2017'),
        'tuition_fee' => new OA\Schema(type: 'number'),
        'net_amount' => new OA\Schema(type: 'number', description: 'Monthly fee after discount'),
        'discount' => new OA\Schema(type: 'number'),
        'active' => new OA\Schema(type: 'integer', enum: [0, 1]),
        'image_url' => new OA\Schema(type: ['string', 'null']),
        'std_class' => new OA\Schema(type: 'object', properties: ['id' => new OA\Schema(type: 'integer'), 'name' => new OA\Schema(type: 'string', example: 'Class 1')]),
    ]),
    new OA\Schema(component: 'Invoice', type: 'object', description: 'A fee invoice with its lines', properties: [
        'id' => new OA\Schema(type: 'integer'),
        'student_id' => new OA\Schema(type: 'integer'),
        'payment_month' => new OA\Schema(type: 'string'),
        'total_amount' => new OA\Schema(type: 'number'),
        'net_amount' => new OA\Schema(type: 'number'),
        'paid_amount' => new OA\Schema(type: ['number', 'null']),
        'invoice_detail' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            'fee_name' => new OA\Schema(type: 'string'),
            'amount' => new OA\Schema(type: 'number'),
        ])),
    ]),
    new OA\Schema(component: 'AttendanceMark', type: 'object', description: 'Answer to a scan: who was marked present and when', properties: [
        'data' => new OA\Schema(type: 'object', description: 'The student, teacher or employee record'),
        'time_stamp' => new OA\Schema(type: 'string', example: '2025-10-20 08:05:12'),
        'image_base64' => new OA\Schema(type: 'string', description: 'Photo as a data URL, or empty'),
    ]),
])]
class Schemas {}
