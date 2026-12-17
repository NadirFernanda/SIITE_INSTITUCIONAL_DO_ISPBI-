<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Candidatura;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublicacaoResultadosService
{
    public function publicar(string $curso, string $periodo, int $cycleId): int
    {
        if (! in_array($curso, Candidatura::$cursos, true)
            || ! in_array($periodo, Candidatura::periodosPermitidos($curso), true)) {
            throw ValidationException::withMessages(['curso' => 'Curso ou período inválido.']);
        }

        $total = DB::transaction(function () use ($curso, $periodo, $cycleId) {
            $candidaturas = Candidatura::query()
                ->where('curso', $curso)
                ->where('periodo', $periodo)
                ->where('admission_cycle_id', $cycleId)
                ->where('pagamento_confirmado', true)
                ->lockForUpdate()
                ->get();

            if ($candidaturas->isEmpty()) {
                throw ValidationException::withMessages(['curso' => 'Não existem candidaturas elegíveis para publicar.']);
            }

            if ($candidaturas->contains(fn (Candidatura $c) => $c->resultado_publicado_em !== null)) {
                throw ValidationException::withMessages(['curso' => 'Os resultados deste curso e período já foram publicados.']);
            }

            if ($candidaturas->contains(fn (Candidatura $c) => $c->assinado_em === null
                || $c->nota_exame === null
                || ! in_array($c->resultado_admissao, ['admitido', 'nao_admitido'], true)
                || $c->resultado_calculado_em === null
                || ($c->nota_lancada_em && $c->resultado_calculado_em
                    && $c->nota_lancada_em->gt($c->resultado_calculado_em)))) {
                throw ValidationException::withMessages(['curso' => 'Todas as notas e decisões de admissão devem estar concluídas antes da publicação.']);
            }

            $agora = now();
            foreach ($candidaturas as $candidatura) {
                $candidatura->forceFill([
                    'resultado_final' => $candidatura->resultado_admissao,
                    'nota_final' => $candidatura->nota_exame,
                    'resultado_publicado_em' => $agora,
                    'resultado_publicado_por' => Auth::id(),
                ])->save();
            }

            return $candidaturas->count();
        });

        AuditLog::registar('publicou_resultados_admissao', null, null,
            "Edição #{$cycleId}, {$curso} / {$periodo}: {$total} resultado(s) publicados");

        return $total;
    }
}
