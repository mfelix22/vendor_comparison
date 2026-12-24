<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            return redirect()->route('rfq.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            if (\App\Support\CutoverControl::isBlockingNonAdminLogin() && !$user->isAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $msg = \App\Support\CutoverControl::isRedirectEnabled()
                    ? 'Aplikasi telah dipindahkan ke HARENT Portal. Hanya Administrator yang dapat login saat ini.'
                    : \App\Support\CutoverControl::maintenanceMessage();

                return back()->withErrors(['email' => $msg])->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->intended(route('rfq.index'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials are incorrect.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
