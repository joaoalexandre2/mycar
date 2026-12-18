<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Conserto fora do plano de preventiva. Não se apaga: o que mudou vira outro registro ou edição. */
class RefrigeracaoCorretiva extends Model
{
    use PertenceAConta;

    public const SITUACOES = ['feito', 'pendente'];

    protected $table = 'refrigeracao_corretivas';

    protected $fillable = [
        'equipamento_id',
        'descricao',
        'situacao',
        'realizado_em',
        'horimetro',
        'oficina',
        'custo',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'realizado_em' => 'date:Y-m-d',
            'custo' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<RefrigeracaoEquipamento, $this> */
    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoEquipamento::class, 'equipamento_id');
    }
}
