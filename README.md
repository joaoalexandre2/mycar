# MyCar API

API REST em Laravel 12 para gestão de veículos. Um único backend atende quatro perfis de conta, cada um com seus dados e telas: **frota**, **oficina**, **pessoa** e **estética automotiva**. O perfil principal é o **MyCar Frota**.

O frontend em React fica em [joaoalexandre2/mycar_frontend](https://github.com/joaoalexandre2/mycar_frontend).

## Demonstração

Um passeio pela área de frota: início, veículos, agenda, motoristas, painel, ocorrências e relatórios.

![Demonstração da área de frota do MyCar](docs/demo-frota.gif)

A gravação foi feita com o sistema rodando localmente, com uma empresa fictícia ("Transportes Exemplo") criada só para isso. Nomes, placas e números de CNH são inventados.

## Problema e público-alvo

Acompanhar veículos exige registrar muita informação: quem usou, quando, com quantos quilômetros, quanto custou, o que venceu e o que precisa de manutenção. O MyCar centraliza esse registro para quatro públicos:

| Perfil | Para quem | O que controla |
|---|---|---|
| `frota` | Empresas com veículos | Uso, motoristas, centros de custo, ocorrências, despesas e relatórios |
| `oficina` | Oficinas mecânicas | Clientes, veículos, ordens de serviço e manutenções |
| `pessoa` | Donos de carro | Valor, IPVA, licenciamento, seguro, abastecimento, documentos e fotos |
| `estetica` | Estéticas automotivas | Pátio em etapas, serviços e pacotes, histórico por placa e financeiro |

Uma mesma conta pode ter mais de um MyCar, por exemplo oficina e frota. O MyCar principal fica nas colunas do usuário; os extras ficam na tabela `acessos`.

## Status das funcionalidades

- **Pronto:** está na branch `main` e coberto por testes.
- **Em desenvolvimento:** está em uma branch de trabalho, ainda não publicada na `main`.
- **Parcial ou planejado:** existe só em parte, ou ainda não existe no código.

### Frota (`frota`)

| Funcionalidade | Status |
|---|---|
| Cadastro de motoristas, com CNH, validade, centro de custo padrão e convite para acesso | Pronto |
| Centros de custo, com histórico de trocas e motivo obrigatório | Pronto |
| Uso do veículo (saída e chegada), com km, fotos do hodômetro e checklists | Pronto |
| Leitura do km na foto do hodômetro | Pronto |
| Pessoas e grupos, com papéis de administrador, gestor e motorista | Pronto |
| Importação de viagens em CSV, conferida antes de gravar | Pronto |
| Ocorrências, multas, despesas e relatórios (consumo, custos, vencimentos e outros) | Pronto |
| Trilha de mudanças, com quem fez a alteração e o motivo | Pronto |
| Origem e destino no uso | Em desenvolvimento |
| Associação de caminhões e implementos | Em desenvolvimento |
| Custo por viagem | Em desenvolvimento |
| Controle próprio de pneus (hoje existe só como categoria de manutenção) | Parcial |
| Utilitário como tipo de veículo | Planejado |

### Oficina, pessoa e estética

| Perfil | Funcionalidades | Status |
|---|---|---|
| Oficina | Clientes, veículos, ordens de serviço, manutenções e peças | Pronto |
| Pessoa | Valor, IPVA, licenciamento, seguro, abastecimento, documentos, fotos e alertas por e-mail | Pronto |
| Estética | Pátio em etapas, serviços e pacotes, histórico por placa e financeiro | Pronto |

## Arquitetura

- **Laravel 12** com API REST em `routes/api.php`.
- **Controllers** finos por recurso, em `app/Http/Controllers`. Regras de cálculo e importação ficam em `app/Services`.
- **Middlewares de acesso** por perfil, papel, permissão e menu (ver [Controle de acesso](#controle-de-acesso)).
- **Models** com as traits `PertenceAOficina` e `PertenceAConta`, que isolam os dados de cada conta.
- **Comandos agendados** para alertas e resumos por e-mail, em `app/Console/Commands`.
- **Documentação OpenAPI** gerada com `l5-swagger`, disponível em `/api/docs`.

```mermaid
flowchart LR
    F[Frontend React] -- "HTTP, cookie de sessão" --> A[API Laravel]
    A --> D[(SQLite em desenvolvimento)]
    A --> M[E-mail]
```

## Tecnologias

- PHP 8.2+, Laravel 12
- SQLite (padrão em desenvolvimento; configurável por `DB_CONNECTION`)
- PHPUnit (testes de feature), Laravel Pint (estilo)
- Swagger/OpenAPI (`darkaonline/l5-swagger`)
- GitHub Actions: CI com Pint e testes; deploy em produção após o CI passar na `main`

## Autenticação

O login usa um token de sessão por aparelho:

1. `POST /api/login` com `email` e `password`.
2. A resposta traz os dados públicos do usuário no corpo e o **token no cookie `HttpOnly` `mycar_sessao`**. O token não aparece no corpo, para proteger contra acesso por JavaScript.
3. Nas requisições seguintes, o navegador envia o cookie. Clientes que não são navegador podem enviar o mesmo token no cabeçalho `Authorization: Bearer <token>`.
4. `POST /api/logout` encerra só a sessão deste aparelho. As outras continuam abertas.

Outras regras:
- O cadastro (`POST /api/register`) envia um e-mail de confirmação. O login só funciona depois de confirmar.
- Limites de tentativas: login 10 por minuto; cadastro e recuperação de senha 5 por minuto.
- Login social (Google e Facebook) existe nas rotas `/api/auth/social/...`.

## Controle de acesso

- **Perfil:** o middleware `perfil:...` responde `403` quando a rota não é do perfil da conta.
- **Papel (frota):** `papel:administrador,gestor` restringe ações como cadastro de motoristas e centros de custo.
- **Permissão (frota):** `permissao:...` libera blocos específicos para grupos de usuários (por exemplo `motoristas`, `centros_custo`, `usos_importar` e `usos_corrigir`).
- **Menu:** `menu:...` exige que o menu esteja liberado para o grupo do usuário.
- **Operador do sistema:** as rotas `/api/admin/...` exigem `auth.token` e `super.admin`.

## Regras de negócio (exemplos verificados no código)

- **Isolamento:** os dados de oficina ficam ligados a `oficina_id`; os de pessoa e frota, a `conta_id`. Sem a conta ou a oficina atual, nada é retornado.
- **Motorista:** o uso valida CNH e impedimento do motorista.
- **Centro de custo:** cada uso sai em um centro; trocar de centro exige motivo.
- **Trilha de mudanças:** correções e acessos ficam registrados com quem fez e o motivo.
- **Importação de viagens:** o CSV é conferido e só é gravado se passar na validação.

## Integração com o frontend

- O frontend envia as requisições com credenciais (`withCredentials`), para que o navegador mande o cookie de sessão.
- Ao abrir, o frontend consulta `GET /api/me`, que devolve o perfil e as permissões da conta. A partir daí, as telas e os menus são montados.
- Requisições que alteram dados precisam de CORS liberado para a origem do frontend (ver `.env.example`).

## Banco de dados

- **Padrão de desenvolvimento:** SQLite, em `database/database.sqlite`.
- **Migrations:** em `database/migrations`, incluindo as da frota.
- Os dados de cada perfil são separados por `conta_id` ou `oficina_id`, como descrito em [Regras de negócio](#regras-de-negócio-exemplos-verificados-no-código).

> ⚠️ `php artisan migrate:fresh` apaga o banco. Não use em um banco com dados reais.

## Endpoints

A lista completa, com parâmetros e respostas, está no Swagger em `/api/docs`.

| Grupo | Prefixo | Perfil |
|---|---|---|
| Autenticação e cadastro | `/api/login`, `/api/logout`, `/api/register`, `/api/me` | todos |
| Vários MyCar por e-mail | `/api/meus-mycars` | todos |
| Oficina | `/api/clientes`, `/api/veiculos`, `/api/ordens-servico`, `/api/manutencoes`, `/api/oficina` | `oficina` |
| Conta (veículos, despesas, documentos, fotos, abastecimento, seguros) | `/api/conta/...` | `pessoa`, `frota` |
| Frota (usos, motoristas, centros de custo, pessoas, grupos) | `/api/conta/usos`, `/api/conta/motoristas`, `/api/conta/centros-custo`, `/api/conta/pessoas`, `/api/conta/grupos-usuarios` | `frota` |
| Estética | `/api/estetica/...` | `estetica` |
| FIPE | `/api/fipe/...` | todos |
| Operador do sistema | `/api/admin/...` | operador |

### Exemplos

Login e chamada autenticada com `curl`, guardando o cookie em um arquivo:

```bash
# 1. Entrar (o token vai para o arquivo de cookies)
curl -c cookies.txt -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email": "voce@exemplo.com", "password": "sua-senha"}'

# 2. Consultar a conta logada, usando o cookie
curl -b cookies.txt http://localhost:8000/api/me -H "Accept: application/json"
```

Cliente que não usa cookie, enviando o token diretamente:

```bash
curl http://localhost:8000/api/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

Cadastro de uma conta do perfil frota:

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"perfil": "frota", "name": "Maria", "email": "maria@exemplo.com", "password": "senha-forte-123", "password_confirmation": "senha-forte-123", "nome_frota": "Transportes Exemplo"}'
```

## Instalação

Pré-requisitos: PHP 8.2+, Composer e Node.js.

```bash
git clone https://github.com/joaoalexandre2/mycar.git
cd mycar
composer setup
```

`composer setup` instala as dependências, cria o `.env`, gera a chave, roda as migrations e faz o build dos assets.

<details>
<summary>Instalação passo a passo</summary>

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
```

</details>

## Variáveis de ambiente

As principais estão em `.env.example`.

| Variável | Para que serve |
|---|---|
| `APP_URL` | Endereço público da API |
| `FRONTEND_URL` | Endereço do frontend, usado nos links de e-mail |
| `DB_CONNECTION` | Banco de dados (padrão em desenvolvimento: `sqlite`) |
| `MAIL_MAILER` | Envio de e-mails (confirmação de cadastro, lembretes e resumos) |

## Execução local

```bash
php artisan serve
```

A API fica em `http://localhost:8000/api`. Para subir servidor, fila, logs e Vite juntos:

```bash
composer dev
```

## Testes

```bash
composer test
```

A suíte tem 893 testes de feature, que rodam contra um banco de testes e cobrem os quatro perfis, o isolamento entre contas e as permissões da frota. O CI também roda o Pint:

```bash
vendor/bin/pint --test
```

Resultado da última execução local: 893 testes aprovados (5670 asserções) e Pint sem erros.

## Problemas técnicos conhecidos

- **Comentário desatualizado:** o docblock de `RegisterController::store` fala em "três perfis", mas o código aceita quatro (`oficina`, `pessoa`, `frota` e `estetica`).
- **Banco de desenvolvimento:** o padrão é SQLite. Em produção, a configuração deve ser revisada por quem faz o deploy.

## Telas

Prints da mesma empresa fictícia da demonstração, com dados de exemplo.

| Painel da frota | Agenda de veículos |
|---|---|
| ![Painel da frota, com alertas e uso de cada veículo](docs/screenshots/painel.png) | ![Agenda com usos concluídos, em andamento e agendados](docs/screenshots/agenda.png) |
| **Ocorrências** | **Relatórios** |
| ![Ocorrências registradas, com tipo, status e prejuízo estimado](docs/screenshots/ocorrencias.png) | ![Relatório de utilização dos veículos](docs/screenshots/relatorios.png) |
| **Veículos da frota** | **Motoristas e centros de custo** |
| ![Veículos da frota](docs/screenshots/veiculos.png) | ![Motoristas, com alerta de CNH perto de vencer](docs/screenshots/motoristas.png) |
| **Início (frota)** | **Login** |
| ![Início da frota, com consumo médio e gastos do mês](docs/screenshots/inicio.png) | ![Login](docs/screenshots/login.png) |

---

Feito por [João Alexandre](https://github.com/joaoalexandre2).
