<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthService
{
    /** Issue a token for the given app ('student' | 'admin'). The same generic error is used for every failure. */
    public function login(string $app, string $login, string $password, string $deviceName, ?string $ip = null): array
    {
        $user = User::query()
            ->where(fn ($q) => $q->where('email', $login)->orWhere('phone', $login))
            ->first();

        $roles = $app === 'student' ? [Role::Student->value] : [Role::SuperAdmin->value, Role::Admin->value];

        $ok = $user && Hash::check($password, $user->password) && $user->hasAnyRole($roles);
        if (! $ok) {
            Log::info('Failed API login', ['app' => $app, 'ip' => $ip]);
            throw new ApiException('unauthenticated', 'Invalid credentials.', 401);
        }
        if (! $user->isActive()) {
            throw new ApiException('account_inactive', 'Account is inactive.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        Log::info('API login', ['app' => $app, 'user' => $user->uuid, 'ip' => $ip]);

        $expires = $app === 'student'
            ? now()->addDays((int) env('SANCTUM_STUDENT_TOKEN_DAYS', 30))
            : now()->addHours((int) env('SANCTUM_ADMIN_TOKEN_HOURS', 12));

        $token = $user->createToken($deviceName ?: $app, [$app], $expires);

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expires->toIso8601String(),
            'must_change_password' => $user->must_change_password,
            'user' => ['uuid' => $user->uuid, 'name' => $user->name],
        ];
    }

    public function changePassword(User $user, string $current, string $new, ?int $keepTokenId): void
    {
        if (! Hash::check($current, $user->password)) {
            throw new ApiException('validation_error', 'The current password is incorrect.', 422, [
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->forceFill(['password' => $new, 'must_change_password' => false])->save();
        $user->tokens()->when($keepTokenId, fn ($q) => $q->where('id', '!=', $keepTokenId))->delete();
    }
}
