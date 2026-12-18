<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro de uma revisão feita. Não se apaga: a correção é um novo registro. */
class RefrigeracaoExecucaoPreventiva extends Model
{
    use PertenceAConta;

    protected $table = 'refrigeracao_execucoes_preventivas';

    protected $fillable = [
        'equipamento_id',
        'plano_id',
        'realizado_em',
        'horimetro',
        'oficina',
        'custo',
        'observacoes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'realizado_em' => 'datetime',
            'custo' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<RefrigeracaoEquipamento, $this> */
    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoEquipamento::class, 'equipamento_id');
    }

    /** @return BelongsTo<RefrigeracaoPlanoPreventivo, $this> */
    public function plano(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoPlanoPreventivo::class, 'plano_id');
    }
}
