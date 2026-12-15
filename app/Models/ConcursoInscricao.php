<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConcursoInscricao extends Model
{
    protected $table = 'concurso_inscricoes';

    protected $fillable = [
        'concurso_id', 'nome', 'bi', 'email', 'telefone', 'observacoes',
        'documento_path', 'documento_nome', 'documentos', 'estado',
    ];

    protected $casts = ['documentos' => 'array'];

    public function concurso()
    {
        return $this->belongsTo(Concurso::class);
    }
}
