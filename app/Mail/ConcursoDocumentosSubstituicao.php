<?php

namespace App\Mail;

use App\Models\ConcursoInscricao;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ConcursoDocumentosSubstituicao extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ConcursoInscricao $inscricao,
        public array $nomesDocumentos,
        public string $url,
        public ?string $motivo,
    ) {}

    public function build(): static
    {
        return $this->subject('Pedido de substituição de documentos — '.$this->inscricao->concurso->title)
            ->view('emails.concurso_documentos_substituicao');
    }
}
