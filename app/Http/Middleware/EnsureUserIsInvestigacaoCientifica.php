<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsInvestigacaoCientifica
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('investigacao.login'));
        }

        abort_unless(in_array(Auth::user()->role, ['investigacao_cientifica', 'admin'], true), 403);

        return $next($request);
    }
}
