<?php

use App\Support\ConcursoDocumentoClassifier;

test('classificador aceita documentos comuns e recusa ficheiros trocados ou vazios', function () {
    $classificador = new ConcursoDocumentoClassifier();

    expect($classificador->erro('Bilhete de Identidade', 'República de Angola Bilhete de Identidade Ana Silva', 0.04))->toBeNull();
    expect($classificador->erro('Certificado de habilitações', 'Certificado de habilitações do curso de Matemática', 0.03))->toBeNull();
    expect($classificador->erro('Bilhete de Identidade', 'Certificado de habilitações do curso de Matemática', 0.03))->not->toBeNull();
    expect($classificador->erro('Atestado médico', 'Atestado médico emitido em Luanda', 0.03))->toBeNull();
    expect($classificador->erro('Atestado médico', 'Declaração de residência emitida em Luanda', 0.03))->not->toBeNull();
    expect($classificador->erro('Bilhete de Identidade', '', 0))->toContain('branco');
});
