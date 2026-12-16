<?php

use App\Models\Concurso;
use App\Models\ConcursoInscricao;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function concursoAberto(): Concurso
{
    return Concurso::create([
        'title' => 'Concurso Docente',
        'status' => 'published',
        'aceita_inscricoes' => true,
        'inscricoes_ate' => now()->addDays(2)->toDateString(),
    ]);
}

test('inscrições públicas são guardadas fora das candidaturas académicas', function () {
    Storage::fake('local');
    $concurso = concursoAberto();

    $this->get(route('concursos.inscricao.create', $concurso))
        ->assertOk()->assertSee('Concurso Docente');

    $this->post(route('concursos.inscricao.store', $concurso), [
        'nome' => 'Ana Silva',
        'bi' => '123456789LA001',
        'email' => 'ana@example.test',
        'telefone' => '923000000',
        'documento' => UploadedFile::fake()->create('dossier.pdf', 100, 'application/pdf'),
        'consentimento' => '1',
    ])->assertRedirect(route('trabalhe-conosco'));

    $inscricao = ConcursoInscricao::sole();
    expect($inscricao->concurso_id)->toBe($concurso->id);
    expect($inscricao->estado)->toBe('recebida');
    Storage::disk('local')->assertExists($inscricao->documento_path);
    $this->assertDatabaseMissing('candidaturas', ['bi' => '123456789LA001']);

    $this->post(route('concursos.inscricao.store', $concurso), [
        'nome' => 'Ana Silva', 'bi' => '123456789LA001',
        'email' => 'ana@example.test', 'telefone' => '923000000',
        'documento' => UploadedFile::fake()->create('dossier.pdf', 100, 'application/pdf'),
        'consentimento' => '1',
    ])->assertSessionHasErrors('bi');
});

test('admin controla a abertura e o prazo das inscrições por concurso', function () {
    $this->actingAs(securityUser('admin'))
        ->post(route('admin.concursos.store'), [
            'title' => 'Concurso Docente',
            'status' => 'draft',
            'aceita_inscricoes' => '1',
            'inscricoes_ate' => now()->addWeek()->toDateString(),
        ])->assertRedirect(route('admin.concursos.index'));

    $concurso = Concurso::sole();
    expect($concurso->aceita_inscricoes)->toBeTrue();
    expect($concurso->inscricoesAbertas())->toBeFalse();

    $this->put(route('admin.concursos.update', $concurso), [
        'title' => 'Concurso Docente',
        'status' => 'draft',
        'inscricoes_ate' => null,
    ])->assertRedirect(route('admin.concursos.index'));
    expect($concurso->fresh()->aceita_inscricoes)->toBeFalse();
});

test('concursos fechados ou em rascunho não recebem inscrições', function () {
    $concurso = concursoAberto();
    $concurso->update(['inscricoes_ate' => now()->subDay()->toDateString()]);
    $this->get(route('concursos.inscricao.create', $concurso))->assertNotFound();
    $this->post(route('concursos.inscricao.store', $concurso))->assertNotFound();

    $concurso->update(['inscricoes_ate' => null, 'status' => 'draft']);
    $this->get(route('concursos.inscricao.create', $concurso))->assertNotFound();
});

test('documentos inválidos e ausência de consentimento não criam inscrição', function () {
    Storage::fake('local');
    $concurso = concursoAberto();

    $this->post(route('concursos.inscricao.store', $concurso), [
        'nome' => 'Ana Silva', 'bi' => '123456789LA001',
        'email' => 'ana@example.test', 'telefone' => '923000000',
        'documento' => UploadedFile::fake()->create('dossier.txt', 100, 'text/plain'),
    ])->assertSessionHasErrors(['documento', 'consentimento']);

    expect(ConcursoInscricao::count())->toBe(0);
    expect(Storage::disk('local')->allFiles('concursos/inscricoes'))->toBe([]);
});

test('apenas administradores gerem e descarregam documentos de concursos', function () {
    Storage::fake('local');
    $concurso = concursoAberto();
    $inscricao = $concurso->inscricoes()->create([
        'nome' => 'Ana Silva', 'bi' => '123456789LA001',
        'email' => 'ana@example.test', 'telefone' => '923000000',
        'documento_path' => 'concursos/inscricoes/test.pdf',
        'documento_nome' => 'test.pdf',
    ]);
    Storage::disk('local')->put($inscricao->documento_path, '%PDF-test');

    $this->get(route('admin.concursos.inscricoes.index', $concurso))->assertRedirect();
    $this->actingAs(securityUser('alumni'))
        ->get(route('admin.concursos.inscricoes.documento', [$concurso, $inscricao]))
        ->assertRedirect(route('login'));

    $this->actingAs(securityUser('admin'))
        ->get(route('admin.concursos.inscricoes.index', $concurso))
        ->assertOk()->assertSee('Ana Silva');
    $this->patch(route('admin.concursos.inscricoes.update', [$concurso, $inscricao]), [
        'estado' => 'em_analise',
    ])->assertRedirect();
    expect($inscricao->fresh()->estado)->toBe('em_analise');
    $this->get(route('admin.concursos.inscricoes.documento', [$concurso, $inscricao]))->assertOk();
});

test('inscrições de outro concurso não podem ser vistas nem alteradas neste painel', function () {
    Storage::fake('local');
    $concurso = concursoAberto();
    $outro = concursoAberto();
    $inscricao = $outro->inscricoes()->create([
        'nome' => 'Ana Silva', 'bi' => '123456789LA001',
        'email' => 'ana@example.test', 'telefone' => '923000000',
        'documento_path' => 'concursos/inscricoes/test.pdf',
        'documento_nome' => 'test.pdf',
    ]);
    Storage::disk('local')->put($inscricao->documento_path, '%PDF-test');

    $this->actingAs(securityUser('admin'))
        ->get(route('admin.concursos.inscricoes.index', $concurso))
        ->assertOk()->assertDontSee('Ana Silva');
    $this->get(route('admin.concursos.inscricoes.show', [$concurso, $inscricao]))->assertNotFound();
    $this->get(route('admin.concursos.inscricoes.documento', [$concurso, $inscricao]))->assertNotFound();
    $this->patch(route('admin.concursos.inscricoes.update', [$concurso, $inscricao]), [
        'estado' => 'aprovada',
    ])->assertNotFound();
    expect($inscricao->fresh()->estado)->toBe('recebida');
});
