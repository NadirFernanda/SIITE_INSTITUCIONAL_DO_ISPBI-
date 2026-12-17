<?php

namespace App\Http\Controllers\Secretaria;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidatura;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MatriculaInicialController extends Controller
{
    public function show(Candidatura $candidatura)
    {
        abort_unless($candidatura->resultado_final === 'admitido', 404);

        return view('secretaria.admitidos.show', compact('candidatura'));
    }

    public function confirmarPagamento(Candidatura $candidatura)
    {
        DB::transaction(function () use ($candidatura) {
            $candidatura = Candidatura::whereKey($candidatura->id)->lockForUpdate()->firstOrFail();
            abort_unless($candidatura->resultado_final === 'admitido', 404);
            abort_if($candidatura->matricula_pagamento_confirmado_em, 409, 'O pagamento da matrícula já foi confirmado.');
            abort_if($candidatura->matricula_rejeitada_em, 409, 'Esta primeira matrícula foi rejeitada pelo DAAC.');

            $candidatura->forceFill([
                'matricula_pagamento_confirmado_em' => now(),
                'matricula_pagamento_confirmado_por' => Auth::id(),
            ])->save();
        });

        AuditLog::registar('confirmou_pagamento_matricula', 'candidatura', $candidatura->id,
            "Primeira matrícula da ficha #{$candidatura->id}");

        return redirect()->route('secretaria.admitidos.show', $candidatura)
            ->with('success', 'Pagamento da primeira matrícula confirmado. O candidato está disponível para o DAAC.');
    }

    public function cancelarPagamento(Candidatura $candidatura)
    {
        DB::transaction(function () use ($candidatura) {
            $candidatura = Candidatura::whereKey($candidatura->id)->lockForUpdate()->firstOrFail();
            abort_unless($candidatura->resultado_final === 'admitido', 404);
            abort_unless($candidatura->matricula_pagamento_confirmado_em, 409, 'O pagamento ainda não foi confirmado.');
            abort_if($candidatura->matricula_aprovada_em, 409, 'A primeira matrícula já foi aprovada pelo DAAC.');

            $candidatura->forceFill([
                'matricula_pagamento_confirmado_em' => null,
                'matricula_pagamento_confirmado_por' => null,
            ])->save();
        });

        AuditLog::registar('cancelou_pagamento_matricula', 'candidatura', $candidatura->id,
            "Primeira matrícula da ficha #{$candidatura->id}");

        return redirect()->route('secretaria.admitidos.show', $candidatura)
            ->with('success', 'Confirmação do pagamento da primeira matrícula cancelada.');
    }
}
