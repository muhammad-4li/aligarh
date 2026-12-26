<?php

namespace App\Http\Controllers\Spa\V1\Admin;

use App\Http\Controllers\Controller;
use App\Model\NotificationsSetting;
use App\Model\Role;
use App\Model\SystemInvoice;
use App\OpenApi\Spa\DisplaySettingsInput;
use App\OpenApi\Spa\GeneralSettingsInput;
use App\OpenApi\Spa\IntegrationSettingsInput;
use App\OpenApi\Spa\ModuleSettingsInput;
use App\OpenApi\Spa\ModuleSettingsResponse;
use App\OpenApi\Spa\NotificationSettingsInput;
use App\OpenApi\Spa\SchoolSettingsResponse;
use App\Services\PermissionDependencyService;
use App\Support\DateFormats;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/**
 * System settings (D34): the school's details and print-out options, email/SMS/WhatsApp connections,
 * which alerts go by which channel, and which modules the school uses. Saved in the school's
 * system_info, in the same shape the classic screen saves. Passwords, API tokens and secrets are
 * never sent back: the page only learns whether one is saved, and an empty one keeps what is saved.
 */
class SettingsController extends Controller
{
    private const ALERTS = [
        'student_attendance' => 'Student attendance',
        'teacher_attendance' => 'Teacher attendance',
        'employee_attendance' => 'Employee attendance',
        'send_msg' => 'Messages',
    ];

    public function __construct(private PermissionDependencyService $modules) {}

    #[OA\Operation\Get(path: '/settings', operationId: 'schoolSettings', summary: 'The school\'s settings', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Put(path: '/settings/general', operationId: 'updateGeneralSettings', summary: 'Save the school\'s details and print-out options', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(GeneralSettingsInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function general(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_no' => ['nullable', 'string', 'max:64'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_address' => ['required', 'string', 'max:255'],
            'bank_account_no' => ['required', 'string', 'max:64'],
            'chalan_term_and_Condition' => ['nullable', 'string', 'max:1000'],
            'show_chalan_terms' => ['required', 'boolean'],
            'show_bank_copy' => ['required', 'boolean'],
            'show_chalan_barcode' => ['required', 'boolean'],
            'percentage_decimal_places' => ['required', 'integer', 'min:0', 'max:4'],
        ]);

        $this->merge(['general' => [
            'name' => $data['name'], 'title' => $data['title'], 'address' => $data['address'],
            'contact_name' => $data['contact_name'] ?? null, 'contact_no' => $data['contact_no'] ?? null, 'contact_email' => $data['contact_email'] ?? null,
            'chalan_term_and_Condition' => $data['chalan_term_and_Condition'] ?? null,
            'show_chalan_terms' => (bool) $data['show_chalan_terms'], 'show_bank_copy' => (bool) $data['show_bank_copy'], 'show_chalan_barcode' => (bool) $data['show_chalan_barcode'],
            'percentage_decimal_places' => (int) $data['percentage_decimal_places'],
            'bank' => ['name' => $data['bank_name'], 'address' => $data['bank_address'], 'account_no' => $data['bank_account_no']],
        ]]);

        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Put(path: '/settings/display', operationId: 'updateDisplaySettings', summary: 'Choose how dates and times are shown', description: 'Patterns are the front end\'s (dayjs). Only the listed ones are accepted.', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(DisplaySettingsInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function display(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date_format' => ['required', 'string', Rule::in(array_keys(DateFormats::DATE))],
            'time_format' => ['required', 'string', Rule::in(array_keys(DateFormats::TIME))],
        ], ['date_format.in' => 'Choose one of the date formats listed.', 'time_format.in' => 'Choose 12-hour or 24-hour time.']);
        $this->merge(['general' => ['date_format' => $data['date_format'], 'time_format' => $data['time_format']]]);

        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Post(path: '/settings/logo', operationId: 'uploadLogo', summary: 'Upload the school logo', description: 'multipart/form-data with `logo` (JPG or PNG, 100 KB at most).', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate(['logo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:100']], ['logo.max' => 'The logo must be 100 KB or smaller.']);
        $tenant = tenancy()->tenant;
        $this->removeLogoFile($tenant);
        $file = $request->file('logo');
        $name = 'logo_' . $tenant->id . '.' . strtolower($file->getClientOriginalExtension());
        Storage::disk('public')->put($name, File::get($file));
        $this->merge(['general' => ['logo' => $name]]);

        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Delete(path: '/settings/logo', operationId: 'removeLogo', summary: 'Remove the school logo', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'Removed', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function removeLogo(): JsonResponse
    {
        $this->removeLogoFile(tenancy()->tenant);
        $this->merge(['general' => ['logo' => null]]);

        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Put(path: '/settings/integrations', operationId: 'updateIntegrationSettings', summary: 'Save the email, SMS and WhatsApp connections', description: 'An empty password, token or secret keeps the one saved.', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(IntegrationSettingsInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function integrations(Request $request): JsonResponse
    {
        $data = $request->validate([
            'smtp.mailer' => ['nullable', 'string', 'max:32'],
            'smtp.host' => ['nullable', 'string', 'max:255'],
            'smtp.port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp.from_address' => ['nullable', 'email', 'max:255'],
            'smtp.username' => ['nullable', 'string', 'max:255'],
            'smtp.password' => ['nullable', 'string', 'max:255'],
            'smtp.encryption' => ['nullable', 'in:tls,ssl'],
            'sms.provider' => ['nullable', 'in:lifetimesms'],
            'sms.url' => ['nullable', 'url', 'max:255'],
            'sms.api_token' => ['nullable', 'string', 'max:255'],
            'sms.api_secret' => ['nullable', 'string', 'max:255'],
            'sms.sender' => ['nullable', 'string', 'min:3', 'max:11', 'regex:/^\S+$/'],
            'whatsapp.provider' => ['nullable', 'in:whatsapp business'],
            'whatsapp.url' => ['nullable', 'url', 'max:255'],
            'whatsapp.api_token' => ['nullable', 'string', 'max:1000'],
            'whatsapp.phone_id' => ['nullable', 'string', 'max:64'],
            'whatsapp.type' => ['nullable', 'string', 'max:32'],
        ], ['sms.sender.min' => 'The sender name must be 3 to 11 characters with no spaces.', 'sms.sender.max' => 'The sender name must be 3 to 11 characters with no spaces.', 'sms.sender.regex' => 'The sender name must be 3 to 11 characters with no spaces.']);

        $saved = $this->info();
        $update = [];
        $secrets = ['smtp' => ['password'], 'sms' => ['api_token', 'api_secret'], 'whatsapp' => ['api_token']];
        foreach (['smtp', 'sms', 'whatsapp'] as $channel) {
            if (! array_key_exists($channel, $data)) {
                continue;
            }
            $values = $data[$channel];
            foreach ($secrets[$channel] as $secret) {
                if (($values[$secret] ?? '') === '' || $values[$secret] === null) {
                    $values[$secret] = $saved[$channel][$secret] ?? null;
                }
            }
            $update[$channel] = $values;
        }
        if ($update) {
            $this->merge($update);
        }

        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Put(path: '/settings/notifications', operationId: 'updateNotificationSettings', summary: 'Choose which alerts go by email, SMS or WhatsApp', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(NotificationSettingsInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SchoolSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function notifications(Request $request): JsonResponse
    {
        $data = $request->validate([
            'alerts' => ['required', 'array'],
            'alerts.*.id' => ['required', 'integer', Rule::exists('notifications_settings', 'id')],
            'alerts.*.mail' => ['required', 'boolean'],
            'alerts.*.sms' => ['required', 'boolean'],
            'alerts.*.whatsapp' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($data) {
            foreach ($data['alerts'] as $alert) {
                NotificationsSetting::query()->whereKey($alert['id'])->update([
                    'mail' => $alert['mail'] ? 1 : 0, 'sms' => $alert['sms'] ? 1 : 0, 'whatsapp' => $alert['whatsapp'] ? 1 : 0,
                ]);
            }
        });

        return response()->json(['data' => $this->toApi()]);
    }

    #[OA\Operation\Get(path: '/settings/modules', operationId: 'moduleSettings', summary: 'Every permission by module, and which ones the school uses', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ModuleSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function moduleSettings(): JsonResponse
    {
        return response()->json(['data' => $this->modulesToApi()]);
    }

    #[OA\Operation\Put(path: '/settings/modules', operationId: 'updateModuleSettings', summary: 'Choose which modules the school uses', description: 'Roles lose permissions that are switched off, as on the classic screen.', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ModuleSettingsInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(ModuleSettingsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function updateModules(Request $request): JsonResponse
    {
        $known = $this->modules->getDefaultAllowedPermissions();
        $data = $request->validate(['permissions' => ['present', 'array'], 'permissions.*' => ['string', Rule::in($known)]]);

        DB::transaction(function () use ($data) {
            $tenant = tenancy()->tenant;
            $info = $tenant->system_info ?? [];
            $info['allowed_module_permissions'] = array_values(array_unique($data['permissions']));
            $tenant->fill(['system_info' => $info])->save();

            $allowed = $this->modules->getTenantAllowedPermissionsWithDependencies();
            foreach (Role::query()->where('name', '!=', 'Developer')->get() as $role) {
                $role->syncPermissions(array_values(array_intersect($role->permissions->pluck('name')->all(), $allowed)));
            }
        });

        return response()->json(['data' => $this->modulesToApi()]);
    }

    private function modulesToApi(): array
    {
        $labels = $this->modules->buildPermissionLabelMap();
        $groups = [];
        foreach (config('permission.permissions', []) as $module => $items) {
            $groups[] = ['module' => (string) $module, 'permissions' => collect(array_keys($items))->filter(fn ($name) => is_string($name))
                ->map(fn (string $name) => ['name' => $name, 'label' => $labels[$name] ?? $name, 'needs' => []])->values()->all()];
        }

        return ['groups' => $groups, 'allowed' => array_values($this->modules->getTenantAllowedPermissions())];
    }

    private function info(): array
    {
        return array_merge_recursive_distinct(config('systemInfo', []), tenancy()->tenant->system_info ?? []);
    }

    private function merge(array $update): void
    {
        $tenant = tenancy()->tenant;
        $tenant->fill(['system_info' => array_merge_recursive_distinct($tenant->system_info ?? [], $update)])->save();
    }

    private function removeLogoFile($tenant): void
    {
        $logo = $tenant->system_info['general']['logo'] ?? null;
        if ($logo && Storage::disk('public')->exists($logo)) {
            Storage::disk('public')->delete($logo);
        }
    }

    private function toApi(): array
    {
        $info = $this->info();
        $general = $info['general'] ?? [];
        $filled = fn ($value) => $value !== null && $value !== '';
        $alerts = NotificationsSetting::query()->orderBy('id')->get();

        return [
            'general' => [
                'name' => $general['name'] ?? '', 'title' => $general['title'] ?? '', 'address' => $general['address'] ?? '',
                'contact_name' => $general['contact_name'] ?? null, 'contact_no' => $general['contact_no'] ?? null, 'contact_email' => $general['contact_email'] ?? null,
                'bank_name' => $general['bank']['name'] ?? '', 'bank_address' => $general['bank']['address'] ?? '', 'bank_account_no' => $general['bank']['account_no'] ?? '',
                'chalan_term_and_Condition' => $general['chalan_term_and_Condition'] ?? null,
                'show_chalan_terms' => (bool) ($general['show_chalan_terms'] ?? false), 'show_bank_copy' => (bool) ($general['show_bank_copy'] ?? false),
                'show_chalan_barcode' => (bool) ($general['show_chalan_barcode'] ?? false), 'percentage_decimal_places' => (int) ($general['percentage_decimal_places'] ?? 2),
                'logo_url' => ! empty($general['logo']) ? url('system-setting/logo') . '?v=' . substr(md5($general['logo'] . tenancy()->tenant->updated_at), 0, 8) : null,
            ],
            'display' => DateFormats::current(),
            'plan' => [
                'student_capacity' => isset($general['student_capacity']) ? (int) $general['student_capacity'] : null,
                'validity' => $general['validity'] ?? null,
                'available_sms' => isset($general['available_sms']) ? (int) $general['available_sms'] : null,
                'sms_validity' => $general['sms_validity'] ?? null,
            ],
            'integrations' => [
                'smtp' => [
                    'mailer' => $info['smtp']['mailer'] ?? null, 'host' => $info['smtp']['host'] ?? null, 'port' => isset($info['smtp']['port']) && $info['smtp']['port'] !== '' ? (int) $info['smtp']['port'] : null,
                    'from_address' => $info['smtp']['from_address'] ?? null, 'username' => $info['smtp']['username'] ?? null, 'encryption' => ($info['smtp']['encryption'] ?? null) ?: null,
                    'has_password' => $filled($info['smtp']['password'] ?? null),
                ],
                'sms' => [
                    'provider' => ($info['sms']['provider'] ?? null) ?: null, 'url' => $info['sms']['url'] ?? null, 'sender' => $info['sms']['sender'] ?? null,
                    'has_api_token' => $filled($info['sms']['api_token'] ?? null), 'has_api_secret' => $filled($info['sms']['api_secret'] ?? null),
                ],
                'whatsapp' => [
                    'provider' => ($info['whatsapp']['provider'] ?? null) ?: null, 'url' => $info['whatsapp']['url'] ?? null, 'phone_id' => $info['whatsapp']['phone_id'] ?? null,
                    'type' => $info['whatsapp']['type'] ?? null, 'has_api_token' => $filled($info['whatsapp']['api_token'] ?? null),
                ],
            ],
            'alerts' => $alerts->map(fn (NotificationsSetting $alert) => [
                'id' => $alert->id, 'name' => $alert->name, 'label' => self::ALERTS[$alert->name] ?? ucfirst(str_replace('_', ' ', $alert->name)),
                'mail' => (bool) $alert->mail, 'sms' => (bool) $alert->sms, 'whatsapp' => (bool) $alert->whatsapp,
            ])->values(),
            'invoices' => SystemInvoice::query()->orderByDesc('billing_month')->get()->map(fn (SystemInvoice $invoice) => [
                'id' => $invoice->id, 'month' => substr((string) $invoice->getRawOriginal('billing_month'), 0, 7), 'amount' => Money::toApi($invoice->amount),
                'status' => $invoice->status, 'paid_on' => $invoice->getRawOriginal('date_of_payment') ?: null,
            ])->values(),
        ];
    }
}
