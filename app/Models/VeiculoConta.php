<?php

namespace App\Models;

use App\Enums\TipoVeiculo;
use App\Models\Concerns\CalculaTributosVeiculo;
use App\Models\Concerns\PertenceAConta;
use App\Services\CatalogoPecas;
use App\Services\ImagensModelos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Veículo de uma conta (pessoa ou frota). Os carros dos clientes de uma
 * oficina continuam em Veiculo.
 */
class VeiculoConta extends Model
{
    use CalculaTributosVeiculo, PertenceAConta;

    protected $table = 'veiculos_conta';

    /** Quem não informa o tipo é carro (igual ao padrão do banco). */
    protected $attributes = [
        'tipo_veiculo' => 'carro',
    ];

    protected $fillable = [
        'apelido',
        'tipo_veiculo',
        'placa',
        'marca',
        'modelo',
        'ano',
        'ano_fabricacao',
        'uf',
        'revisao_prevista_em',
        'fipe_marca_id',
        'fipe_modelo_id',
        'fipe_ano',
        'fipe_valor',
        'fipe_consultado_em',
        'centro_custo_id',
    ];

    protected $casts = [
        'tipo_veiculo' => TipoVeiculo::class,
        'fipe_valor' => 'decimal:2',
        'fipe_consultado_em' => 'datetime',
        'revisao_prevista_em' => 'date:Y-m-d',
        'revisao_alertada_em' => 'date:Y-m-d',
        'possui_seguro' => 'boolean',
    ];

    /** Controle interno dos lembretes: não precisa ir para o frontend. */
    protected $hidden = [
        'ipva_alertado_ano',
        'licenciamento_alertado_ano',
        'revisao_alertada_em',
        // O QR é entregue só pelo POST /conta/veiculos/{id}/qr (gestor e administrador).
        'qr_token',
    ];

    protected $appends = [
        'ano_completo',
        'idade_anos',
        'possivel_isencao_ipva',
        'isento_ipva',
        'foto_capa_url',
        'foto_modelo',
        'ipva_estimado',
        'ipva_aliquota_media',
        'licenciamento_valor',
        'proximo_vencimento_ipva',
        'proximo_vencimento_licenciamento',
    ];

    protected static function booted(): void
    {
        // Removeu o veículo: os arquivos das fotos precisam sair do disco (o banco
        // apaga as linhas em cascata, mas sem acionar o model).
        static::deleting(function (VeiculoConta $veiculo) {
            $veiculo->fotos()->get()->each->delete();
        });

        // Mudou a data da revisão? O aviso antigo não vale para a nova data.
        static::saving(function (VeiculoConta $veiculo) {
            if ($veiculo->isDirty('revisao_prevista_em')) {
                $veiculo->revisao_alertada_em = null;
            }
        });
    }

    public function usos(): HasMany
    {
        return $this->hasMany(UsoVeiculo::class);
    }

    public function centroCusto(): BelongsTo
    {
        return $this->belongsTo(CentroCusto::class);
    }

    /**
     * Motorista atual do veículo (frota), escolhido na ficha.
     *
     * @return BelongsTo<Motorista, $this>
     */
    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class);
    }

    /** @return HasMany<VeiculoInventarioItem, $this> */
    public function inventario(): HasMany
    {
        return $this->hasMany(VeiculoInventarioItem::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'veiculo_conta_id');
    }

    /**
     * CRLV mais recente com data de vencimento. Quando existe, a data real
     * vale no lugar da estimativa de licenciamento pela placa.
     */
    public function crlvAtual(): ?Documento
    {
        return $this->documentos()
            ->where('tipo', 'crlv')
            ->whereNotNull('vencimento')
            ->orderByDesc('vencimento')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Documentos com vencimento que valem para avisos: de CRLV só o mais
     * recente (os anteriores são histórico).
     *
     * @return Collection<int, Documento>
     */
    public function documentosComVencimento()
    {
        $crlvId = $this->crlvAtual()?->id;

        return $this->documentos()
            ->whereNotNull('vencimento')
            ->get()
            ->filter(fn (Documento $d) => $d->tipo !== 'crlv' || $d->id === $crlvId)
            ->values();
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(FotoVeiculoConta::class, 'veiculo_conta_id');
    }

    /**
     * Link temporário (relativo) da miniatura da foto mais recente do álbum, para a capa
     * do cartão do veículo. Nulo quando o veículo ainda não tem foto.
     */
    public function getFotoCapaUrlAttribute(): ?string
    {
        return $this->fotos()->orderByDesc('capa')->orderByDesc('created_at')->orderByDesc('id')->first()?->urlAssinada('miniatura');
    }

    /**
     * Foto livre (Wikimedia) do MODELO deste veículo, usada na capa quando o dono
     * ainda não subiu uma foto. Traz autor e licença, que a tela mostra junto.
     * Nulo se o modelo não está no catálogo ou não tem foto.
     *
     * @return array<string, string|null>|null
     */
    public function getFotoModeloAttribute(): ?array
    {
        $modelo = app(CatalogoPecas::class)->modeloDoVeiculo($this->marca, $this->modelo);
        $imagem = $modelo ? app(ImagensModelos::class)->porNome($modelo['nome']) : null;

        if (!$imagem) {
            return null;
        }

        return [
            'modelo' => $modelo['nome'],
            'url' => '/api/imagens-modelos/' . $imagem['slug'],
            'autor' => $imagem['autor'] ?? null,
            'licenca' => $imagem['licenca'] ?? null,
            'licenca_url' => $imagem['licenca_url'] ?? null,
            'pagina' => $imagem['pagina'] ?? null,
            'fonte' => $imagem['fonte'] ?? 'Wikimedia Commons',
        ];
    }

    public function codigosPecas(): HasMany
    {
        return $this->hasMany(CodigoPeca::class, 'veiculo_conta_id');
    }

    public function servicos(): HasMany
    {
        return $this->hasMany(Servico::class, 'veiculo_conta_id');
    }

    /**
     * Quilometragem mais recente que sabemos: a maior entre os abastecimentos
     * e os serviços registrados. Null se nunca informaram o km.
     */
    public function kmAtual(): ?int
    {
        return $this->kmConhecida()['km'] ?? null;
    }

    /**
     * A km conhecida do veículo (a mesma de kmAtual(), que os avisos por km usam)
     * e de onde ela veio: o hodômetro do veículo (km_atual, que só os usos da
     * frota e a correção do gestor atualizam), o abastecimento ou o serviço de
     * maior km. É a única fonte de verdade para a tela mostrar "km atual": o
     * km_atual cru pode estar vazio enquanto abastecimentos e serviços já
     * registram km, e aí o cartão diria "informar" e o aviso "já passou".
     *
     * Abastecimentos e serviços vêm pelas relações, filtradas por PertenceAConta.
     *
     * @return array{km: int, origem: 'hodometro'|'abastecimento'|'servico', em: string|null}|null
     */
    public function kmConhecida(): ?array
    {
        $abastecimento = $this->abastecimentos()->where('km', '>', 0)
            ->orderByDesc('km')->orderByDesc('data')->first(['km', 'data']);
        $servico = $this->servicos()->where('km', '>', 0)
            ->orderByDesc('km')->orderByDesc('realizado_em')->first(['km', 'realizado_em']);

        $candidatos = [
            ['km' => (int) $this->km_atual, 'origem' => 'hodometro', 'em' => $this->km_atualizado_em],
            ['km' => (int) $abastecimento?->km, 'origem' => 'abastecimento', 'em' => $abastecimento?->data],
            ['km' => (int) $servico?->km, 'origem' => 'servico', 'em' => $servico?->realizado_em],
        ];

        // Empate: vale a ordem acima (o hodômetro primeiro).
        $maior = null;

        foreach ($candidatos as $candidato) {
            if ($candidato['km'] > 0 && ($maior === null || $candidato['km'] > $maior['km'])) {
                $maior = $candidato;
            }
        }

        if ($maior === null) {
            return null;
        }

        $maior['em'] = $maior['em'] ? Carbon::parse($maior['em'])->toDateString() : null;

        return $maior;
    }

    /** Serializa kmConhecida(); só vai na resposta quando o controller pede (append). */
    public function getKmConhecidaAttribute(): ?array
    {
        return $this->kmConhecida();
    }

    /**
     * Só o serviço mais recente de cada tipo vale para avisos.
     *
     * @return Collection<int, Servico>
     */
    public function servicosVigentes()
    {
        return $this->servicos()
            ->orderByDesc('realizado_em')
            ->orderByDesc('id')
            ->get()
            ->unique(fn (Servico $s) => $s->chave())
            ->values();
    }

    public function seguros(): HasMany
    {
        return $this->hasMany(Seguro::class, 'veiculo_conta_id');
    }

    public function abastecimentos(): HasMany
    {
        return $this->hasMany(Abastecimento::class, 'veiculo_conta_id');
    }
}
