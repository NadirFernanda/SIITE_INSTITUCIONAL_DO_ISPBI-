<?php

namespace App\Http\Controllers\Tecnico;

use App\Http\Controllers\Controller;
use App\Mail\CandidaturaReceived;
use App\Models\AuditLog;
use App\Models\Candidatura;
use App\Models\AdmissionCycle;
use App\Services\WhatsAppService;
use App\Support\CsvSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;

class CandidaturaController extends Controller
{
    public function index(Request $request)
    {
        // Estados activos primeiro (precisam de acção), concluídas/rejeitadas por
        // último — dentro de cada grupo, as mais recentes aparecem primeiro.
        $query = Candidatura::query()
            ->orderByRaw("CASE WHEN status IN ('concluida','rejeitada') THEN 1 ELSE 0 END")
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('curso')) {
            $query->where('curso', $request->input('curso'));
        }
        if ($request->filled('periodo')) {
            $query->where('periodo', $request->input('periodo'));
        }
        if ($request->filled('local_inscricao')) {
            $query->where('local_inscricao', $request->input('local_inscricao'));
        }
        if ($request->filled('q')) {
            $query->buscaTexto($request->input('q'), [
                'nome', 'email', 'bi', 'telefone', 'telefone2', 'escola_origem',
                'estado_civil', 'naturalidade_municipio', 'naturalidade_provincia',
                'residencia_municipio', 'residencia_bairro', 'filiacao_pai', 'filiacao_mae',
            ]);
        }

        $candidaturas = $query->paginate(20)->withQueryString();

        if ($request->ajax()) {
            return view('tecnico.candidaturas._resultados', compact('candidaturas'));
        }

        $totais = [
            'total'      => Candidatura::count(),
            'pendente'   => Candidatura::where('status', 'pendente')->count(),
            'em_analise' => Candidatura::where('status', 'em_analise')->count(),
            'aprovada'   => Candidatura::where('status', 'aprovada')->count(),
            'rejeitada'  => Candidatura::where('status', 'rejeitada')->count(),
        ];

        return view('tecnico.candidaturas.index', compact('candidaturas', 'totais'));
    }

    public function show(Candidatura $candidatura)
    {
        $candidatura->load(['notaLancadaPor']);
        return view('tecnico.candidaturas.show', compact('candidatura'));
    }

    public function downloadComprovativo(Candidatura $candidatura)
    {
        if (! $candidatura->isAssinada()) {
            return back()->with('error', 'Esta candidatura ainda não foi assinada pelo DAAC. O comprovativo só pode ser gerado/enviado depois de assinada.');
        }

        AuditLog::registar('imprimiu_comprovativo', 'candidatura', $candidatura->id,
            "Ficha #{$candidatura->id} — {$candidatura->nome} ({$candidatura->curso})");

        if (! $candidatura->comprovativo_gerado_em) {
            $candidatura->forceFill([
                'comprovativo_gerado_por' => \Illuminate\Support\Facades\Auth::id(),
                'comprovativo_gerado_em'  => now(),
            ])->save();
        }

        $pdf = Pdf::loadView('pdf.comprovativo', compact('candidatura'))->setPaper('a4', 'portrait');
        $filename = 'comprovativo-' . str_pad($candidatura->id, 5, '0', STR_PAD_LEFT) . '.pdf';

        try {
            app(WhatsAppService::class)->enviarComprovativo($candidatura);
        } catch (\Throwable $e) {
            \Log::error('Falha ao enviar comprovativo via WhatsApp (tecnico): ' . $e->getMessage());
        }

        return $pdf->download($filename);
    }

    public function updateStatus(Request $request, Candidatura $candidatura)
    {
        $request->validate([
            'status'      => 'required|in:pendente,em_analise,aprovada,rejeitada,concluida',
            'notas_admin' => 'nullable|string|max:2000',
        ]);

        $oldStatus = $candidatura->status;
        if ($oldStatus === 'concluida' && $request->input('status') !== 'concluida') {
            return back()->with('error', 'Candidaturas concluídas não podem voltar para um estado anterior.');
        }
        $candidatura->update($request->only('status', 'notas_admin'));

        AuditLog::registar('alterou_status', 'candidatura', $candidatura->id,
            "Ficha #{$candidatura->id} {$candidatura->nome}: {$oldStatus} → {$candidatura->status}");

        if ($oldStatus !== $candidatura->status) {
            try {
                app(WhatsAppService::class)->notificarEstadoAlterado($candidatura, $oldStatus);
            } catch (\Throwable $e) {
                \Log::error('WhatsApp estado alterado (tecnico): ' . $e->getMessage());
            }
        }

        return redirect()->route('tecnico.candidaturas.show', $candidatura)
            ->with('success', 'Estado atualizado com sucesso.');
    }

    public function updateNota(Request $request, Candidatura $candidatura)
    {
        $request->validate([
            'nota_exame' => 'required|numeric|min:0|max:20',
        ], [
            'nota_exame.required' => 'A nota é obrigatória.',
            'nota_exame.numeric'  => 'A nota deve ser um número.',
            'nota_exame.min'      => 'A nota mínima é 0.',
            'nota_exame.max'      => 'A nota máxima é 20.',
        ]);

        $nota = round((float) $request->input('nota_exame'), 1);
        $candidatura->update([
            'nota_exame'       => $nota,
            'nota_lancada_por' => \Illuminate\Support\Facades\Auth::id(),
            'nota_lancada_em'  => now(),
        ]);

        AuditLog::registar('lancou_nota', 'candidatura', $candidatura->id,
            "Ficha #{$candidatura->id} — {$candidatura->nome} | Nota: {$nota}");

        return redirect()->route('tecnico.candidaturas.show', $candidatura)
            ->with('success', "Nota {$nota} lançada com sucesso.");
    }

    public function export(Request $request)
    {
        $query = Candidatura::query()->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('curso')) {
            $query->where('curso', $request->input('curso'));
        }

        $candidaturas = $query->get();

        $csv  = "\xEF\xBB\xBF";
        $csv .= "ID,Nome,Email,Telefone,BI,Data Nascimento,Curso,Escola Origem,Ano Conclusão,Status,Data Candidatura\n";

        foreach ($candidaturas as $c) {
            $csv .= implode(',', [
                $c->id,
                '"' . str_replace('"', '""', CsvSanitizer::safe($c->nome)) . '"',
                '"' . str_replace('"', '""', CsvSanitizer::safe($c->email)) . '"',
                '"' . str_replace('"', '""', CsvSanitizer::safe($c->telefone)) . '"',
                '"' . str_replace('"', '""', CsvSanitizer::safe($c->bi ?? '')) . '"',
                $c->data_nascimento ? $c->data_nascimento->format('d/m/Y') : '',
                '"' . str_replace('"', '""', CsvSanitizer::safe($c->curso)) . '"',
                '"' . str_replace('"', '""', CsvSanitizer::safe($c->escola_origem ?? '')) . '"',
                $c->ano_conclusao ?? '',
                Candidatura::$statusLabels[$c->status] ?? $c->status,
                $c->created_at->format('d/m/Y H:i'),
            ]) . "\n";
        }

        return Response::make($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidaturas_' . date('Ymd_Hi') . '.csv"',
        ]);
    }

    public function edit(Candidatura $candidatura)
    {
        return view('candidaturas.edit', [
            'candidatura' => $candidatura,
            'routePrefix' => 'tecnico',
            'layout'      => 'layouts.tecnico',
        ]);
    }

    public function update(Request $request, Candidatura $candidatura)
    {
        $request->merge(['bi' => strtoupper(trim($request->input('bi', '')))]);

        $curso = $request->input('curso');
        $perfisPermitidos = Candidatura::perfisParaCurso($curso);
        $perfilRules = empty($perfisPermitidos)
            ? ['nullable', 'string', 'max:150']
            : ['required', 'string', 'max:150', Rule::in($perfisPermitidos)];

        $request->validate([
            'nome'                   => 'required|string|max:255',
            'filiacao_pai'           => 'nullable|string|max:255',
            'filiacao_mae'           => 'nullable|string|max:255',
            'data_nascimento'        => 'required|date|after:' . now()->subYears(100)->format('Y-m-d') . '|before_or_equal:' . now()->subYears(17)->endOfYear()->format('Y-m-d'),
            'naturalidade_municipio' => 'required|string|max:255',
            'naturalidade_provincia' => 'required|string|max:255',
            'bi'                     => ['required', 'string', 'size:14', 'regex:/^.{9}[A-Za-z]{2}.{3}$/'],
            'bi_emitido_em'          => 'required|string|max:255',
            'bi_data_emissao'        => 'required|date|before:today',
            'sexo'                   => 'required|in:masculino,feminino',
            'estado_civil'           => 'required|string|max:100',
            'necessidade_especial'   => ['required', 'string', 'max:255', Candidatura::regraNecessidadeEspecial($curso, $request->input('sexo'))],
            'residencia_municipio'   => 'required|string|max:255',
            'residencia_bairro'      => 'required|string|max:255',
            'telefone'               => 'required|string|max:50',
            'telefone2'              => 'nullable|string|max:50',
            'email'                  => 'nullable|email|max:255',
            'habilitacoes'           => 'required|string|max:100',
            'escola_origem'          => 'required|string|max:255',
            'perfil'                 => $perfilRules,
            'ano_conclusao'          => 'required|integer|min:1990|max:' . date('Y'),
            'estado_financeiro'      => 'required|in:maximo,medio,minimo',
            'trabalhador'            => 'required|in:sim,nao',
            'instituicao_laboral'    => 'nullable|required_if:trabalhador,sim|string|max:255',
            'curso'                  => ['required', 'string', 'in:' . implode(',', Candidatura::$cursos),
                Rule::unique('candidaturas')->where(fn($q) =>
                    $q->where('bi', $request->input('bi'))->where('periodo', $request->input('periodo'))
                      ->where('admission_cycle_id', $candidatura->admission_cycle_id)
                )->ignore($candidatura->id),
            ],
            'periodo'                => ['required', Rule::in(Candidatura::periodosPermitidos($curso))],
            'local_inscricao'        => 'required|in:dentro,fora',
        ], [
            'curso.unique'                    => 'Já existe uma candidatura com este BI para o curso neste período.',
            'perfil.required'                 => 'O perfil do curso de origem é obrigatório para o curso seleccionado.',
            'perfil.in'                       => "O perfil seleccionado não é compatível com o curso '{$curso}'.",
            'periodo.in'                      => "O curso '{$curso}' só tem período Regular — não tem Pós-laboral.",
            'bi.size'                         => 'O Bilhete de Identidade deve ter exactamente 14 caracteres.',
            'bi.regex'                        => 'O Bilhete de Identidade deve ter letras na 10ª e 11ª posição (ex.: 024187059BA057).',
            'data_nascimento.before_or_equal' => 'É necessário completar 17 anos até ao final deste ano.',
            'data_nascimento.after'           => 'A data de nascimento indicada não é válida. Verifique se o ano está correcto.',
        ]);

        $data = $request->only([
            'nome', 'filiacao_pai', 'filiacao_mae', 'data_nascimento',
            'naturalidade_municipio', 'naturalidade_provincia',
            'bi', 'bi_emitido_em', 'bi_data_emissao',
            'sexo', 'estado_civil', 'necessidade_especial',
            'residencia_municipio', 'residencia_bairro',
            'telefone', 'telefone2', 'email',
            'habilitacoes', 'escola_origem', 'perfil', 'ano_conclusao',
            'estado_financeiro', 'instituicao_laboral', 'curso', 'periodo', 'local_inscricao',
        ]);
        $data['trabalhador'] = $request->input('trabalhador') === 'sim';

        $tinhaSalaAntes = $candidatura->sala_id !== null;

        try {
            $candidatura->update($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors([
                'curso' => 'Já existe uma candidatura com este Bilhete de Identidade para o curso e período indicados.',
            ]);
        }

        AuditLog::registar('editou_candidatura', 'candidatura', $candidatura->id,
            "Ficha #{$candidatura->id} — {$candidatura->nome}");

        $avisoSala = null;
        if ($tinhaSalaAntes && $candidatura->wasChanged(['curso', 'periodo'])) {
            $resultado = app(\App\Services\DistribuicaoSalasService::class)->reatribuirCandidato($candidatura);
            $avisoSala = $resultado['mensagem'];
        }

        return redirect()->route('tecnico.candidaturas.show', $candidatura)
            ->with('success', 'Candidatura actualizada com sucesso.' . ($avisoSala ? ' ' . $avisoSala : ''));
    }

    public function destroy(Candidatura $candidatura)
    {
        if ($candidatura->status === 'concluida') {
            return back()->with('error', 'Candidaturas concluídas não podem ser eliminadas.');
        }

        AuditLog::registar('eliminou_candidatura', 'candidatura', $candidatura->id,
            "Ficha #{$candidatura->id} — {$candidatura->nome} ({$candidatura->curso})");

        $candidatura->delete();
        return redirect()->route('tecnico.candidaturas.index')
            ->with('success', 'Candidatura eliminada.');
    }

    public function create()
    {
        return view('tecnico.candidaturas.create');
    }

    public function store(Request $request)
    {
        $cycleId = AdmissionCycle::active()->id;
        $periodo      = $request->input('periodo');
        $periodoLabel = $periodo === 'pos-laboral' ? 'Pós-Laboral' : 'Regular';
        $curso        = $request->input('curso');
        $perfisPermitidos = Candidatura::perfisParaCurso($curso);
        $perfilRules  = empty($perfisPermitidos)
            ? ['nullable', 'string', 'max:150']
            : ['required', 'string', 'max:150', Rule::in($perfisPermitidos)];

        $request->validate([
            'nome'                   => 'required|string|max:255',
            'filiacao_pai'           => 'required|string|max:255',
            'filiacao_mae'           => 'required|string|max:255',
            'data_nascimento'        => 'required|date|after:' . now()->subYears(100)->format('Y-m-d') . '|before_or_equal:' . now()->subYears(17)->endOfYear()->format('Y-m-d'),
            'naturalidade_municipio' => 'required|string|max:255',
            'naturalidade_provincia' => 'required|string|max:255',
            'bi'                     => ['required', 'string', 'size:14', 'regex:/^.{9}[A-Za-z]{2}.{3}$/'],
            'bi_emitido_em'          => 'required|string|max:255',
            'bi_data_emissao'        => 'required|date|before:today',
            'sexo'                   => 'required|in:masculino,feminino',
            'estado_civil'           => 'required|string|max:100',
            'necessidade_especial'   => ['required', 'string', 'max:255', Candidatura::regraNecessidadeEspecial($curso, $request->input('sexo'))],
            'residencia_municipio'   => 'required|string|max:255',
            'residencia_bairro'      => 'required|string|max:255',
            'telefone'               => 'required|string|max:50',
            'telefone2'              => 'nullable|string|max:50',
            'email'                  => 'nullable|email|max:255',
            'habilitacoes'           => 'required|string|max:100',
            'escola_origem'          => 'required|string|max:255',
            'perfil'                 => $perfilRules,
            'ano_conclusao'          => 'required|integer|min:1990|max:' . date('Y'),
            'estado_financeiro'      => 'required|in:maximo,medio,minimo',
            'trabalhador'            => 'required|in:sim,nao',
            'instituicao_laboral'    => 'nullable|required_if:trabalhador,sim|string|max:255',
            'curso'                  => [
                'required', 'string', 'in:' . implode(',', Candidatura::$cursos),
                Rule::unique('candidaturas')->where(fn($q) =>
                    $q->where('bi', $request->input('bi'))
                      ->where('periodo', $request->input('periodo'))
                      ->where('admission_cycle_id', $cycleId)
                ),
            ],
            'periodo'                => ['required', Rule::in(Candidatura::periodosPermitidos($curso))],
            'local_inscricao'        => 'required|in:dentro,fora',
        ], [
            'curso.unique'                    => "Já existe uma candidatura com este BI para o curso no período {$periodoLabel}.",
            'bi.size'                         => 'O Bilhete de Identidade deve ter exactamente 14 caracteres.',
            'bi.regex'                        => 'O Bilhete de Identidade deve ter letras na 10ª e 11ª posição (ex.: 024187059BA057).',
            'perfil.required'                 => 'O perfil do curso de origem é obrigatório para o curso seleccionado.',
            'perfil.in'                       => "O perfil seleccionado não é compatível com o curso '{$curso}'.",
            'periodo.in'                      => "O curso '{$curso}' só tem período Regular — não tem Pós-laboral.",
            'data_nascimento.before_or_equal' => 'É necessário completar 17 anos até ao final deste ano.',
            'data_nascimento.after'           => 'A data de nascimento indicada não é válida. Verifique se o ano está correcto.',
        ]);

        $data = $request->only([
            'nome', 'filiacao_pai', 'filiacao_mae', 'data_nascimento',
            'naturalidade_municipio', 'naturalidade_provincia',
            'bi', 'bi_emitido_em', 'bi_data_emissao',
            'sexo', 'estado_civil', 'necessidade_especial',
            'residencia_municipio', 'residencia_bairro',
            'telefone', 'telefone2', 'email',
            'habilitacoes', 'escola_origem', 'perfil', 'ano_conclusao',
            'estado_financeiro', 'instituicao_laboral',
            'curso', 'periodo', 'local_inscricao',
        ]);
        $data['trabalhador'] = $request->input('trabalhador') === 'sim';

        $data['admission_cycle_id'] = $cycleId;
        try {
            $candidatura = Candidatura::create($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors([
                'curso' => "Já existe uma candidatura com este BI para o curso no período {$periodoLabel}.",
            ]);
        }

        AuditLog::registar('criou_candidatura', 'candidatura', $candidatura->id,
            "Ficha #{$candidatura->id} — {$candidatura->nome} ({$candidatura->curso})");

        try {
            Mail::to('geral@isp-bie.ao')->send(new CandidaturaReceived($candidatura));
        } catch (\Throwable $e) {
            \Log::error('Falha ao enviar email de candidatura (técnico): ' . $e->getMessage());
        }

        return redirect()->route('tecnico.candidaturas.show', $candidatura)
            ->with('success', 'Candidatura registada com sucesso (Ficha n.º ' . str_pad($candidatura->id, 5, '0', STR_PAD_LEFT) . ').');
    }
}
