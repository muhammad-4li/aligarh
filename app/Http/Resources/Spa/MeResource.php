<?php

namespace App\Http\Resources\Spa;

use App\Http\Controllers\Spa\V1\Admin\LoginAsController;
use App\Model\AcademicSession;
use App\Model\User;
use App\Services\Files\Images;
use App\Support\DateFormats;
use App\Support\Dates;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything the SPA needs after login: who the user is, the school, the academic
 * session they work in, and the permission names they can use.
 *
 * @mixin \App\Model\User
 */
class MeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $info = tenancy()->tenant?->system_info ?? [];
        $general = array_merge(config('systemInfo.general', []), $info['general'] ?? []);

        $sessions = AcademicSession::query()
            ->whereIn('id', array_map('intval', (array) $this->allow_session))
            ->orderByDesc('id')
            ->get();

        return [
            'user' => [
                'id' => $this->id,
                'name' => $this->name,
                'email' => $this->email,
                'type' => $this->user_type,
                'is_developer' => app(Permissions::class)->isDeveloper($this->resource),
            ],
            'school' => [
                'id' => tenancy()->tenant?->getTenantKey(),
                'name' => $general['name'] ?? null,
                'title' => $general['title'] ?? null,
                'logo_url' => ! empty($general['logo']) ? url('system-setting/logo') : null,
                ...DateFormats::current(),
            ],
            'academic_session' => $this->sessionPayload($sessions->firstWhere('id', (int) $this->academic_session)),
            'academic_sessions' => $sessions->map(fn ($session) => $this->sessionPayload($session))->values(),
            'permissions' => app(Permissions::class)->namesFor($this->resource),
            // What the upload boxes accept (config/files.php), so the page says the same as the server.
            'uploads' => Images::limits(),
            // Set while someone with "log in as" is acting as this user (D36).
            'acting_for' => $this->actingFor($request),
        ];
    }

    private function actingFor(Request $request): ?array
    {
        $id = $request->hasSession() ? $request->session()->get(LoginAsController::SESSION_KEY) : null;
        $original = $id ? User::query()->find($id, ['id', 'name']) : null;

        return $original ? ['id' => $original->id, 'name' => $original->name] : null;
    }

    private function sessionPayload(?AcademicSession $session): ?array
    {
        if (! $session) {
            return null;
        }

        return [
            'id' => $session->id,
            'title' => $session->title,
            'start' => Dates::iso($session->getRawOriginal('start')),
            'end' => Dates::iso($session->getRawOriginal('end')),
        ];
    }
}
