<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json(
            $this->auth->login('admin', $data['login'], $data['password'], $data['device_name'] ?? 'admin-app', $request->ip())
        );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        $u = $request->user();

        return response()->json(['data' => [
            'uuid' => $u->uuid, 'name' => $u->name, 'email' => $u->email,
            'roles' => $u->getRoleNames()->values(),
        ]]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);
        $this->auth->changePassword($request->user(), $data['current_password'], $data['password'], $request->user()->currentAccessToken()->id);

        return response()->json(['message' => 'Password changed.']);
    }
}
