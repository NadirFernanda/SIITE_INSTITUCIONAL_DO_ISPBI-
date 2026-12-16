<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ConcursoDocumentoInspector
{
    /**
     * @param  array<int, array{field: string, label: string, path: string, identity: bool}>  $documentos
     * @return array<int, array{text: string, blank_page: int|null, pages: int, error?: string}>
     */
    public function inspect(array $documentos): array
    {
        $process = new Process(['node', base_path('scripts/inspect_concurso_documents.cjs')]);
        $process->setInput(json_encode($documentos, JSON_THROW_ON_ERROR));
        $process->setTimeout(120);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw ValidationException::withMessages([
                $documentos[0]['field'] => 'A análise dos documentos demorou demasiado. Tente novamente com PDFs menores.',
            ]);
        }

        $resultado = json_decode($process->getOutput(), true);
        if (! $process->isSuccessful() || ! is_array($resultado) || count($resultado) !== count($documentos)) {
            throw ValidationException::withMessages([
                $documentos[0]['field'] => 'Não foi possível analisar os PDFs agora. Tente novamente mais tarde.',
            ]);
        }

        return $resultado;
    }
}
