<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Plano de preventiva: por data, por horas, ou pelos dois (vence o primeiro limite atingido). */
class RefrigeracaoPlanoPreventivo extends Model
{
    use PertenceAConta;

    protected $table = 'refrigeracao_planos_preventivos';

    protected $fillable = [
        'nome',
        'descricao',
        'modelo_id',
        'intervalo_dias',
        'intervalo_horas',
        'antecedencia_dias',
        'antecedencia_horas',
        'ativo',
    ];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /** @return BelongsTo<RefrigeracaoModelo, $this> */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoModelo::class, 'modelo_id');
    }
}
