<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** O que acompanha o veículo da frota (cartão de abastecimento, manual, CRLV, gás, filtros) e a quantidade. */
class VeiculoInventarioItem extends Model
{
    use PertenceAConta;

    protected $table = 'veiculo_inventario_itens';

    protected $fillable = ['veiculo_conta_id', 'nome', 'quantidade', 'unidade'];

    protected function casts(): array
    {
        return ['quantidade' => 'decimal:2'];
    }

    /** @return BelongsTo<VeiculoConta, $this> */
    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_conta_id');
    }
}
