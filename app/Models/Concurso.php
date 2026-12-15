<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Concurso extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title', 'summary', 'body', 'status', 'publish_at', 'created_by', 'area',
        'aceita_inscricoes', 'inscricoes_ate', 'perfil_documental', 'documentos_exigidos',
    ];

    protected $casts = [
        'publish_at' => 'datetime',
        'aceita_inscricoes' => 'boolean',
        'inscricoes_ate' => 'date',
        'documentos_exigidos' => 'array',
    ];

    public function inscricoes()
    {
        return $this->hasMany(ConcursoInscricao::class);
    }

    public function inscricoesAbertas(): bool
    {
        return $this->aceita_inscricoes
            && $this->status === 'published'
            && (! $this->publish_at || $this->publish_at->isPast())
            && (! $this->inscricoes_ate || $this->inscricoes_ate->isToday() || $this->inscricoes_ate->isFuture());
    }

    public function attachments()
    {
        return $this->hasMany(ConcursoAttachment::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            });
    }
}
