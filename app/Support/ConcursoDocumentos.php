<?php

namespace App\Support;

class ConcursoDocumentos
{
    public static function sugestoes(string $perfil): array
    {
        $gerais = [
            'Requerimento de candidatura',
            'Bilhete de Identidade',
            'Certificado de habilitações',
        ];

        return $perfil === 'docente' ? [
            ...$gerais,
            'Diploma académico',
            'Curriculum Vitae documentado',
        ] : $gerais;
    }

    public static function normalizar(string $texto): array
    {
        $nomes = array_map('trim', preg_split('/\R/u', $texto) ?: []);
        $nomes = array_values(array_filter($nomes, fn ($nome) => $nome !== ''));

        return array_values(array_unique($nomes));
    }
}
