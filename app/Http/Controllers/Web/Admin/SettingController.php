<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Api\V1\Admin\SettingController as ApiSettings;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'values' => collect(ApiSettings::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
            'currencies' => env('ALLOWED_CURRENCIES', 'CHF,EUR,INR'),
        ]);
    }

    public function update(Request $request, AuditService $audit)
    {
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

        return back()->with('status', 'Settings saved.');
    }
}
