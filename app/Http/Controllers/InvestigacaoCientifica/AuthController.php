<?php

namespace App\Http\Controllers\InvestigacaoCientifica;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && in_array(Auth::user()->role, ['investigacao_cientifica', 'admin'], true)) {
            return redirect()->route('investigacao.dashboard');
        }

        return view('investigacao-cientifica.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Credenciais inválidas.']);
        }

        if (! in_array(Auth::user()->role, ['investigacao_cientifica', 'admin'], true)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'Esta conta não tem acesso ao Departamento de Investigação Científica.']);
        }

        $request->session()->regenerate();

        return redirect()->route('investigacao.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('investigacao.login');
    }
}
