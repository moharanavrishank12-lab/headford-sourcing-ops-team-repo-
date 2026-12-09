<?php

namespace App\Http\Controllers;

use App\Services\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password'], 'is_active' => true])) {
            Log::warning('Ops login failed for ' . strtolower($data['email']) . ' from ' . $request->ip());

            return back()->withErrors(['email' => 'Email or password is wrong.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        $request->user()->forceFill(['password' => $request->password, 'must_change_password' => false])->save();
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('ok', 'Password changed.');
    }

    public function setup(Request $request)
    {
        $u = $request->user();
        if ($u->hasTwoFactor()) {
            return view('auth.two-factor-setup', ['enabled' => true, 'codes' => session('recovery_codes')]);
        }
        $secret = $request->session()->get('2fa.setup_secret') ?: Totp::generateSecret();
        $request->session()->put('2fa.setup_secret', $secret);

        return view('auth.two-factor-setup', ['enabled' => false, 'secret' => $secret, 'uri' => Totp::uri($secret, $u->email, 'HeadFord Ops'), 'codes' => null]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|string|max:10']);
        $secret = $request->session()->get('2fa.setup_secret');
        if (! $secret || ! Totp::verify($secret, $request->code)) {
            return back()->withErrors(['code' => 'That code did not match. Check the time on your phone and try the newest code.']);
        }
        $codes = collect(range(1, 8))->map(fn () => strtolower(Str::random(5) . '-' . Str::random(5)))->all();
        $request->user()->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $codes, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('2fa.setup_secret');
        $request->session()->put('2fa.passed', true);

        return redirect()->route('2fa.setup')->with('recovery_codes', $codes)->with('ok', '2-step login is on. Save your backup codes now.');
    }

    public function challenge()
    {
        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string|max:20']);
        $u = $request->user();
        $code = trim($request->code);
        $ok = (preg_match('/^\d{6}$/', str_replace(' ', '', $code)) && Totp::verify($u->two_factor_secret, str_replace(' ', '', $code))) || $u->useRecoveryCode($code);
        if (! $ok) {
            Log::warning('Ops 2-step code failed for ' . $u->email . ' from ' . $request->ip());

            return back()->withErrors(['code' => 'That code did not work.']);
        }
        $request->session()->regenerate();
        $request->session()->put('2fa.passed', true);

        return redirect()->intended(route('dashboard'));
    }
}
