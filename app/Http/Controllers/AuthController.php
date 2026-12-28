<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Tampilkan halaman registrasi penyewa publik.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Proses registrasi akun baru dengan role otomatis 'public'.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_telp' => ['required', 'string', 'max:15'],
            'alamat' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 30 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_).',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'no_telp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'no_telp.max' => 'Nomor HP / WhatsApp maksimal 15 karakter.',
            'alamat.required' => 'Alamat atau asal instansi/gudep wajib diisi.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'no_telp' => $validated['no_telp'],
            'alamat' => $validated['alamat'],
            'password' => Hash::make($validated['password']),
            'role' => 'public',
        ]);

        return redirect()
            ->route('login')
            ->with('status', 'Registrasi akun berhasil! Silakan masuk menggunakan username atau email Anda.');
    }

    /**
     * Proses login standar menggunakan email atau username dengan RateLimiter.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'login_role' => ['required', 'string', Rule::in(['public', 'admin', 'super_admin'])],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'login_role.required' => 'Pilihan menu login wajib ditentukan.',
            'login_role.in' => 'Pilihan menu login tidak valid.',
        ]);

        $loginInput = trim((string) $request->input('login'));
        $loginRole = (string) $request->input('login_role');
        $throttleKey = $this->throttleKey($loginInput, $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('login', 'login_role'))
                ->withErrors([
                    'login' => "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($fieldType, $loginInput)->first();

        if (! $user || empty($user->password) || ! Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 300);

            return back()
                ->withInput($request->only('login', 'login_role'))
                ->withErrors([
                    'login' => 'Username/email atau kata sandi yang Anda masukkan salah.',
                ]);
        }

        if ($user->role !== $loginRole) {
            return back()
                ->withInput($request->only('login', 'login_role'))
                ->withErrors([
                    'login_role' => 'Akun ini tidak memiliki akses pada menu login ini. Silakan masuk melalui pilihan login yang sesuai.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    /**
     * Arahkan pengguna ke halaman autentikasi Google OAuth.
     */
    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Tangani callback dari Google OAuth khusus untuk pengguna role 'public'.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            if ($user) {
                if (! $user->isPublic()) {
                    return redirect()
                        ->route('login')
                        ->with('error', 'Akun pengelola (Admin/Super Admin) wajib login menggunakan email/username dan password.');
                }

                if (empty($user->google_id)) {
                    $user->update(['google_id' => $googleUser->getId()]);
                }
            } else {
                $user = new User([
                    'name' => Str::limit($googleUser->getName() ?: 'Pengguna Google', 100, ''),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'role' => 'public',
                ]);
                $user->email_verified_at = now();
                $user->save();
            }

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('public.dashboard');
        } catch (Throwable $e) {
            return redirect()
                ->route('login')
                ->with('error', 'Gagal masuk dengan Google. Silakan coba lagi atau gunakan login standar.');
        }
    }

    /**
     * Proses logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Buat kunci unik RateLimiter berdasarkan input login dan IP address.
     */
    private function throttleKey(string $login, ?string $ip): string
    {
        return Str::transliterate(Str::lower($login).'|'.$ip);
    }

    /**
     * Arahkan pengguna ke dashboard sesuai role masing-masing.
     */
    private function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'super_admin' => redirect()->route('super_admin.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            default => redirect()->route('public.dashboard'),
        };
    }
}
