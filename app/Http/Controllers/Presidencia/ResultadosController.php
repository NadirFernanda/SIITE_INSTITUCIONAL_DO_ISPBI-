<?php

namespace App\Http\Controllers\Presidencia;

use App\Http\Controllers\Controller;
use App\Models\Candidatura;
use App\Models\AdmissionCycle;
use App\Models\CursoVaga;
use App\Services\AdmissaoService;
use App\Services\PublicacaoResultadosService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Cálculo de resultados de admissão (admitido/não admitido) por curso e
 * período, com base na nota de exame e nas vagas configuradas. Mesma lógica
 * de App\Http\Controllers\Admin\ResultadosController — esta funcionalidade é
 * exclusiva de Admin e Presidência, o DAAC não tem acesso a ela.
 */
class ResultadosController extends Controller
{
    public function index(Request $request)
    {
        $cycles = AdmissionCycle::orderByDesc('id')->get();
        $cycle = $request->filled('cycle')
            ? AdmissionCycle::findOrFail($request->integer('cycle'))
            : AdmissionCycle::active();
        $linhas = [];

        foreach (Candidatura::$cursos as $curso) {
            foreach (Candidatura::periodosPermitidos($curso) as $periodo) {
                $vagas = (int) (CursoVaga::where('curso', $curso)->where('periodo', $periodo)->where('admission_cycle_id', $cycle->id)->value('vagas') ?? 0);

                $baseQuery = Candidatura::where('curso', $curso)->where('periodo', $periodo)
                    ->where('admission_cycle_id', $cycle->id)
                    ->where('pagamento_confirmado', true);

                $linhas[] = [
                    'curso' => $curso,
                    'periodo' => $periodo,
                    'vagas' => $vagas,
                    'totalCandidatos' => (clone $baseQuery)->count(),
                    'calculado' => (clone $baseQuery)->whereNotNull('resultado_admissao')->exists(),
                    'publicado' => (clone $baseQuery)->whereNotNull('resultado_publicado_em')->exists(),
                    'admitidos' => (clone $baseQuery)->where('resultado_admissao', 'admitido')->count(),
                ];
            }
        }

        return view('presidencia.resultados.index', compact('linhas', 'cycle', 'cycles'));
    }

    public function actualizarVagas(Request $request)
    {
        $dados = $request->validate([
            'cycle_id' => ['required', 'integer', Rule::in([AdmissionCycle::active()->id])],
            'vagas' => ['required', 'array'],
            'vagas.*' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach ($dados['vagas'] as $chave => $valor) {
            [$curso, $periodo] = explode('|', $chave, 2);

            CursoVaga::updateOrCreate(
                ['admission_cycle_id' => $dados['cycle_id'], 'curso' => $curso, 'periodo' => $periodo],
                ['vagas' => (int) $valor]
            );
        }

        return back()->with('success', 'Vagas actualizadas.');
    }

    public function calcular(Request $request, AdmissaoService $admissaoService)
    {
        $dados = $request->validate([
            'cycle_id' => ['required', 'integer', Rule::in([AdmissionCycle::active()->id])],
            'curso' => ['required', 'string'],
            'periodo' => ['required', 'string'],
        ]);

        $admissaoService->calcular($dados['curso'], $dados['periodo'], $dados['cycle_id']);

        return redirect()->route('presidencia.resultados.show', ['cycle' => $dados['cycle_id'], 'curso' => $dados['curso'], 'periodo' => $dados['periodo']])
            ->with('success', 'Resultados calculados.');
    }

    public function publicar(Request $request, PublicacaoResultadosService $publicacao)
    {
        $dados = $request->validate([
            'cycle_id' => ['required', 'integer', Rule::in([AdmissionCycle::active()->id])],
            'curso' => ['required', 'string'],
            'periodo' => ['required', 'string'],
        ]);

        $total = $publicacao->publicar($dados['curso'], $dados['periodo'], $dados['cycle_id']);

        return redirect()->route('presidencia.resultados.show', ['cycle' => $dados['cycle_id'], 'curso' => $dados['curso'], 'periodo' => $dados['periodo']])
            ->with('success', "{$total} resultados finais publicados no site público.");
    }

    public function show(Request $request)
    {
        $cycle = $request->filled('cycle')
            ? AdmissionCycle::findOrFail($request->integer('cycle'))
            : AdmissionCycle::active();
        $curso = $request->query('curso');
        $periodo = $request->query('periodo');

        abort_unless(in_array($curso, Candidatura::$cursos, true), 404);
        abort_unless(in_array($periodo, Candidatura::periodosPermitidos($curso), true), 404);

        $vagas = (int) (CursoVaga::where('curso', $curso)->where('periodo', $periodo)->where('admission_cycle_id', $cycle->id)->value('vagas') ?? 0);

        $candidatos = Candidatura::where('curso', $curso)->where('periodo', $periodo)
            ->where('admission_cycle_id', $cycle->id)
            ->where('pagamento_confirmado', true)
            ->orderByRaw('nota_exame IS NULL, nota_exame DESC')
            ->orderBy('id')
            ->get();

        $grupos = array_merge(Candidatura::categoriasEspeciaisPermitidas($curso), ['Geral']);
        $resumoGrupos = [];

        foreach ($grupos as $grupo) {
            $doGrupo = $candidatos->filter(function ($c) use ($grupo) {
                $categoriaCandidato = ($c->necessidade_especial && $c->necessidade_especial !== 'Nenhuma')
                    ? $c->necessidade_especial
                    : 'Geral';

                return $categoriaCandidato === $grupo;
            });

            $admitidosGrupo = $doGrupo->where('resultado_admissao', 'admitido');

            $resumoGrupos[$grupo] = [
                'total' => $doGrupo->count(),
                'admitidos' => $admitidosGrupo->count(),
                'nota_corte' => $admitidosGrupo->count() ? $admitidosGrupo->min('nota_exame') : null,
            ];
        }

        return view('presidencia.resultados.show', compact('curso', 'periodo', 'vagas', 'candidatos', 'resumoGrupos', 'cycle'));
    }
}
