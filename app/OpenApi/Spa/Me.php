<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** What the app needs after sign-in. */
#[OA\Schema(component: 'Me', required: ['user', 'school', 'academic_session', 'academic_sessions', 'permissions'])]
class Me
{
    #[OA\Schema(ref: MeUser::class)]
    public MeUser $user;

    #[OA\Schema(ref: MeSchool::class)]
    public MeSchool $school;

    /** The session the user works in now. */
    #[OA\Schema(ref: AcademicSession::class)]
    public ?AcademicSession $academic_session;

    /** Sessions the user may switch to. */
    #[OA\Schema\Items(ref: AcademicSession::class)]
    public array $academic_sessions;

    /** Permission names (legacy route names) the user can use in this school. */
    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'), example: ['dashboard', 'students.index'])]
    public array $permissions;

    /** What each kind of upload accepts: { photo: { max_kb, types }, logo: { max_kb, types } }. */
    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'object', required: ['max_kb', 'types'], properties: ['max_kb' => new OA\Schema(type: 'integer'), 'types' => new OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]))]
    public array $uploads;

    /** Set while someone with "log in as" is acting as this user: the person to go back to. */
    #[OA\Schema(type: 'object', nullable: true, required: ['id', 'name'], properties: ['id' => new OA\Schema(type: 'integer'), 'name' => new OA\Schema(type: 'string')])]
    public ?array $acting_for;
}
