<?php

namespace App\Enums;

/**
 * Tipo do veículo cadastrado. Define em qual tabela da FIPE ele é consultado e
 * o que o app calcula: as estimativas de IPVA e licenciamento, o seguro de
 * referência e as fichas técnicas do catálogo são só de carros.
 *
 * Utilitário é o furgão ou a van leve (Fiorino, Kangoo, Master, Sprinter...): a FIPE o lista
 * na tabela de carros e o IPVA usa a alíquota de automóvel. Como moto e caminhão, não recebe
 * isenção por idade, taxa de licenciamento, seguro de referência nem ficha técnica.
 */
enum TipoVeiculo: string
{
    case Carro = 'carro';
    case Moto = 'moto';
    case Caminhao = 'caminhao';
    case Utilitario = 'utilitario';

    /** Nome do tipo na API da FIPE (FipeService::TIPOS). */
    public function fipe(): string
    {
        return match ($this) {
            self::Carro => 'carros',
            self::Moto => 'motos',
            self::Caminhao => 'caminhoes',
            self::Utilitario => 'carros',
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Carro => 'Carro',
            self::Moto => 'Moto',
            self::Caminhao => 'Caminhão',
            self::Utilitario => 'Utilitário',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $tipo) => $tipo->value, self::cases());
    }
}
