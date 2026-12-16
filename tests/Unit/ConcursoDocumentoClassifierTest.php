<?php

use App\Support\ConcursoDocumentoClassifier;

test('classificador aceita documentos comuns e recusa ficheiros trocados ou vazios', function () {
    $classificador = new ConcursoDocumentoClassifier();

    expect($classificador->erro('Bilhete de Identidade', 'República de Angola Bilhete de Identidade Ana Silva', null))->toBeNull();
    expect($classificador->erro('Certificado de habilitações', 'Certificado de habilitações do curso de Matemática', null))->toBeNull();
    expect($classificador->erro('Bilhete de Identidade', 'Certificado de habilitações do curso de Matemática', null))->not->toBeNull();
    expect($classificador->erro('Atestado médico', 'Atestado médico emitido em Luanda', null))->toBeNull();
    expect($classificador->erro('Atestado médico', 'Declaração de residência emitida em Luanda', null))->not->toBeNull();
    expect($classificador->erro('Bilhete de Identidade', '', 2))->toContain('página 2');
});

test('o BI precisa de conter o número e o primeiro e último nomes do candidato', function () {
    $classificador = new ConcursoDocumentoClassifier();
    $texto = 'República de Angola Bilhete de Identidade 123 456 789 LA 001 Ana Maria da Silva';

    expect($classificador->erro('Bilhete de Identidade', $texto, null, '123456789LA001', 'Ana Maria da Silva'))->toBeNull();
    expect($classificador->erro('Bilhete de Identidade', 'Republica de Angola Bilhete de Identidade 123456789LAOO1 Ana Siva', null, '123456789LA001', 'Ana Maria da Silva'))->toBeNull();
    expect($classificador->erro('Bilhete de Identidade', $texto, null, '987654321LA001', 'Ana Maria da Silva'))->toContain('número do BI');
    expect($classificador->erro('Bilhete de Identidade', $texto, null, '123456789LA001', 'Maria Ferreira'))->toContain('nome');
});
