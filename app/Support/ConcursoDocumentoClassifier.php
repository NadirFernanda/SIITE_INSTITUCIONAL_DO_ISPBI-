<?php

namespace App\Support;

use Illuminate\Support\Str;

class ConcursoDocumentoClassifier
{
    public function erro(string $nome, string $texto, float $inkRatio): ?string
    {
        if ($inkRatio < 0.001) {
            return "O PDF de {$nome} parece estar em branco. Envie uma cópia legível.";
        }

        $texto = $this->normalizar($texto);
        if (mb_strlen(preg_replace('/[^a-z0-9]/', '', $texto)) < 20) {
            return "Não foi possível ler o PDF de {$nome}. Envie uma digitalização nítida e completa.";
        }

        $tipo = $this->tipo($this->normalizar($nome));
        $corresponde = $tipo !== null
            ? $this->corresponde($tipo, $texto)
            : $this->correspondeNome($this->normalizar($nome), $texto);
        if (! $corresponde) {
            return "O ficheiro enviado para {$nome} não parece corresponder ao documento pedido. Anexe o PDF correto neste campo.";
        }

        return null;
    }

    private function normalizar(string $valor): string
    {
        return mb_strtolower(Str::ascii($valor));
    }

    private function tipo(string $nome): ?string
    {
        return match (true) {
            preg_match('/\b(bilhete de identidade|cartao de cidadao|documento de identidade|\bbi\b)/', $nome) === 1 => 'identidade',
            str_contains($nome, 'certificado') || str_contains($nome, 'habilitacoes') => 'certificado',
            str_contains($nome, 'diploma') => 'diploma',
            str_contains($nome, 'curriculum') || str_contains($nome, 'curriculo') => 'curriculo',
            str_contains($nome, 'requerimento') => 'requerimento',
            str_contains($nome, 'tempo de servico') || str_contains($nome, 'prestacao de servico') => 'servico',
            str_contains($nome, 'producao cientifica') => 'producao',
            str_contains($nome, 'reconhecimento de estudos') || str_contains($nome, 'equivalencia') => 'equivalencia',
            default => null,
        };
    }

    private function corresponde(string $tipo, string $texto): bool
    {
        return match ($tipo) {
            'identidade' => $this->tem($texto, ['bilhete de identidade', 'cartao de cidadao', 'identidade nacional']),
            'certificado' => $this->tem($texto, ['certificado', 'certidao', 'declaracao'])
                && $this->tem($texto, ['habilitacoes', 'estudos', 'conclusao', 'aproveitamento', 'ensino', 'curso', 'classe']),
            'diploma' => $this->tem($texto, ['diploma', 'licenciado', 'bacharel', 'mestre', 'doutor'])
                && $this->tem($texto, ['curso', 'grau', 'universidade', 'instituto', 'academico']),
            'curriculo' => $this->tem($texto, ['curriculum vitae', 'curriculo', 'experiencia profissional', 'formacao academica']),
            'requerimento' => $this->tem($texto, ['requerimento', 'venho por este meio', 'venho requerer', 'solicito'])
                && $this->tem($texto, ['candidatura', 'concurso', 'vaga', 'admissao', 'recrutamento']),
            'servico' => $this->tem($texto, ['servico', 'efectividade', 'efetividade'])
                && $this->tem($texto, ['declaracao', 'comprovativo', 'tempo de servico']),
            'producao' => $this->tem($texto, ['artigo', 'publicacao', 'investigacao', 'revista', 'doi', 'isbn']),
            'equivalencia' => $this->tem($texto, ['equivalencia', 'reconhecimento', 'homologacao']),
            default => true,
        };
    }

    private function tem(string $texto, array $termos): bool
    {
        foreach ($termos as $termo) {
            if (str_contains($texto, $termo)) {
                return true;
            }
        }

        return false;
    }

    private function correspondeNome(string $nome, string $texto): bool
    {
        $palavras = preg_split('/[^a-z0-9]+/', $nome) ?: [];
        $ignorar = ['documento', 'documentos', 'comprovativo', 'copia', 'fotocopia', 'autenticada', 'candidatura', 'anexo'];
        foreach ($palavras as $palavra) {
            if (mb_strlen($palavra) >= 5 && ! in_array($palavra, $ignorar, true) && str_contains($texto, $palavra)) {
                return true;
            }
        }

        return count(array_filter($palavras, fn ($palavra) => mb_strlen($palavra) >= 5 && ! in_array($palavra, $ignorar, true))) === 0;
    }
}
