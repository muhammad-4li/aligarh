<?php

namespace App\Http\Resources\Spa\Students;

use App\Support\Dates;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything the student profile and the printable admission form show.
 * Fee amounts are sent only to users who can see fees.
 *
 * @mixin \App\Model\Student
 */
class StudentProfileResource extends JsonResource
{
    public function __construct($resource, private bool $withFees = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $birth = Dates::iso($this->getRawOriginal('date_of_birth'));
        $guardian = $this->Guardian;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'father_name' => $this->father_name,
            'gr_no' => $this->gr_no,
            'gender' => $this->gender,
            'religion' => $this->religion,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'date_of_birth' => $birth,
            'date_of_birth_in_words' => $birth ? CarbonImmutable::parse($birth)->format('l jS \\of F Y') : null,
            'place_of_birth' => $this->place_of_birth,
            'date_of_admission' => Dates::iso($this->getRawOriginal('date_of_admission')),
            'date_of_enrolled' => Dates::iso($this->getRawOriginal('date_of_enrolled')),
            'receipt_no' => $this->receipt_no,
            'last_school' => $this->last_school,
            'seeking_class' => $this->seeking_class,
            'class' => $this->StdClass ? ['id' => $this->StdClass->id, 'name' => $this->StdClass->name] : null,
            'section' => $this->Section ? ['id' => $this->Section->id, 'name' => $this->Section->name] : null,
            'active' => (bool) $this->active,
            'date_of_leaving' => Dates::iso($this->getRawOriginal('date_of_leaving')),
            'cause_of_leaving' => $this->cause_of_leaving,
            'photo_url' => $this->image_dir ? url("spa-api/v1/students/{$this->id}/photo") : null,
            'guardian' => $guardian ? [
                'id' => $guardian->id,
                'name' => $guardian->name,
                'relation' => $this->guardian_relation,
                'phone' => $guardian->phone,
                'email' => $guardian->email,
                'profession' => $guardian->profession,
                // Brothers and sisters in this school.
                'siblings' => $guardian->Students
                    ->where('id', '!=', $this->id)
                    ->values()
                    ->map(fn ($sibling) => [
                        'id' => $sibling->id,
                        'name' => $sibling->name,
                        'gr_no' => $sibling->gr_no,
                        'class' => $sibling->StdClass?->name,
                        'active' => (bool) $sibling->active,
                    ]),
            ] : null,
            'certificates' => $this->Certificates->map(fn ($certificate) => ['id' => $certificate->id, 'title' => $certificate->title])->values(),
            'has_parent_interview' => $this->ParentInterview !== null,
            'fees' => $this->when($this->withFees, fn () => [
                'tuition_fee' => Money::toApi($this->tuition_fee),
                'discount' => Money::toApi($this->discount),
                'monthly_fee' => Money::toApi($this->net_amount),
                'late_fee' => Money::toApi($this->late_fee),
                'additional' => $this->AdditionalFee->map(fn ($fee) => [
                    'name' => $fee->fee_name,
                    'amount' => Money::toApi($fee->amount),
                    'one_time' => (bool) $fee->onetime,
                    'active' => (bool) $fee->active,
                ])->values(),
            ]),
        ];
    }
}
