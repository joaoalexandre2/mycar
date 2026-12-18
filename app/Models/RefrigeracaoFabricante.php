<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fabricante de equipamento de refrigeração, cadastrado pela própria conta. */
class RefrigeracaoFabricante extends Model
{
    use PertenceAConta;

    protected $table = 'refrigeracao_fabricantes';

    protected $fillable = ['nome'];

    /** @return HasMany<RefrigeracaoModelo, $this> */
    public function modelos(): HasMany
    {
        return $this->hasMany(RefrigeracaoModelo::class, 'fabricante_id');
    }
}
