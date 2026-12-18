# Manutenção preventiva da refrigeração — plano de implementação

> **For agentic workers:** execução nativa, nesta sessão, por pedido do usuário. Passos com `- [ ]`.

**Goal:** planos de preventiva por modelo, status por equipamento (em dia, vence em breve, vencida, sem base) e registro de execução que recalcula o próximo vencimento.

**Architecture:** status calculado na leitura, sem tabela de alertas. Um serviço puro calcula o vencimento; os controllers só carregam dados e chamam o serviço.

**Tech Stack:** Laravel 12, PHP 8.2, PHPUnit, MySQL em produção (SQLite nos testes).

**Spec:** `docs/superpowers/specs/2026-12-17-manutencao-preventiva-refrigeracao-design.md` e `docs/mycar-modulo-refrigeracao.md` (seção 7).

## Global Constraints

- Sem intervalo padrão: plano exige pelo menos um de `intervalo_dias` ou `intervalo_horas`.
- Isolamento por `conta_id` (trait `PertenceAConta`).
- Leitura para toda a frota; escrita só para administrador e gestor (`perfil:frota`, `papel:administrador,gestor`).
- Execuções e planos não são apagados.

## Review Focus

1. Horímetro nulo no equipamento e no plano só por data: não pode quebrar nem gerar "vencida" por horas.
2. Equipamento sem data de instalação nem aquisição e sem execução: status `sem_base`, não erro.
3. Vencimento que cai no próprio dia de hoje: conta como vencido (dias restantes = 0).
4. Execução com horímetro menor que o registrado: recusada.
5. Mesmo equipamento com o mesmo plano: uma única linha na lista de status.

---

### Task 1: Migrations e models

**Files:**
- Create: `database/migrations/2026_12_17_100000_create_refrigeracao_preventiva.php`
- Create: `app/Models/RefrigeracaoPlanoPreventivo.php`
- Create: `app/Models/RefrigeracaoExecucaoPreventiva.php`
- Modify: `app/Models/RefrigeracaoEquipamento.php` (fillable e cast de `horimetro_atualizado_em`)

**Interfaces:**
- Produces: `RefrigeracaoPlanoPreventivo` com `modelo()`, `$fillable = [nome, modelo_id, intervalo_dias, intervalo_horas, antecedencia_dias, antecedencia_horas, ativo]`. `RefrigeracaoExecucaoPreventiva` com `equipamento()`, `plano()`, `$fillable = [equipamento_id, plano_id, realizado_em, horimetro, oficina, custo, observacoes, user_id]`.

- [ ] **Step 1: Migration.** Cria `refrigeracao_planos_preventivos` (conta_id FK cascade, nome string 80, modelo_id FK nullable nullOnDelete, intervalo_dias unsignedInteger nullable, intervalo_horas unsignedInteger nullable, antecedencia_dias unsignedSmallInteger default 15, antecedencia_horas unsignedInteger default 100, ativo boolean default true, timestamps, unique(conta_id, nome)). Cria `refrigeracao_execucoes_preventivas` (conta_id FK cascade, equipamento_id FK restrictOnDelete, plano_id FK restrictOnDelete, realizado_em dateTime, horimetro unsignedInteger nullable, oficina string 120 nullable, custo decimal(12,2) nullable, observacoes text nullable, user_id FK users nullOnDelete, timestamps, index(equipamento_id, plano_id, realizado_em)). Em `refrigeracao_equipamentos` adiciona `horimetro_atualizado_em` dateTime nullable.
- [ ] **Step 2: Models** como na lista de Interfaces, com `PertenceAConta`.
- [ ] **Step 3: Rodar** `php vendor/bin/phpunit --filter RefrigeracaoTest` — esperado: PASS (10 testes).
- [ ] **Step 4: Commit** `git commit -m "Refrigeração: tabelas de preventiva"`.

### Task 2: Serviço de cálculo

**Files:**
- Create: `app/Services/Refrigeracao/CalculoPreventiva.php`
- Test: `tests/Unit/CalculoPreventivaTest.php`

**Interfaces:**
- Produces: `CalculoPreventiva::avaliar(RefrigeracaoPlanoPreventivo $plano, ?CarbonInterface $baseData, ?int $baseHoras, ?int $horimetroAtual, ?CarbonInterface $horimetroAtualizadoEm, CarbonInterface $hoje): array` com chaves `status` (`vencida|vence_em_breve|em_dia|sem_base`), `proximo_data` (`Y-m-d` ou null), `proximas_horas` (int ou null), `dias_restantes` (int ou null), `horas_restantes` (int ou null), `horimetro_desatualizado` (bool).

Regras (minha decisão, do desenho):
- Critério por data existe se `intervalo_dias` não é nulo e `baseData` não é nulo. Por horas, se `intervalo_horas` não é nulo e `baseHoras` não é nulo e `horimetroAtual` não é nulo.
- Sem nenhum critério aplicável → `sem_base`.
- `dias_restantes` = dias inteiros de `hoje` até `baseData + intervalo_dias`. Vencida se `<= 0`; vence em breve se `<= antecedencia_dias`.
- `horas_restantes` = `baseHoras + intervalo_horas - horimetroAtual`. Vencida se `<= 0`; em breve se `<= antecedencia_horas`.
- Status final = o pior dos critérios aplicáveis (vencida > vence_em_breve > em_dia).
- `horimetro_desatualizado` = plano tem `intervalo_horas` e (`horimetroAtualizadoEm` é nulo ou tem mais de 30 dias).

- [ ] **Step 1: Testes primeiro** (`CalculoPreventivaTest`, sem banco, `PHPUnit\Framework\TestCase`): data vence em 40 dias com antecedência 15 → `em_dia`; em 10 dias → `vence_em_breve`; hoje → `vencida`; horas restantes 50 com antecedência 100 → `vence_em_breve`; horas restantes 0 → `vencida`; primeiro limite: data ok e horas vencidas → `vencida`; sem base → `sem_base`; horímetro nulo com plano só de horas → `sem_base`; horímetro atualizado há 31 dias → `horimetro_desatualizado` true, há 29 → false.
- [ ] **Step 2: Rodar** `php vendor/bin/phpunit tests/Unit/CalculoPreventivaTest.php` — esperado: FAIL (classe não existe).
- [ ] **Step 3: Implementar** `CalculoPreventiva::avaliar` conforme as regras acima.
- [ ] **Step 4: Rodar** — esperado: PASS.
- [ ] **Step 5: Commit** `git commit -m "Refrigeração: cálculo de vencimento da preventiva"`.

### Task 3: Planos (CRUD)

**Files:**
- Create: `app/Http/Controllers/RefrigeracaoPlanoPreventivoController.php`
- Modify: `routes/api.php` (grupo `conta/refrigeracao`, dentro dos grupos existentes)
- Test: `tests/Feature/RefrigeracaoPlanoPreventivoTest.php`

**Interfaces:**
- Consumes: `RefrigeracaoPlanoPreventivo` (Task 1).
- Produces: `GET /api/conta/refrigeracao/planos` (lista), `POST /planos`, `PUT /planos/{id}`. Plano sem `intervalo_dias` e sem `intervalo_horas` → 422.

- [ ] **Step 1: Testes primeiro:** criar plano com 90 dias → 201; criar sem intervalos → 422; `modelo_id` de outra conta → 422; motorista → 403; atualizar `ativo` para false → 200.
- [ ] **Step 2: Rodar** — FAIL.
- [ ] **Step 3: Implementar** o controller e as rotas (leitura para `perfil:frota`, escrita em `papel:administrador,gestor`).
- [ ] **Step 4: Rodar** — PASS.
- [ ] **Step 5: Commit** `git commit -m "Refrigeração: cadastro de planos preventivos"`.

### Task 4: Status, execução e horímetro

**Files:**
- Create: `app/Http/Controllers/RefrigeracaoPreventivaController.php`
- Modify: `app/Http/Controllers/RefrigeracaoEquipamentoController.php` (grava `horimetro_atualizado_em` sempre que `horimetro` for gravado, em store, update e transferir)
- Modify: `routes/api.php`
- Test: `tests/Feature/RefrigeracaoPreventivaTest.php`

**Interfaces:**
- Consumes: `CalculoPreventiva::avaliar` (Task 2), planos (Task 3).
- Produces:
  - `GET /api/conta/refrigeracao/preventivas?situacao=vencida|vence_em_breve|em_dia|sem_base` — uma linha por (equipamento, plano aplicável); plano se aplica se `modelo_id` nulo ou igual ao modelo do equipamento; só planos ativos. Cada linha: `equipamento_id`, `identificacao`, `plano_id`, `plano`, `status`, `proximo_data`, `proximas_horas`, `dias_restantes`, `horas_restantes`, `horimetro_desatualizado`.
  - `POST /api/conta/refrigeracao/equipamentos/{id}/execucoes` com `plano_id` (obrigatório), `realizado_em` (data, padrão hoje), `horimetro` (opcional), `oficina`, `custo`, `observacoes`. Recusa plano que não se aplica ao equipamento (422) e horímetro menor que o do equipamento (422). Se `horimetro` vier, grava no equipamento e em `horimetro_atualizado_em`. Resposta 201 com a linha de status recalculada.

Base do cálculo por (equipamento, plano): última execução por `realizado_em` desc, `id` desc. `baseData` = `realizado_em` dela; se não há, `data_instalacao` ou `data_aquisicao`. `baseHoras` = `horimetro` dela (nulo se não há execução ou ela não tem horímetro). `hoje` = `now()`.

- [ ] **Step 1: Testes primeiro:** equipamento sem nenhuma base → `sem_base`; com `data_instalacao` há 100 dias e plano de 90 dias → `vencida`; registrar execução hoje → `em_dia`; execução com horímetro menor que o do equipamento → 422; plano de outro modelo não aparece; plano aplicado ao mesmo equipamento aparece uma vez; filtro `situacao=vencida` só devolve vencidas; motorista registra execução → 403; outra conta não vê a linha (`/preventivas` vazio).
- [ ] **Step 2: Rodar** — FAIL.
- [ ] **Step 3: Implementar** o controller de preventiva e o ajuste de `horimetro_atualizado_em`.
- [ ] **Step 4: Rodar** `php vendor/bin/phpunit --filter Refrigeracao` — PASS.
- [ ] **Step 5: Commit** `git commit -m "Refrigeração: status e registro de execução da preventiva"`.

### Task 5: Verificação

- [ ] **Step 1:** `php vendor/bin/phpunit --filter Refrigeracao` — PASS.
- [ ] **Step 2:** suíte completa com `APP_KEY` no ambiente do processo (sem gravar em arquivo): PASS (esperado 811 + os novos).
- [ ] **Step 3:** `vendor/bin/pint --test` — PASS.
- [ ] **Step 4:** `git push origin feature/refrigeracao` (atualiza o PR #132; sem merge).

---

## Self-review

- Cobertura: planos (Task 3), cálculo (Task 2), execução e status (Task 4), horímetro desatualizado (Task 2 e 4), isolamento e permissões (Tasks 3 e 4), sem duplicidade (Task 4). Não coberto de propósito: integração com OS, notificações, importação da planilha, bloqueio de reservas (fora do desenho).
- Tipos: nomes de `avaliar` e das chaves são os mesmos nas Tasks 2 e 4.
- Review Focus: cada item aparece em um teste (Tasks 2 e 4).
