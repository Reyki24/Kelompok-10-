<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['login' => 'required', 'password' => 'required']);
        $login = $credentials['login'];
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (Auth::attempt([$field => $login, 'password' => $credentials['password']], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();
            abort_unless($user instanceof User, 403);
            if ($user->status !== User::STATUS_ACTIVE) {
                Auth::logout();
                $message = match ($user->status) {
                    User::STATUS_PENDING_APPROVAL => 'Pendaftaran Petugas Anda sedang menunggu persetujuan Administrator.',
                    User::STATUS_REJECTED => 'Pendaftaran Petugas Anda ditolak. Silakan hubungi Administrator.',
                    User::STATUS_INACTIVE => 'Akun Anda sedang nonaktif. Hubungi Administrator untuk bantuan.',
                    default => 'Akun Anda belum dapat digunakan.',
                };

                return back()->withErrors(['login' => $message]);
            }

            $dashboard = match ($user->role) {
                'admin' => route('admin.dashboard'),
                'petugas' => route('petugas.dashboard'),
                'nasabah' => route('nasabah.dashboard'),
                default => abort(403, 'Role akun tidak dikenali.'),
            };

            $request->session()->forget('url.intended');

            return redirect($dashboard);
        }

        return back()->withErrors(['login' => 'Email/username atau password salah.']);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_type' => ['required', 'in:nasabah,petugas'],
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:1000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $accountType = $data['account_type'];
        unset($data['account_type']);

        $user = User::query()->create([
            ...$data,
            'password' => Hash::make($data['password']),
            'role' => $accountType,
            'status' => $accountType === 'petugas'
                ? User::STATUS_PENDING_APPROVAL
                : User::STATUS_ACTIVE,
            'balance' => 0,
        ]);

        if ($accountType === 'petugas') {
            $request->session()->forget('url.intended');

            return redirect()
                ->route('login')
                ->with('status', 'Pendaftaran berhasil dikirim. Akun Petugas menunggu persetujuan Administrator.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('nasabah.dashboard')
            ->with('success', 'Registrasi Nasabah berhasil. Selamat datang di RecycleHub.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
