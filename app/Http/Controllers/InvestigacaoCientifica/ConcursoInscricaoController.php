<?php

namespace App\Http\Controllers\InvestigacaoCientifica;

use App\Http\Controllers\Controller;
use App\Models\Concurso;
use App\Models\ConcursoInscricao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ConcursoInscricaoController extends Controller
{
    public function index(Request $request, Concurso $concurso)
    {
        Gate::authorize('viewAny', Concurso::class);

        $query = $concurso->inscricoes()->orderByDesc('created_at');
        if ($request->filled('estado') && in_array($request->input('estado'), ['recebida', 'em_analise', 'aprovada', 'rejeitada'], true)) {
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

        $data = $request->validate(['estado' => ['required', 'in:recebida,em_analise,aprovada,rejeitada']]);
        $inscricao->update($data);

        return back()->with('status', 'Estado da inscrição atualizado.');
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
