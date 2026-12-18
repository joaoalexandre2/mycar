<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro imutável de uma montagem, rodízio, desmontagem ou volta da recapagem. */
class PneuMovimentacao extends Model
{
    use PertenceAConta;

    protected $table = 'pneu_movimentacoes';

    protected $fillable = [
        'pneu_id',
        'veiculo_conta_id',
        'tipo',
        'posicao',
        'posicao_anterior',
        'destino',
        'km_veiculo',
        'observacoes',
        'user_id',
        'realizado_em',
    ];

    protected function casts(): array
    {
        return ['realizado_em' => 'datetime'];
    }

    /** @return BelongsTo<Pneu, $this> */
    public function pneu(): BelongsTo
    {
        return $this->belongsTo(Pneu::class, 'pneu_id');
    }

    /** @return BelongsTo<VeiculoConta, $this> */
    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_conta_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
