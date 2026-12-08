<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'fcm_token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'in:android,ios'],
        ]);

        Device::updateOrCreate(['fcm_token' => $data['fcm_token']], [
            'user_id' => $request->user()->id,
            'platform' => $data['platform'] ?? null,
            'app' => 'student',
            'last_seen_at' => now(),
        ]);

        return response()->json(['message' => 'Device registered.'], 201);
    }

    public function destroy(Request $request, string $token)
    {
        Device::where('user_id', $request->user()->id)->where('fcm_token', $token)->delete();

        return response()->json(['message' => 'Device removed.']);
    }
}
