<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uma leitura de sulco e/ou pressão. A última leitura também fica no próprio pneu. */
class PneuMedicao extends Model
{
    use PertenceAConta;

    protected $table = 'pneu_medicoes';

    protected $fillable = [
        'pneu_id',
        'sulco_mm',
        'pressao_psi',
        'km_veiculo',
        'user_id',
        'medido_em',
    ];

    protected function casts(): array
    {
        return [
            'sulco_mm' => 'decimal:1',
            'medido_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pneu, $this> */
    public function pneu(): BelongsTo
    {
        return $this->belongsTo(Pneu::class, 'pneu_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
