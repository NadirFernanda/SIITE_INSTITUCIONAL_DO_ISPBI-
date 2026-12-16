<?php

namespace App\Http\Controllers\InvestigacaoCientifica;

use App\Http\Controllers\Controller;
use App\Models\Concurso;
use App\Models\ConcursoInscricao;
use App\Mail\ConcursoDocumentosSubstituicao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConcursoInscricaoController extends Controller
{
    public function index(Request $request, Concurso $concurso)
    {
        Gate::authorize('viewAny', Concurso::class);

        $query = $concurso->inscricoes()->orderByDesc('created_at');
        if ($request->filled('estado') && in_array($request->input('estado'), ['recebida', 'revisao_documental', 'aguarda_documentos', 'em_analise', 'aprovada', 'rejeitada'], true)) {
            $query->where('estado', $request->input('estado'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('nome', 'like', '%'.$term.'%')
                    ->orWhere('bi', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%');
            });
        }

        $inscricoes = $query->paginate(20)->withQueryString();

        return view('investigacao-cientifica.concursos.inscricoes', compact('concurso', 'inscricoes'));
    }

    public function show(Concurso $concurso, ConcursoInscricao $inscricao)
    {
        Gate::authorize('viewAny', Concurso::class);
        abort_unless($inscricao->concurso_id === $concurso->id, 404);

        return view('investigacao-cientifica.concursos.inscricao', compact('concurso', 'inscricao'));
    }

    public function update(Request $request, Concurso $concurso, ConcursoInscricao $inscricao)
    {
        Gate::authorize('update', $concurso);
        abort_unless($inscricao->concurso_id === $concurso->id, 404);

        $data = $request->validate(['estado' => ['required', 'in:recebida,revisao_documental,em_analise,aprovada,rejeitada']]);
        if ($data['estado'] !== 'revisao_documental') {
            $data['documentos_em_revisao'] = null;
        }
        if ($data['estado'] !== 'aguarda_documentos') {
            $data['documentos_para_substituir'] = null;
            $data['substituicao_token_hash'] = null;
            $data['substituicao_expira_em'] = null;
            $data['substituicao_motivo'] = null;
        }
        $inscricao->update($data);

        return back()->with('status', 'Estado da inscrição atualizado.');
    }

    public function pedirSubstituicao(Request $request, Concurso $concurso, ConcursoInscricao $inscricao)
    {
        Gate::authorize('update', $concurso);
        abort_unless($inscricao->concurso_id === $concurso->id, 404);

        $data = $request->validate([
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*' => ['required', 'integer', 'min:0'],
            'motivo' => ['nullable', 'string', 'max:2000'],
        ]);
        $disponiveis = $inscricao->documentos ?: [['nome' => 'Documentos de candidatura']];
        $indices = array_values(array_unique(array_map('intval', $data['documentos'])));
        foreach ($indices as $indice) {
            if (! array_key_exists($indice, $disponiveis)) {
                throw ValidationException::withMessages(['documentos' => 'Selecione apenas documentos desta inscrição.']);
            }
        }

        $token = Str::random(64);
        $anteriores = $inscricao->only([
            'estado', 'documentos_para_substituir', 'substituicao_token_hash',
            'substituicao_expira_em', 'substituicao_motivo',
        ]);
        $inscricao->update([
            'estado' => 'aguarda_documentos',
            'documentos_para_substituir' => $indices,
            'substituicao_token_hash' => hash('sha256', $token),
            'substituicao_expira_em' => now()->addDays(14),
            'substituicao_motivo' => $data['motivo'] ?? null,
        ]);

        try {
            Mail::to($inscricao->email)->send(new ConcursoDocumentosSubstituicao(
                $inscricao->load('concurso'),
                array_map(fn ($indice) => $disponiveis[$indice]['nome'], $indices),
                route('concursos.inscricoes.substituir.show', [$inscricao, $token]),
                $data['motivo'] ?? null,
            ));
        } catch (\Throwable $e) {
            $inscricao->update($anteriores);
            report($e);
            return back()->with('error', 'Não foi possível enviar o email. O pedido de substituição não foi ativado.');
        }

        return back()->with('status', 'Pedido enviado ao candidato. O link de substituição expira em 14 dias.');
    }

    public function documento(Concurso $concurso, ConcursoInscricao $inscricao)
    {
        Gate::authorize('viewAny', Concurso::class);
        abort_unless($inscricao->concurso_id === $concurso->id, 404);
        abort_unless(Storage::disk('local')->exists($inscricao->documento_path), 404);

        return Storage::disk('local')->download($inscricao->documento_path, 'inscricao-'.$inscricao->id.'.pdf');
    }

    public function documentos(Concurso $concurso, ConcursoInscricao $inscricao, int $indice)
    {
        Gate::authorize('viewAny', Concurso::class);
        abort_unless($inscricao->concurso_id === $concurso->id, 404);

        $documento = ($inscricao->documentos ?? [])[$indice] ?? null;
        abort_unless($documento && Storage::disk('local')->exists($documento['path']), 404);

        return Storage::disk('local')->download($documento['path'], 'documento-'.$inscricao->id.'-'.($indice + 1).'.pdf');
    }
}
