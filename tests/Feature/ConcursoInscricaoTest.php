<?php

use App\Models\Concurso;
use App\Models\ConcursoInscricao;
use App\Models\User;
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

function utilizadorConcurso(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    return $user;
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

test('concursos fechados ou em rascunho não recebem inscrições', function () {
    $concurso = concursoAberto();
    $concurso->update(['inscricoes_ate' => now()->subDay()->toDateString()]);
    $this->get(route('concursos.inscricao.create', $concurso))->assertNotFound();
    $this->post(route('concursos.inscricao.store', $concurso))->assertNotFound();

    $concurso->update(['inscricoes_ate' => null, 'status' => 'draft']);
    $this->get(route('concursos.inscricao.create', $concurso))->assertNotFound();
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
    $this->actingAs(utilizadorConcurso('alumni'))
        ->get(route('admin.concursos.inscricoes.documento', [$concurso, $inscricao]))
        ->assertRedirect(route('login'));

    $this->actingAs(utilizadorConcurso('admin'))
        ->get(route('admin.concursos.inscricoes.index', $concurso))
        ->assertOk()->assertSee('Ana Silva');
    $this->patch(route('admin.concursos.inscricoes.update', [$concurso, $inscricao]), [
        'estado' => 'em_analise',
    ])->assertRedirect();
    expect($inscricao->fresh()->estado)->toBe('em_analise');
    $this->get(route('admin.concursos.inscricoes.documento', [$concurso, $inscricao]))->assertOk();
});
