# Roadmap MyCar Frotas × código atual

Mapeamento por leitura de código (branch `feature/leitura-hodometro-ia`). Nada foi executado nem testado de ponta a ponta. Legenda: **Implementado** = existe no backend e tem rota; **Parcial** = existe com lacunas; **Não encontrado** = não há rastro no código.

## Fase 1 — Frota mista (prioridade máxima)

| Item | Situação | Evidência |
|---|---|---|
| Cadastro de carros, utilitários e caminhões | Parcial | `TipoVeiculo` com carro, moto e caminhão (`tipo_veiculo`, migration `2026_10_28_000000`). Utilitário não aparece como tipo. |
| Categorias e características específicas | Parcial | Grupos e modelos de grupo (`GrupoUsuario`, `ModeloGrupo`), centros de custo. Características por tipo não verifiquei. |
| Cadastro de motoristas | Implementado | `Motorista`, `MotoristaController`, `MotoristaCentroCustoTest` |
| Situação e disponibilidade | Implementado | `PainelFrotaController::disponibilidade` |
| Histórico de utilização | Implementado | `UsoVeiculo`, `UsoVeiculoEvento`, `GET /conta/usos` |
| Associação de caminhões e implementos | Não encontrado | Nenhuma ocorrência de "implemento" no código |

## Fase 2 — Operação e viagens

| Item | Situação | Evidência |
|---|---|---|
| Registro de viagens | Parcial | Não há entidade "viagem". O uso (`usos_veiculo`) faz o papel da viagem. |
| Origem e destino | Não encontrado | Não há campos de origem ou destino no uso |
| Motoristas responsáveis | Implementado | `usos_veiculo.motorista_id`, validação de CNH e impedimento |
| Saída e chegada | Implementado | `UsoVeiculoController::saida` e `::chegada` (com a correção de concorrência de hoje) |
| Quilometragem | Implementado | `km_saida`, `km_chegada`, `subirKm`, relatório de quilometragem |
| Fotos e checklists | Implementado | Fotos do hodômetro, `ChecklistUsoController`, `ChecklistModeloController`. Checklist sem foto de avaria. |
| Ocorrências | Implementado | `OcorrenciaController`, `OcorrenciaFotoController`, relatório de ocorrências |

## Fase 3 — Controle operacional

| Item | Situação | Evidência |
|---|---|---|
| Abastecimento | Implementado | `AbastecimentoController`, `AbastecimentoTest` |
| Consumo médio | Implementado | `CalculoConsumo`, relatório `relatorioConsumo` |
| Manutenção preventiva | Parcial | `EnviarAlertasManutencao` (e-mail), `ManutencaoEvolucaoTest`. Não confirmei o cálculo por quilometragem. |
| Controle de pneus | Parcial | Só aparece como categoria "Pneus e estepe" em manutenção. Não há controle próprio. |
| Alertas de vencimento | Implementado | `relatorioVencimentos`, `LembretesContaService`, `AlertasDataTest` |

## Fase 4 — Gestão financeira

| Item | Situação | Evidência |
|---|---|---|
| Custos por veículo | Implementado | `relatorioCustosVeiculo` |
| Custos por viagem | Não encontrado | Custos são agregados por veículo e motorista, não por uso |
| Despesas por categoria | Implementado | `relatorioDespesas`, `CategoriaDespesa` |
| Indicadores de consumo | Implementado | `relatorioConsumo` |
| Relatórios gerenciais | Implementado | `RelatoriosDaFrota` com 14 tipos de relatório |

## Lacunas para priorizar

1. **Associação de caminhões e implementos** (Fase 1, prioridade máxima): não existe.
2. **Origem e destino** no uso (Fase 2): não existe.
3. **Custo por viagem** (Fase 4): depende de origem e destino ou de ligar despesas ao uso.
4. **Controle de pneus** (Fase 3) e **utilitário** como tipo de veículo (Fase 1).
