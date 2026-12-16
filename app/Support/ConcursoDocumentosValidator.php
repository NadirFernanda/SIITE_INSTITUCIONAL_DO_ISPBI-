<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class ConcursoDocumentosValidator
{
    public function __construct(
        private readonly ConcursoPdfSecurity $security,
        private readonly ConcursoDocumentoInspector $inspector,
        private readonly ConcursoDocumentoClassifier $classifier,
    ) {}

    /**
     * @param  array<int, array{field: string, label: string, path: string, identity: bool}>  $documentos
     * @return array<int, array{campo: string, motivo: string}>
     */
    public function validar(array $documentos, string $bi, string $nome): array
    {
        $erros = [];
        foreach ($documentos as $documento) {
            try {
                if (! $this->security->scan($documento['path'])) {
                    $erros[$documento['field']] = "O PDF de {$documento['label']} foi recusado pela análise de segurança. Envie outro ficheiro.";
                }
            } catch (\Throwable) {
                $erros[$documento['field']] = 'A análise de segurança está indisponível. Tente enviar os documentos mais tarde.';
            }
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        $resultados = $this->inspector->inspect($documentos);
        $revisao = [];
        foreach ($documentos as $indice => $documento) {
            $resultado = $resultados[$indice];
            $erro = isset($resultado['error'])
                ? ($resultado['error'] === 'too-many-pages'
                    ? "O PDF de {$documento['label']} tem mais de 100 páginas. Envie um ficheiro mais curto."
                    : "O PDF de {$documento['label']} não pôde ser lido. Envie um PDF válido.")
                : $this->classifier->erro(
                    $documento['label'],
                    (string) ($resultado['text'] ?? ''),
                    isset($resultado['blank_page']) ? (int) $resultado['blank_page'] : null,
                    $bi,
                    $nome,
                );

            $confidence = (float) ($resultado['confidence'] ?? 100);
            $ocrUsed = (bool) ($resultado['ocr_used'] ?? false);
            $readable = mb_strlen(preg_replace('/[^\p{L}\p{N}]/u', '', (string) ($resultado['text'] ?? ''))) >= 20;
            if ($erro !== null && $ocrUsed && $confidence < 65 && $readable && ! isset($resultado['error']) && ! isset($resultado['blank_page'])) {
                $revisao[] = ['campo' => $documento['field'], 'motivo' => 'Confirmar manualmente o documento e os dados lidos pela digitalização.'];
            } elseif ($erro !== null) {
                $erros[$documento['field']] = $erro;
            } elseif ($ocrUsed && $confidence < 60) {
                $revisao[] = ['campo' => $documento['field'], 'motivo' => 'Digitalização com leitura automática pouco nítida.'];
            }
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        return $revisao;
    }
}
