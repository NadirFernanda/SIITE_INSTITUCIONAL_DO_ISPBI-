<?php

namespace App\Http\Controllers\Daac;

use App\Http\Controllers\Controller;
use App\Jobs\SincronizarPrimeiraMatriculaMultiplo;
use App\Models\AuditLog;
use App\Models\Candidatura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MatriculaInicialController extends Controller
{
    public function index(Request $request)
    {
        $query = Candidatura::query()
            ->where('resultado_final', 'admitido')
            ->whereNotNull('matricula_pagamento_confirmado_em')
            ->orderByRaw('CASE WHEN matricula_aprovada_em IS NULL AND matricula_rejeitada_em IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('matricula_pagamento_confirmado_em');

        if ($request->filled('q')) {
            $query->buscaTexto($request->input('q'), ['nome', 'email', 'bi', 'telefone']);
        }

        $candidaturas = $query->paginate(25)->withQueryString();

        return view('daac.matriculas-iniciais.index', compact('candidaturas'));
    }

    public function show(Candidatura $candidatura)
    {
        abort_unless($candidatura->resultado_final === 'admitido'
            && $candidatura->matricula_pagamento_confirmado_em, 404);

        return view('daac.matriculas-iniciais.show', compact('candidatura'));
    }

    public function aprovar(Request $request, Candidatura $candidatura)
    {
        $dados = $request->validate([
            'confirmar' => ['required', 'accepted'],
            'ano_lectivo' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ]);

        [$inicio, $fim] = array_map('intval', explode('/', $dados['ano_lectivo']));
        if ($fim !== $inicio + 1) {
            return back()->withErrors(['ano_lectivo' => 'Indique anos consecutivos, por exemplo 2026/2027.']);
        }

        DB::transaction(function () use ($candidatura, $dados) {
            $candidatura = Candidatura::whereKey($candidatura->id)->lockForUpdate()->firstOrFail();
            abort_unless($candidatura->resultado_final === 'admitido'
                && $candidatura->matricula_pagamento_confirmado_em, 409, 'A primeira matrícula não está pronta para aprovação.');
            abort_if($candidatura->matricula_aprovada_em || $candidatura->matricula_rejeitada_em,
                409, 'O DAAC já decidiu esta primeira matrícula.');

            $candidatura->forceFill([
                'matricula_aprovada_em' => now(),
                'matricula_ano_lectivo' => $dados['ano_lectivo'],
                'matricula_aprovada_por' => Auth::id(),
                'matricula_assinatura_codigo' => strtoupper(Str::random(20)),
                'matricula_multiplo_estado' => 'pendente',
            ])->save();
        });

        AuditLog::registar('aprovou_primeira_matricula', 'candidatura', $candidatura->id,
            "Primeira matrícula da ficha #{$candidatura->id} aprovada pelo DAAC");

        try {
            SincronizarPrimeiraMatriculaMultiplo::dispatch($candidatura->id)->afterCommit();
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('daac.matriculas-iniciais.show', $candidatura)
            ->with('success', 'Primeira matrícula aprovada pelo DAAC. Consulte abaixo o estado de envio ao Múltiplo.');
    }

    public function rejeitar(Request $request, Candidatura $candidatura)
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($candidatura, $dados) {
            $candidatura = Candidatura::whereKey($candidatura->id)->lockForUpdate()->firstOrFail();
            abort_unless($candidatura->resultado_final === 'admitido'
                && $candidatura->matricula_pagamento_confirmado_em, 409);
            abort_if($candidatura->matricula_aprovada_em || $candidatura->matricula_rejeitada_em,
                409, 'O DAAC já decidiu esta primeira matrícula.');

            $candidatura->forceFill([
                'matricula_rejeitada_em' => now(),
                'matricula_rejeitada_por' => Auth::id(),
                'matricula_motivo_rejeicao' => $dados['motivo'],
            ])->save();
        });

        AuditLog::registar('rejeitou_primeira_matricula', 'candidatura', $candidatura->id,
            "Primeira matrícula da ficha #{$candidatura->id}: {$dados['motivo']}");

        return redirect()->route('daac.matriculas-iniciais.show', $candidatura)
            ->with('success', 'Primeira matrícula rejeitada pelo DAAC.');
    }

    public function reenviar(Candidatura $candidatura)
    {
        abort_unless($candidatura->resultado_final === 'admitido' && $candidatura->matricula_aprovada_em, 409);
        abort_if($candidatura->matricula_multiplo_estado === 'sincronizada', 409, 'Já foi sincronizada com o Múltiplo.');

        try {
            SincronizarPrimeiraMatriculaMultiplo::dispatch($candidatura->id);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('daac.matriculas-iniciais.show', $candidatura)
            ->with('success', 'Nova tentativa de sincronização solicitada.');
    }

    public function reabrir(Candidatura $candidatura)
    {
        DB::transaction(function () use ($candidatura) {
            $candidatura = Candidatura::whereKey($candidatura->id)->lockForUpdate()->firstOrFail();
            abort_unless($candidatura->resultado_final === 'admitido' && $candidatura->matricula_rejeitada_em, 409);
            abort_if($candidatura->matricula_aprovada_em, 409);

            $candidatura->forceFill([
                'matricula_rejeitada_em' => null,
                'matricula_rejeitada_por' => null,
                'matricula_motivo_rejeicao' => null,
            ])->save();
        });

        AuditLog::registar('reabriu_primeira_matricula', 'candidatura', $candidatura->id,
            "Primeira matrícula da ficha #{$candidatura->id} reaberta pelo DAAC");

        return redirect()->route('daac.matriculas-iniciais.show', $candidatura)
            ->with('success', 'Primeira matrícula reaberta para nova conferência.');
    }
}
