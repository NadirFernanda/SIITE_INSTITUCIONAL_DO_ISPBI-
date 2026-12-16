<?php

namespace App\Http\Controllers;

use App\Models\Concurso;
use App\Support\ConcursoDocumentoClassifier;
use App\Support\ConcursoDocumentoInspector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConcursoInscricaoController extends Controller
{
    public function create(Concurso $concurso)
    {
        abort_unless($concurso->inscricoesAbertas(), 404);

        return view('pages.concurso-inscricao', compact('concurso'));
    }

    public function store(Request $request, Concurso $concurso, ConcursoDocumentoInspector $inspector, ConcursoDocumentoClassifier $classifier)
    {
        abort_unless($concurso->inscricoesAbertas(), 404);

        if ($request->filled('bi')) {
            $request->merge(['bi' => mb_strtoupper(trim((string) $request->input('bi')))]);
        }

        $exigidos = $concurso->documentos_exigidos ?? [];
        $regrasDocumentos = $exigidos
            ? collect($exigidos)->keys()->mapWithKeys(fn ($indice) => ["documentos.$indice" => ['required', 'file', 'mimes:pdf', 'max:10240']])->all()
            : ['documento' => ['required', 'file', 'mimes:pdf', 'max:10240']];

        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'bi' => ['required', 'string', 'max:40', Rule::unique('concurso_inscricoes', 'bi')->where('concurso_id', $concurso->id)],
            'email' => ['required', 'email', 'max:255'],
            'telefone' => ['required', 'string', 'max:40'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            ...$regrasDocumentos,
            'consentimento' => ['accepted'],
        ], [
            'bi.unique' => 'Já existe uma inscrição com este BI neste concurso.',
            'documento.mimes' => 'O documento deve estar em formato PDF.',
            'documentos.*.mimes' => 'Todos os documentos devem estar em formato PDF.',
        ]);

        $documentos = [];
        foreach ($exigidos as $indice => $nome) {
            $documentos[] = [
                'field' => "documentos.$indice",
                'label' => $nome,
                'path' => $request->file("documentos.$indice")->getRealPath(),
                'identity' => $classifier->ehIdentidade($nome),
            ];
        }
        if (! $exigidos) {
            $documentos[] = [
                'field' => 'documento',
                'label' => 'Documentos de candidatura',
                'path' => $request->file('documento')->getRealPath(),
                'identity' => false,
            ];
        }

        $resultados = $inspector->inspect($documentos);
        $erros = [];
        foreach ($documentos as $indice => $documento) {
            $resultado = $resultados[$indice];
            $erro = isset($resultado['error'])
                ? ($resultado['error'] === 'too-many-pages'
                    ? "O PDF de {$documento['label']} tem mais de 100 páginas. Envie um ficheiro mais curto."
                    : "O PDF de {$documento['label']} não pôde ser lido. Envie um PDF válido.")
                : $classifier->erro(
                    $documento['label'],
                    (string) ($resultado['text'] ?? ''),
                    isset($resultado['blank_page']) ? (int) $resultado['blank_page'] : null,
                    $data['bi'],
                    $data['nome'],
                );
            if ($erro !== null) {
                $erros[$documento['field']] = $erro;
            }
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        $guardados = [];
        try {
            foreach ($exigidos as $indice => $nome) {
                $ficheiro = $request->file("documentos.$indice");
                $caminho = $ficheiro->store('concursos/inscricoes', 'local');
                abort_unless($caminho, 500, 'Não foi possível guardar os documentos. Tente novamente.');
                $guardados[] = [
                    'nome' => $nome,
                    'path' => $caminho,
                    'ficheiro' => basename($ficheiro->getClientOriginalName()),
                ];
            }

            if (! $exigidos) {
                $ficheiro = $request->file('documento');
                $caminho = $ficheiro->store('concursos/inscricoes', 'local');
                abort_unless($caminho, 500, 'Não foi possível guardar o documento. Tente novamente.');
                $guardados[] = [
                    'nome' => 'Documentos de candidatura',
                    'path' => $caminho,
                    'ficheiro' => basename($ficheiro->getClientOriginalName()),
                ];
            }

            $concurso->inscricoes()->create([
                'nome' => $data['nome'],
                'bi' => $data['bi'],
                'email' => $data['email'],
                'telefone' => $data['telefone'],
                'observacoes' => $data['observacoes'] ?? null,
                'documento_path' => $guardados[0]['path'],
                'documento_nome' => $guardados[0]['ficheiro'],
                'documentos' => $exigidos ? $guardados : null,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_column($guardados, 'path'));
            throw $e;
        }

        return redirect()->route('trabalhe-conosco')
            ->with('status', 'Inscrição recebida com sucesso. Guarde o título do concurso e o seu BI para referência.');
    }
}
