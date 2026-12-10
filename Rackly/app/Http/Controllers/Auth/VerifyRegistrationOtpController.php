<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Notifications\RegistrationOtpNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class VerifyRegistrationOtpController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('registration_email');

        if (! $email || ! PendingRegistration::where('email', $email)->exists()) {
            return redirect()->route('register');
        }

        return view('auth.verify-otp', ['email' => $email]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $email = $request->session()->get('registration_email');
        $pending = $email ? PendingRegistration::where('email', $email)->first() : null;

        if (! $pending) {
            return redirect()->route('register')->withErrors([
                'code' => 'Sesi pendaftaran tidak ditemukan. Silakan daftar kembali.',
            ]);
        }

        if ($pending->expires_at->isPast()) {
            return back()->withErrors([
                'code' => 'Kode OTP sudah kedaluwarsa. Minta kode baru untuk melanjutkan.',
            ]);
        }

        if ($pending->attempt_count >= 5) {
            return back()->withErrors([
                'code' => 'Terlalu banyak percobaan. Kirim ulang kode OTP untuk mencoba kembali.',
            ]);
        }

        if (! Hash::check($request->string('code')->toString(), $pending->otp_hash)) {
            $pending->increment('attempt_count');

            return back()->withErrors([
                'code' => 'Kode OTP tidak valid.',
            ]);
        }

        $code = $request->string('code')->toString();

        $user = DB::transaction(function () use ($email, $code) {
            $pending = PendingRegistration::where('email', $email)->lockForUpdate()->first();

            if (! $pending
                || $pending->expires_at->isPast()
                || $pending->attempt_count >= 5
                || ! Hash::check($code, $pending->otp_hash)) {
                return null;
            }

            $user = User::create([
                'name' => $pending->name,
                'email' => $pending->email,
                'password' => $pending->password,
                'email_verified_at' => now(),
            ]);

            $pending->delete();

            return $user;
        });

        if (! $user) {
            return back()->withErrors([
                'code' => 'Kode OTP sudah tidak berlaku. Minta kode baru untuk melanjutkan.',
            ]);
        }

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('registration_email');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('registration_email');
        $pending = $email ? PendingRegistration::where('email', $email)->first() : null;

        if (! $pending) {
            return redirect()->route('register')->withErrors([
                'email' => 'Sesi pendaftaran tidak ditemukan. Silakan daftar kembali.',
            ]);
        }

        $code = (string) random_int(100000, 999999);

        $pending->update([
            'otp_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'attempt_count' => 0,
        ]);

        Notification::route('mail', $pending->email)
            ->notify(new RegistrationOtpNotification($code));

        return back()->with('status', 'Kode OTP baru sudah dikirim ke email Anda.');
    }
}
