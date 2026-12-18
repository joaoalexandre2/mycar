# Manutenção preventiva da refrigeração — desenho

**Data:** 2026-12-17
**Branch:** feature/refrigeracao (Fase 2 do documento `docs/mycar-modulo-refrigeracao.md`)
**Status:** rascunho para revisão. Decisões marcadas como **minha decisão** foram tomadas sem perguntar; podem ser corrigidas.

## Intenção

Evitar que uma revisão de equipamento de refrigeração atrase sem ninguém perceber. O gestor precisa ver, sem preencher planilha, o que vence e o que já está vencido, por equipamento. O motorista precisa apenas conseguir informar o horímetro.

Hoje a frota não tem plano preventivo. A tabela `manutencoes` pertence ao lado da oficina e não tem vínculo com veículo da frota.

## Objetivos

- Planos de preventiva por modelo de equipamento ou genéricos, com intervalo em dias, em horas ou nos dois.
- Status de cada equipamento por plano: em dia, vence em breve, vencida, ou sem base para calcular.
- Registro de execução (data, horímetro, oficina, custo, observações), que recalcula o próximo vencimento.

## Não-objetivos (nesta fase)

- Integração com ordens de serviço. A frota ainda não tem OS própria; isso vem depois.
- Envio de e-mail ou notificação. O status fica disponível no painel e na API.
- Importação da planilha de manutenção.
- Bloqueio de reservas de equipamento em manutenção.
- Telemetria automática de horímetro.
- Telas no frontend (outro repositório).

## Antimetas

- Não assumir intervalo universal. Nenhum plano nasce com intervalo padrão; quem cadastra define. (Veja a seção 7 do documento de especificação.)
- Não gerar alertas gravados. O status é calculado na leitura, assim não há alertas duplicados nem agendamentos para limpar.

## Restrições

- O horímetro é registrado por pessoas, e a planilha de referência tem lacunas (`SD`). O sistema precisa lidar com isso e não pode inventar horas.
- Cada equipamento tem o próprio histórico. O vencimento é por equipamento e plano, não por veículo.
- Isolamento por `conta_id`, como no resto do módulo.

## Abordagens consideradas

| Abordagem | Como funciona | Por que não / por que sim |
|---|---|---|
| **A. Status calculado na leitura** (escolhida) | Sem tabela de alertas. O vencimento sai da última execução e do plano, sempre que alguém consulta. | Sem duplicidade, sem job de agendamento e sem estado para manter. Custo: a consulta faz algumas contas a mais, o que é irrelevante para a escala da frota. |
| B. Tabela de agendamentos gerada por job | Um job cria registros de "próxima revisão" e alertas. | Mais peças para manter, e o risco de duplicar alerta é exatamente o que o documento pede para evitar. |
| C. Reaproveitar a tabela `manutencoes` da oficina | Usar a tabela existente e acrescentar vínculo com equipamento. | Mistura o lado da oficina com o da frota e contraria a separação que já existe no código. |

## Desenho

### Planos

Tabela `refrigeracao_planos_preventivos`:
- `conta_id`, `nome`, `modelo_id` (nulo = vale para todos os modelos), `intervalo_dias` (nulo), `intervalo_horas` (nulo), `antecedencia_dias` (padrão 15), `antecedencia_horas` (padrão 100), `ativo`.
- Regra: pelo menos um dos dois intervalos deve ser preenchido.

### Execuções

Tabela `refrigeracao_execucoes_preventivas`:
- `conta_id`, `equipamento_id`, `plano_id`, `realizado_em`, `horimetro` (nulo), `oficina`, `custo` (nulo), `observacoes`, `user_id`.
- Execuções não são apagadas. Corrigir uma execução é um novo registro com a correção, como no histórico de transferências.

### Cálculo do vencimento (minha decisão)

Para cada equipamento que se aplica a um plano:

1. **Base de data:** data da última execução do plano para o equipamento; se não houver, a `data_instalacao` ou, na falta dela, a `data_aquisicao`. Se nenhuma existir, a data de vencimento fica "sem base".
2. **Base de horas:** horímetro da última execução do plano; se não houver execução com horímetro, fica "sem base" para o critério de horas (o critério por data continua valendo).
3. **Próximo vencimento:** o primeiro que for atingido entre `base_data + intervalo_dias` e `base_horas + intervalo_horas`.
4. **Status:**
   - *vencida*: a data passou ou o horímetro atual alcançou o limite de horas.
   - *vence em breve*: faltam menos de `antecedencia_dias` dias ou menos de `antecedencia_horas` horas.
   - *em dia*: caso contrário.
   - *sem base*: nenhum dos critérios pode ser calculado.

O horímetro atual é o do próprio equipamento, o mesmo que a tela de equipamento mostra.

### Horímetro desatualizado (minha decisão)

Quando `horimetro` é gravado, `horimetro_atualizado_em` também é gravado. Um equipamento cujo horímetro não foi atualizado há mais de 30 dias recebe o sinal "horímetro desatualizado". O sinal não muda o status do plano, mas aparece junto dele, porque um vencimento por horas calculado sobre um horímetro antigo pode estar errado.

Isso responde ao risco da planilha: as horas podem estar atrasadas, e o gestor precisa saber disso.

### Permissões

- Leitura (status, planos, histórico de execuções): toda a frota.
- Cadastrar plano e registrar execução: administrador e gestor, como o restante do módulo. (Minha decisão: o motorista ainda não registra manutenção.)

### API (minha decisão)

- `GET /api/conta/refrigeracao/planos` e `POST`, `PUT /planos/{id}`.
- `GET /api/conta/refrigeracao/preventivas`: lista de status por equipamento e plano, com filtro por situação (`vencida`, `vence_em_breve`, `em_dia`, `sem_base`).
- `POST /api/conta/refrigeracao/equipamentos/{id}/execucoes`: registra execução de um plano para o equipamento.

## Testes previstos

- Cálculo por data, por horas e pelo primeiro limite atingido.
- Equipamento sem nenhuma base (sem instalação, sem horímetro) aparece como "sem base".
- Horímetro desatualizado aparece depois de 30 dias, e não antes.
- Execução recalcula o próximo vencimento; execução com horímetro menor que o registrado é recusada.
- Plano sem nenhum intervalo é recusado.
- Motorista não cadastra plano nem registra execução.
- Outra conta não vê planos nem execuções.
- Um equipamento com o mesmo plano aparece uma única vez na lista (sem duplicidade).

## O que fica para depois

- Integração com ordens de serviço quando a frota tiver OS própria.
- Notificações por e-mail, WhatsApp ou push.
- Importação da planilha de manutenção.
- Bloqueio de reservas.
- Relatórios em PDF e Excel.
