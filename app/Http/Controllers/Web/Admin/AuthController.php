<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FA\Google2FA;

class AuthController extends Controller
{
    public function show()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $user = User::where('email', $cred['email'])->first();
        $allowed = $user && $user->isAdmin() && $user->isActive();

        if ($allowed && Auth::attempt($cred)) {
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->save();
            Log::info('Admin web login', ['user' => $user->uuid, 'ip' => $request->ip()]);

            return redirect()->intended(route('admin.dashboard'));
        }

        Log::warning('Failed admin web login', ['ip' => $request->ip()]);

        // generic message: does not reveal whether the account exists
        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function passwordForm()
    {
        return view('admin.auth.password');
    }

    public function passwordUpdate(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);

        $request->user()->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        Auth::logoutOtherDevices($data['password']);

        return redirect()->route('admin.dashboard')->with('status', 'Password changed.');
    }

    public function twoFactorForm()
    {
        return view('admin.auth.2fa');
    }

    public function twoFactorVerify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        if ((new Google2FA)->verifyKey($request->user()->two_factor_secret, $data['code'])) {
            $request->session()->put('two_factor_passed', true);

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors(['code' => 'Invalid code.']);
    }
}
