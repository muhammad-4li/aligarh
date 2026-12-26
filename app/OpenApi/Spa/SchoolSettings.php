<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SchoolSettings', required: ['general', 'display', 'plan', 'integrations', 'alerts', 'invoices'])]
class SchoolSettings
{
    #[OA\Property]
    public GeneralSettings $general;

    #[OA\Property]
    public DisplaySettings $display;

    #[OA\Property]
    public PlanSettings $plan;

    #[OA\Property]
    public IntegrationSettings $integrations;

    #[OA\Schema\Items(ref: AlertSetting::class)]
    public array $alerts;

    #[OA\Schema\Items(ref: SystemInvoiceRow::class)]
    public array $invoices;
}
