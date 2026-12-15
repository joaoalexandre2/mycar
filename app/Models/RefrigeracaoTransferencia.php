<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro imutável de uma troca de veículo (ou de remoção para o estoque) de um equipamento. */
class RefrigeracaoTransferencia extends Model
{
    use PertenceAConta;

    protected $table = 'refrigeracao_transferencias';

    protected $fillable = [
        'equipamento_id',
        'veiculo_origem_id',
        'veiculo_destino_id',
        'horimetro',
        'motivo',
        'observacoes',
        'user_id',
        'realizado_em',
    ];

    protected function casts(): array
    {
        return ['realizado_em' => 'datetime'];
    }

    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoEquipamento::class, 'equipamento_id');
    }

    public function veiculoOrigem(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_origem_id');
    }

    public function veiculoDestino(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_destino_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
