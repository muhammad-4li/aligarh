<?php

namespace App\Http\Resources\Spa\Enquiries;

use App\Support\Dates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Model\VisitorStudent */
class EnquiryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'father_name' => $this->father_name,
            'gender' => $this->gender,
            'class' => $this->StdClass ? ['id' => $this->StdClass->id, 'name' => $this->StdClass->name] : null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'date_of_visiting' => Dates::iso($this->getRawOriginal('date_of_visiting')),
            'date_of_birth' => Dates::iso($this->getRawOriginal('date_of_birth')),
            'place_of_birth' => $this->place_of_birth ?: null,
            'religion' => $this->religion ?: null,
            'address' => $this->address ?: null,
            'last_school' => $this->last_school ?: null,
            'seeking_class' => $this->seeking_class ?: null,
            'remarks' => $this->remarks ?: null,
            // Set once the child is admitted from this enquiry.
            'student' => $this->student_id ? ['id' => (int) $this->student_id, 'name' => $this->admitted_name ?? null] : null,
        ];
    }
}
