<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public const KEYS = [
        'contact_email', 'contact_whatsapp', 'contact_whatsapp_message', 'office_hours',
    ];

    public function show()
    {
        return response()->json(['data' => collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)])]);
    }

    public function update(Request $request, AuditService $audit)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_whatsapp' => ['nullable', 'regex:/^\+[1-9]\d{6,14}$/'],
            'contact_whatsapp_message' => ['nullable', 'string', 'max:500'],
            'office_hours' => ['nullable', 'string', 'max:500'],
        ]);
        foreach ($data as $k => $v) {
            Setting::put($k, $v);
        }
        $audit->log('settings.updated', $request->user(), null, null, array_keys($data));

        return $this->show();
    }
}
