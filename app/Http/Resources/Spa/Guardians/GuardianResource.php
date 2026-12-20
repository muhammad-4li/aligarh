<?php

namespace App\Http\Resources\Spa\Guardians;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A guardian with their children. Fees appear only for users who see fees.
 *
 * @mixin \App\Model\Guardian
 */
class GuardianResource extends JsonResource
{
    public function __construct($resource, private bool $withFees = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $children = $this->Students->sortBy([['active', 'desc'], ['name', 'asc']])->values();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'address' => $this->address ?: null,
            'profession' => $this->profession ?: null,
            // Stored as text in the classic screens; only a whole number is shown.
            'income' => is_numeric($this->income) ? Money::toApi((int) $this->income) : null,
            'children' => $children->map(fn ($student) => [
                'id' => $student->id,
                'name' => $student->name,
                'gr_no' => $student->gr_no,
                'relation' => $student->guardian_relation ?: null,
                'gender' => $student->gender,
                'class' => $student->StdClass ? ['id' => $student->StdClass->id, 'name' => $student->StdClass->name] : null,
                'section' => $student->Section ? ['id' => $student->Section->id, 'name' => $student->Section->name] : null,
                'active' => (bool) $student->active,
                'photo_url' => $student->image_dir ? url("spa-api/v1/students/{$student->id}/photo") : null,
                'monthly_fee' => $this->when($this->withFees, fn () => Money::toApi($student->net_amount)),
            ])->all(),
            'monthly_fee_total' => $this->when(
                $this->withFees,
                fn () => Money::toApi((int) $children->where('active', true)->sum('net_amount')),
            ),
        ];
    }
}
