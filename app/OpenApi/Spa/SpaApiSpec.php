<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/**
 * OpenAPI document for the new screens' API (/spa-api/v1), generated from PHP attributes:
 *     php artisan l5-swagger:generate spa
 * Operations are documented on the controllers in App\Http\Controllers\Spa\V1,
 * shared schemas and responses live in this folder.
 */
#[OA\OpenApi(version: '3.1.0')]
#[OA\Info(
    title: 'Aligarh SPA API',
    version: '1.0.0',
    description: <<<'TXT'
        API used by the new single-page app on each school's own domain.

        Sign-in is by session cookie (same as the old screens). Send the XSRF-TOKEN cookie
        back in the X-XSRF-TOKEN header on POST, PUT, PATCH and DELETE.

        Errors are always JSON: 401 not signed in, 403 no permission, 404 not found,
        419 expired form token, 422 validation (`message` and `errors`), 429 too many tries.
        Money is sent as a string with 2 decimals ("1500.00") and dates as YYYY-MM-DD.
        TXT,
)]
#[OA\Security\Requirement(scheme: 'session')]
#[OA\Server(url: '/spa-api/v1', description: 'The school you are signed in to')]
#[OA\Security\Scheme\ApiKey(component: 'session', name: 'laravel_session', in: 'cookie', description: 'Session cookie set by POST /auth/login')]
#[OA\Tag(name: 'Auth', description: 'Sign in, sign out, forgotten password')]
#[OA\Tag(name: 'Me', description: 'The signed-in user: profile, working session, password')]
#[OA\Tag(name: 'Dashboard', description: 'Figures for the start page')]
#[OA\Tag(name: 'Students', description: 'Students of the academic session')]
#[OA\Tag(name: 'Lookups', description: 'Option lists for filters and forms')]
#[OA\Tag(name: 'Guardians', description: 'Parents and other guardians')]
#[OA\Tag(name: 'Enquiries', description: 'Admission enquiries from families')]
#[OA\Tag(name: 'Academics', description: 'Classes, sections, subjects, sessions and exam grades')]
#[OA\Tag(name: 'Staff', description: 'Teachers and employees')]
#[OA\Tag(name: 'Attendance', description: 'Daily attendance, monthly sheets and leave')]
#[OA\Tag(name: 'Timetable', description: 'Weekly periods of each section and teacher')]
#[OA\Tag(name: 'Exams', description: 'Exams, marks, results and quizzes')]
#[OA\Tag(name: 'Performance', description: 'Monthly ratings and the performance reports')]
#[OA\Tag(name: 'Fees', description: 'Fee invoices, payments and fee settings')]
#[OA\Tag(name: 'Finance', description: 'Expenses, vendors, stock items and purchase vouchers')]
#[OA\Tag(name: 'Library', description: 'Library books')]
#[OA\Tag(name: 'Communication', description: 'Notice board, messages, message logs and notifications')]
#[OA\Tag(name: 'Administration', description: 'Staff sign-ins, roles and system settings')]
class SpaApiSpec {}
