<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Models\Setting;

class ContactController extends Controller
{
    public function __invoke()
    {
        return response()->json(['data' => [
            'email' => Setting::get('contact_email'),
            'whatsapp' => Setting::get('contact_whatsapp'),
            'whatsapp_message' => Setting::get('contact_whatsapp_message'),
            'office_hours' => Setting::get('office_hours'),
        ]]);
    }
}
