<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Item de reposição que acompanha o equipamento (jogo de correias, óleo, fluido) e a quantidade que há. */
class RefrigeracaoEstoqueItem extends Model
{
    use PertenceAConta;

    protected $table = 'refrigeracao_estoque_itens';

    protected $fillable = ['equipamento_id', 'nome', 'unidade', 'quantidade'];

    protected function casts(): array
    {
        return ['quantidade' => 'decimal:2'];
    }

    /** @return BelongsTo<RefrigeracaoEquipamento, $this> */
    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoEquipamento::class, 'equipamento_id');
    }
}
