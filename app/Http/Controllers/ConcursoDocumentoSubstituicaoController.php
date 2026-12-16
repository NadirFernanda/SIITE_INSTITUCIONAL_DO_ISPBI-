<?php

namespace App\Http\Controllers;

use App\Models\ConcursoInscricao;
use App\Support\ConcursoDocumentoClassifier;
use App\Support\ConcursoDocumentosValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConcursoDocumentoSubstituicaoController extends Controller
{
    public function show(ConcursoInscricao $inscricao, string $token)
    {
        abort_unless($inscricao->podeSubstituirCom($token), 404);

        $disponiveis = $inscricao->documentos ?: [['nome' => 'Documentos de candidatura']];
        $documentos = collect($inscricao->documentos_para_substituir)
            ->mapWithKeys(fn ($indice) => [$indice => $disponiveis[$indice]['nome']]);

        return response()->view('pages.concurso-documentos-substituicao', compact('inscricao', 'token', 'documentos'))
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, ConcursoInscricao $inscricao, string $token, ConcursoDocumentosValidator $validator, ConcursoDocumentoClassifier $classifier)
    {
        abort_unless($inscricao->podeSubstituirCom($token), 404);

        $indices = $inscricao->documentos_para_substituir;
        $disponiveis = $inscricao->documentos ?: [['nome' => 'Documentos de candidatura']];
        $regras = ['documentos' => ['required', 'array', 'size:'.count($indices)]];
        foreach ($indices as $indice) {
            $regras["documentos.$indice"] = ['required', 'file', 'mimes:pdf', 'max:10240'];
        }
        $request->validate($regras);

        $documentos = [];
        foreach ($indices as $indice) {
            $nome = $disponiveis[$indice]['nome'];
            $documentos[] = [
                'field' => "documentos.$indice",
                'label' => $nome,
                'path' => $request->file("documentos.$indice")->getRealPath(),
                'identity' => $classifier->ehIdentidade($nome),
            ];
        }
        $revisao = $validator->validar($documentos, $inscricao->bi, $inscricao->nome);

        $guardados = [];
        try {
            foreach ($indices as $indice) {
                $ficheiro = $request->file("documentos.$indice");
                $caminho = $ficheiro->store('concursos/inscricoes', 'local');
                abort_unless($caminho, 500, 'Não foi possível guardar o PDF. Tente novamente.');
                $guardados[$indice] = [
                    'nome' => $disponiveis[$indice]['nome'],
                    'path' => $caminho,
                    'ficheiro' => basename($ficheiro->getClientOriginalName()),
                ];
            }

            $antigos = DB::transaction(function () use ($inscricao, $token, $guardados, $revisao) {
                $atual = ConcursoInscricao::whereKey($inscricao->id)->lockForUpdate()->firstOrFail();
                abort_unless($atual->podeSubstituirCom($token), 404);

                $lista = $atual->documentos;
                $antigos = [];
                foreach ($guardados as $indice => $documento) {
                    $antigos[] = $lista[$indice]['path'] ?? $atual->documento_path;
                    if ($lista !== null) {
                        $lista[$indice] = $documento;
                    }
                }
                $primeiro = $guardados[0] ?? null;
                $atual->update([
                    'documentos' => $lista,
                    'documento_path' => $primeiro['path'] ?? $atual->documento_path,
                    'documento_nome' => $primeiro['ficheiro'] ?? $atual->documento_nome,
                    'estado' => $revisao ? 'revisao_documental' : 'em_analise',
                    'documentos_em_revisao' => $revisao ?: null,
                    'documentos_para_substituir' => null,
                    'substituicao_token_hash' => null,
                    'substituicao_expira_em' => null,
                    'substituicao_motivo' => null,
                ]);

                $emUso = array_column($lista ?? [], 'path');
                $emUso[] = $atual->documento_path;

                return array_values(array_diff($antigos, $emUso));
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_column($guardados, 'path'));
            throw $e;
        }

        Storage::disk('local')->delete($antigos);

        return redirect()->route('trabalhe-conosco')
            ->with('status', 'Documentos substituídos com sucesso. A sua inscrição continua em análise.');
    }
}
