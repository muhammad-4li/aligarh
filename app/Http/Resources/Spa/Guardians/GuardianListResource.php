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
            'studying' => $this->relationLoaded('ActiveStudents')
                ? $this->ActiveStudents->map(fn ($student) => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'class' => trim(($student->StdClass?->name ?? '') . ' ' . ($student->Section?->name ?? '')) ?: null,
                    'photo_url' => $student->image_dir ? url("spa-api/v1/students/{$student->id}/photo") : null,
                ])->values()->all()
                : [],
        ];
    }
}
