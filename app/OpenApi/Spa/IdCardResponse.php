<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'IdCardResponse', required: ['data'])]
class IdCardResponse
{
    #[OA\Schema(type: 'object', required: ['student', 'school'], properties: [
        new OA\Property(property: 'student', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'father_name', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'gr_no', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'class', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'section', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'session', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'address', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'phone', schema: new OA\Schema(type: ['string', 'null'], description: 'The guardian\'s, or else the student\'s')),
            new OA\Property(property: 'issued_on', schema: new OA\Schema(type: ['string', 'null'], format: 'date')),
            new OA\Property(property: 'photo_url', schema: new OA\Schema(type: ['string', 'null'])),
        ])),
        new OA\Property(property: 'school', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'address', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'phone', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'logo_url', schema: new OA\Schema(type: ['string', 'null'])),
        ])),
    ])]
    public array $data;
}
