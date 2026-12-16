<?php

namespace App\Support;

class ConcursoDocumentos
{
    public static function perfilDaCarreira(string $carreira): string
    {
        return match ($carreira) {
            'Docente' => 'docente',
            'Investigação Científica' => 'investigacao',
            default => throw new \InvalidArgumentException('Carreira de concurso inválida.'),
        };
    }

    public static function sugestoes(string $perfil): array
    {
        $gerais = [
            'Requerimento de candidatura',
            'Bilhete de Identidade',
            'Certificado de habilitações',
        ];

        if ($perfil === 'docente') {
            return [...$gerais, 'Diploma académico', 'Curriculum Vitae documentado'];
        }

        if ($perfil === 'investigacao') {
            return [...$gerais, 'Diploma académico', 'Curriculum Vitae documentado', 'Comprovativo de produção científica'];
        }

        return $gerais;
    }

    public static function normalizar(string $texto): array
    {
        $nomes = array_map('trim', preg_split('/\R/u', $texto) ?: []);
        $nomes = array_values(array_filter($nomes, fn ($nome) => $nome !== ''));

        return array_values(array_unique($nomes));
    }
}
