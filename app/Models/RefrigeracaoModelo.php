<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modelo de equipamento de um fabricante (ex.: Carrier 1.800). */
class RefrigeracaoModelo extends Model
{
    use PertenceAConta;

    protected $table = 'refrigeracao_modelos';

    protected $fillable = ['fabricante_id', 'nome'];

    /** @return BelongsTo<RefrigeracaoFabricante, $this> */
    public function fabricante(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoFabricante::class, 'fabricante_id');
    }
}
