<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AdmissionCycle extends Model
{
    protected $fillable = ['code', 'active_key'];

    public static function active(): self
    {
        $cycle = self::where('active_key', 1)->first();

        if (! $cycle) {
            throw ValidationException::withMessages([
                'edicao' => 'Não existe uma edição de admissão activa. Peça à Administração para a configurar.',
            ]);
        }

        return $cycle;
    }
}
