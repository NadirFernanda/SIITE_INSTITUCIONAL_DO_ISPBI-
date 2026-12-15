<?php

namespace App\Http\Controllers;

use App\Models\Concurso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ConcursoInscricaoController extends Controller
{
    public function create(Concurso $concurso)
    {
        abort_unless($concurso->inscricoesAbertas(), 404);

        return view('pages.concurso-inscricao', compact('concurso'));
    }

    public function store(Request $request, Concurso $concurso)
    {
        abort_unless($concurso->inscricoesAbertas(), 404);

        if ($request->filled('bi')) {
            $request->merge(['bi' => mb_strtoupper(trim((string) $request->input('bi')))]);
        }

        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'bi' => ['required', 'string', 'max:40', Rule::unique('concurso_inscricoes', 'bi')->where('concurso_id', $concurso->id)],
            'email' => ['required', 'email', 'max:255'],
            'telefone' => ['required', 'string', 'max:40'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'documento' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'consentimento' => ['accepted'],
        ], [
            'bi.unique' => 'Já existe uma inscrição com este BI neste concurso.',
            'documento.mimes' => 'O documento deve estar em formato PDF.',
        ]);

        $file = $request->file('documento');
        $path = $file->store('concursos/inscricoes', 'local');
        abort_unless($path, 500, 'Não foi possível guardar o documento. Tente novamente.');

        try {
            $concurso->inscricoes()->create([
                'nome' => $data['nome'],
                'bi' => $data['bi'],
                'email' => $data['email'],
                'telefone' => $data['telefone'],
                'observacoes' => $data['observacoes'] ?? null,
                'documento_path' => $path,
                'documento_nome' => basename($file->getClientOriginalName()),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('trabalhe-conosco')
            ->with('status', 'Inscrição recebida com sucesso. Guarde o título do concurso e o seu BI para referência.');
    }
}
