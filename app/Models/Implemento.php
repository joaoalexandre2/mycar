<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Implemento (baú, carroceria, guincho...) ligado a um caminhão da conta. */
class Implemento extends Model
{
    use PertenceAConta;

    protected $table = 'implementos';

    protected $fillable = ['veiculo_conta_id', 'nome', 'identificacao', 'ativo'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /** @return BelongsTo<VeiculoConta, $this> */
    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_conta_id');
    }
}
