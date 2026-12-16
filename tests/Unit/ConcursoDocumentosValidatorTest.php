<?php

use App\Support\ConcursoDocumentoClassifier;
use App\Support\ConcursoDocumentoInspector;
use App\Support\ConcursoDocumentosValidator;
use App\Support\ConcursoPdfSecurity;
use Illuminate\Validation\ValidationException;

uses(Tests\TestCase::class);

function validarConcursoComMocks(bool $limpo, array $resultado): array
{
    $security = Mockery::mock(ConcursoPdfSecurity::class);
    $security->shouldReceive('scan')->once()->with('/tmp/bi.pdf')->andReturn($limpo);
    $inspector = Mockery::mock(ConcursoDocumentoInspector::class);
    if ($limpo) {
        $inspector->shouldReceive('inspect')->once()->andReturn([$resultado]);
    } else {
        $inspector->shouldNotReceive('inspect');
    }

    return (new ConcursoDocumentosValidator($security, $inspector, new ConcursoDocumentoClassifier))->validar([
        ['field' => 'documentos.0', 'label' => 'Bilhete de Identidade', 'path' => '/tmp/bi.pdf', 'identity' => true],
    ], '123456789LA001', 'Ana Silva');
}

test('digitalização pouco nítida entra em revisão manual', function () {
    $revisao = validarConcursoComMocks(true, [
        'text' => 'República de Angola Bilhete de Identidade 123456789LA001 de Ana Silva',
        'blank_page' => null, 'ocr_used' => true, 'confidence' => 54,
    ]);

    expect($revisao)->toHaveCount(1);
    expect($revisao[0]['campo'])->toBe('documentos.0');
});

test('BI trocado com leitura OCR incerta entra em revisão manual', function () {
    $revisao = validarConcursoComMocks(true, [
        'text' => 'República de Angola Bilhete de Identidade 999999999LA999 de Ana Silva',
        'blank_page' => null, 'ocr_used' => true, 'confidence' => 50,
    ]);

    expect($revisao)->toHaveCount(1);
});

test('PDF infetado é recusado antes de ser processado', function () {
    expect(fn () => validarConcursoComMocks(false, []))->toThrow(ValidationException::class);
});

test('página em branco continua recusada mesmo com OCR incerto', function () {
    expect(fn () => validarConcursoComMocks(true, [
        'text' => 'República de Angola Bilhete de Identidade de Ana Silva',
        'blank_page' => 2, 'ocr_used' => true, 'confidence' => 30,
    ]))->toThrow(ValidationException::class);
});
