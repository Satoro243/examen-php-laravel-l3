<?php

namespace App\Http\Controllers;

use App\Events\UserRegistered;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, OtpService $otpService)
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->with('error', 'Identifiants incorrects.')->withInput();
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            return back()->with('error', 'Votre compte est désactivé.');
        }

        Auth::logout();

        if ($user->two_factor_enabled) {
            $otpService->generateAndSend($user);
            session(['otp_user_id' => $user->id, 'otp_remember' => $request->boolean('remember')]);

            return redirect()->route('otp.show');
        }

        Auth::login($user, $request->boolean('remember'));
        ActivityLog::record($user->id, 'login', 'Connexion réussie', $request->ip());

        return $this->redirectByRole($user);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'client',
        ]);

        event(new UserRegistered($user));
        ActivityLog::record($user->id, 'register', 'Inscription d\'un nouveau professionnel', $request->ip());

        return redirect()->route('login')
            ->with('success', 'Compte créé ! Vérifiez votre email et connectez-vous.');
    }

    public function showOtp()
    {
        if (! session('otp_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.otp');
    }

    public function verifyOtp(Request $request, OtpService $otpService)
    {
        $request->validate([
            'otp_code' => ['required', 'string', 'size:6'],
        ], ['otp_code.required' => 'Le code OTP est obligatoire.']);

        $user = User::find(session('otp_user_id'));

        if (! $user || ! $otpService->verify($user, $request->otp_code)) {
            return back()->with('error', 'Code invalide ou expiré.');
        }

        Auth::login($user, session('otp_remember', false));
        session()->forget(['otp_user_id', 'otp_remember']);
        ActivityLog::record($user->id, 'login_2fa', 'Connexion 2FA validée', $request->ip());

        return $this->redirectByRole($user);
    }

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);

        if (! hash_equals($hash, sha1($user->email))) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->route('login')->with('success', 'Email vérifié avec succès !');
    }

    public function logout(Request $request)
    {
        ActivityLog::record(auth()->id(), 'logout', 'Déconnexion', $request->ip());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'manager' => redirect()->route('manager.modules.index'),
            default => redirect()->route('client.catalog'),
        };
    }
}
