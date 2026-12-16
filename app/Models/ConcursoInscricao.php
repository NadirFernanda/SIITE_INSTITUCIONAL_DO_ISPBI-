<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConcursoInscricao extends Model
{
    protected $table = 'concurso_inscricoes';

    protected $fillable = [
        'concurso_id', 'nome', 'bi', 'email', 'telefone', 'observacoes',
        'documento_path', 'documento_nome', 'documentos', 'estado',
        'documentos_em_revisao', 'documentos_para_substituir', 'substituicao_token_hash',
        'substituicao_expira_em', 'substituicao_motivo',
    ];

    protected $casts = [
        'documentos' => 'array',
        'documentos_em_revisao' => 'array',
        'documentos_para_substituir' => 'array',
        'substituicao_expira_em' => 'datetime',
    ];

    public function concurso()
    {
        return $this->belongsTo(Concurso::class);
    }

    public function podeSubstituirCom(string $token): bool
    {
        return $this->estado === 'aguarda_documentos'
            && $this->substituicao_token_hash !== null
            && $this->substituicao_expira_em?->isFuture()
            && hash_equals($this->substituicao_token_hash, hash('sha256', $token));
    }
}
