<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pneu com identidade própria (número de fogo). O veículo e a posição são o vínculo atual;
 * o que aconteceu antes fica em PneuMovimentacao e as leituras de sulco em PneuMedicao.
 */
class Pneu extends Model
{
    use PertenceAConta;

    public const SITUACOES = ['estoque', 'em_uso', 'recapagem', 'sucateado'];

    /** Sulco mínimo legal no Brasil (Contran 559/2015): abaixo disso o pneu não pode rodar. */
    public const SULCO_CRITICO_MM = 1.6;

    /** Daqui para baixo vale começar a planejar a troca ou a recapagem. */
    public const SULCO_ATENCAO_MM = 3.0;

    protected $table = 'pneus';

    protected $fillable = [
        'veiculo_conta_id',
        'identificacao',
        'marca',
        'modelo',
        'medida',
        'dot',
        'data_aquisicao',
        'valor_aquisicao',
        'situacao',
        'posicao',
        'recapagens',
        'sulco_inicial_mm',
        'sulco_mm',
        'pressao_psi',
        'medido_em',
        'km_instalacao',
        'km_rodados',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'data_aquisicao' => 'date:Y-m-d',
            'valor_aquisicao' => 'decimal:2',
            'sulco_inicial_mm' => 'decimal:1',
            'sulco_mm' => 'decimal:1',
            'medido_em' => 'datetime',
        ];
    }

    /** ok | atencao | critico | sem_medicao; nulo para pneu que já saiu de circulação. */
    public function statusDoSulco(): ?string
    {
        if ($this->situacao === 'sucateado') {
            return null;
        }

        if ($this->sulco_mm === null) {
            return 'sem_medicao';
        }

        $sulco = (float) $this->sulco_mm;

        return match (true) {
            $sulco <= self::SULCO_CRITICO_MM => 'critico',
            $sulco <= self::SULCO_ATENCAO_MM => 'atencao',
            default => 'ok',
        };
    }

    /** @return BelongsTo<VeiculoConta, $this> */
    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_conta_id');
    }

    /** @return HasMany<PneuMovimentacao, $this> */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(PneuMovimentacao::class, 'pneu_id');
    }

    /** @return HasMany<PneuMedicao, $this> */
    public function medicoes(): HasMany
    {
        return $this->hasMany(PneuMedicao::class, 'pneu_id');
    }
}
