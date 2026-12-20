<?php

namespace App\Http\Resources\Spa\Students;

use App\Support\Dates;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the students list. `class` is the student's class in the session being viewed
 * (from academic_session_history); `fee_status` is sent only to users who can see fees.
 *
 * @mixin \App\Model\Student
 */
class StudentListResource extends JsonResource
{
    public function __construct($resource, private bool $withFees = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $sessionClassId = (int) ($this->session_class_id ?? $this->class_id);
        $sameClass = $sessionClassId === (int) $this->class_id;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'father_name' => $this->father_name,
            'gr_no' => $this->gr_no,
            'gender' => $this->gender,
            'phone' => $this->phone,
            'class' => $this->sessionClass ? ['id' => $this->sessionClass->id, 'name' => $this->sessionClass->name] : null,
            // The section is known only for the student's current class.
            'section' => $sameClass && $this->Section ? ['id' => $this->Section->id, 'name' => $this->Section->name] : null,
            'guardian' => $this->Guardian ? ['id' => $this->Guardian->id, 'name' => $this->Guardian->name] : null,
            'date_of_admission' => Dates::iso($this->getRawOriginal('date_of_admission')),
            'active' => (bool) $this->active,
            'photo_url' => $this->image_dir ? url("spa-api/v1/students/{$this->id}/photo") : null,
            'monthly_fee' => $this->when($this->withFees, fn () => Money::toApi($this->net_amount)),
            'fee_status' => $this->when($this->withFees, fn () => $this->feeStatus()),
        ];
    }

    /** From the latest invoice: paid, unpaid, or none yet. */
    private function feeStatus(): string
    {
        $invoice = $this->lastInvoice;
        if (! $invoice) {
            return 'none';
        }

        return $invoice->paid_amount > 0 ? 'paid' : 'unpaid';
    }
}
