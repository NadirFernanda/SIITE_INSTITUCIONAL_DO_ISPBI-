<?php

namespace App\Http\Controllers;

use App\Models\Candidatura;
use Illuminate\Http\Request;

class ResultadosPublicosController extends Controller
{
    public function index()
    {
        return response()->view('pages.resultados')->header('Cache-Control', 'private, no-store');
    }

    public function consultar(Request $request)
    {
        $dados = $request->validate([
            'ficha' => ['required', 'integer', 'min:1'],
            'bi' => ['required', 'string', 'size:14'],
        ]);

        $candidatura = Candidatura::query()
            ->with('admissionCycle')
            ->whereKey($dados['ficha'])
            ->whereRaw('UPPER(bi) = ?', [strtoupper(trim($dados['bi']))])
            ->whereNotNull('resultado_publicado_em')
            ->first();

        return response()->view('pages.resultados', compact('candidatura'))
            ->header('Cache-Control', 'private, no-store');
    }
}
