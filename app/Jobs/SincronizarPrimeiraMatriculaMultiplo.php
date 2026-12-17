<?php

namespace App\Jobs;

use App\Models\Candidatura;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SincronizarPrimeiraMatriculaMultiplo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public int $candidaturaId) {}

    public function backoff(): array
    {
        return [60, 300, 900, 1800];
    }

    public function handle(): void
    {
        $c = Candidatura::findOrFail($this->candidaturaId);
        if ($c->resultado_final !== 'admitido' || ! $c->matricula_pagamento_confirmado_em
            || ! $c->matricula_aprovada_em || ! $c->matricula_ano_lectivo || $c->matricula_rejeitada_em
            || $c->matricula_multiplo_estado === 'sincronizada') {
            return;
        }

        $url = config('services.multiplo.matricula_url');
        $token = config('services.multiplo.token');
        if (! $url || ! $token) {
            $c->forceFill(['matricula_multiplo_estado' => 'aguarda_configuracao'])->save();
            return;
        }

        $payload = [
            'referencia_externa' => 'primeira-matricula-'.$c->id,
            'candidatura_id' => $c->id,
            'estudante' => [
                'nome' => $c->nome,
                'bi' => $c->bi,
                'data_nascimento' => $c->data_nascimento?->format('Y-m-d'),
                'sexo' => $c->sexo,
                'estado_civil' => $c->estado_civil,
                'bi_emitido_em' => $c->bi_emitido_em,
                'bi_data_emissao' => $c->bi_data_emissao?->format('Y-m-d'),
                'filiacao_pai' => $c->filiacao_pai,
                'filiacao_mae' => $c->filiacao_mae,
                'naturalidade_municipio' => $c->naturalidade_municipio,
                'naturalidade_provincia' => $c->naturalidade_provincia,
                'residencia_municipio' => $c->residencia_municipio,
                'residencia_bairro' => $c->residencia_bairro,
                'telefone' => $c->telefone,
                'telefone2' => $c->telefone2,
                'email' => $c->email,
                'necessidade_especial' => $c->necessidade_especial,
            ],
            'matricula' => [
                'curso' => $c->curso,
                'periodo' => $c->periodo,
                'ano_lectivo' => $c->matricula_ano_lectivo,
                'nota_admissao' => $c->nota_final,
                'pagamento_confirmado_em' => $c->matricula_pagamento_confirmado_em->toIso8601String(),
                'daac_aprovou_em' => $c->matricula_aprovada_em->toIso8601String(),
                'daac_assinatura_codigo' => $c->matricula_assinatura_codigo,
            ],
        ];

        try {
            $response = Http::withToken($token)
                ->withHeaders(['Idempotency-Key' => 'primeira-matricula-'.$c->id])
                ->acceptJson()
                ->timeout(15)
                ->post($url, $payload);

            $studentId = $response->json('student_id');
            if (! in_array($response->status(), [200, 201], true) || ! is_scalar($studentId) || (string) $studentId === '') {
                throw new RuntimeException('Resposta do Múltiplo sem confirmação válida (HTTP '.$response->status().').');
            }

            $c->forceFill([
                'matricula_multiplo_estado' => 'sincronizada',
                'matricula_multiplo_referencia' => (string) $studentId,
                'matricula_multiplo_sincronizado_em' => now(),
                'matricula_multiplo_erro' => null,
            ])->save();
        } catch (Throwable $e) {
            $c->forceFill([
                'matricula_multiplo_estado' => 'falhou',
                'matricula_multiplo_erro' => mb_substr($e->getMessage(), 0, 1000),
            ])->save();

            throw $e;
        }
    }
}
