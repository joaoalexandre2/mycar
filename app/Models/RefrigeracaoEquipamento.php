<?php

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Máquina de refrigeração. Tem identidade própria: o veículo é só o vínculo atual,
 * e o histórico de vínculos fica em RefrigeracaoTransferencia.
 */
class RefrigeracaoEquipamento extends Model
{
    use PertenceAConta;

    public const SITUACOES = ['disponivel', 'em_operacao', 'em_manutencao', 'indisponivel', 'em_estoque', 'desativado'];

    public const SITUACAO_DESATIVADO = 'desativado';

    protected $table = 'refrigeracao_equipamentos';

    protected $fillable = [
        'modelo_id',
        'veiculo_conta_id',
        'identificacao',
        'motorista',
        'numero_serie',
        'ano_fabricacao',
        'data_aquisicao',
        'data_instalacao',
        'fornecedor',
        'garantia_ate',
        'situacao',
        'horimetro',
        'horimetro_atualizado_em',
        'refrigerante',
        'capacidade_btu',
        'tensao_v',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'data_aquisicao' => 'date:Y-m-d',
            'data_instalacao' => 'date:Y-m-d',
            'garantia_ate' => 'date:Y-m-d',
            'horimetro_atualizado_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<RefrigeracaoModelo, $this> */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(RefrigeracaoModelo::class, 'modelo_id');
    }

    /** @return BelongsTo<VeiculoConta, $this> */
    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(VeiculoConta::class, 'veiculo_conta_id');
    }

    /** @return HasMany<RefrigeracaoCorretiva, $this> */
    public function corretivas(): HasMany
    {
        return $this->hasMany(RefrigeracaoCorretiva::class, 'equipamento_id');
    }

    /** @return HasMany<RefrigeracaoEstoqueItem, $this> */
    public function estoque(): HasMany
    {
        return $this->hasMany(RefrigeracaoEstoqueItem::class, 'equipamento_id');
    }

    /** @return HasMany<RefrigeracaoExecucaoPreventiva, $this> */
    public function execucoes(): HasMany
    {
        return $this->hasMany(RefrigeracaoExecucaoPreventiva::class, 'equipamento_id');
    }

    /** @return HasMany<RefrigeracaoTransferencia, $this> */
    public function transferencias(): HasMany
    {
        return $this->hasMany(RefrigeracaoTransferencia::class, 'equipamento_id');
    }
}
