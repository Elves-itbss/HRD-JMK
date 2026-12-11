<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class SecurityController extends Controller
{
    public function verify(Request $request, Google2FA $otp): RedirectResponse
    {
        $user = $request->user();
        $enrolling = $request->is('security/enable');
        if ($enrolling) {
            $request->validate(['password' => 'required|current_password']);
            abort_if($user->otp_secret, 403);
        }
        $secret = $enrolling ? decrypt($request->session()->get('pending_key') ?? encrypt(null)) : $user->otp_secret;
        abort_unless($secret, 403);
        $step = $otp->verifyKeyNewer($secret, (string) $request->validate(['code' => 'required|digits:6'])['code'], $user->otp_step, 1);
        if (! $step || ! User::whereKey($user->id)->where('otp_step', $user->otp_step)->update(['otp_step' => $step, 'otp_secret' => encrypt($secret, false)])) {
            throw ValidationException::withMessages(['code' => 'Enter a fresh code from your authenticator.']);
        }
        $request->session()->forget('pending_key');
        $request->session()->regenerate();
        $request->session()->put('verified_user', $user->id);

        return redirect('/');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password', 'password' => 'required|confirmed|string|min:12']);
        $request->user()->update(['password' => $request->password]);
        $request->session()->regenerate();

        return back()->with('status', 'Password updated.');
    }
}
