<?php

namespace App\Http\Resources\Spa\Guardians;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Model\Guardian */
class GuardianListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'address' => $this->address ?: null,
            'profession' => $this->profession ?: null,
            'children_studying' => (int) $this->studying_count,
            'children' => (int) $this->students_count,
        ];
    }
}
