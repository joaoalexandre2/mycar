# Como contribuir (backend)

Este é o repositório da API do MyCar (Laravel). O frontend fica em `joaoalexandre2/mycar_frontend`, com o mesmo fluxo; os dois evoluem e sobem para produção de forma independente.

## Fluxo

1. Crie um branch a partir de `main`, com o prefixo do tipo de mudança:

   | Prefixo | Quando |
   | --- | --- |
   | `feature/` | funcionalidade nova |
   | `fix/` | correção de bug |
   | `hotfix/` | correção urgente em produção |
   | `refactor/` | mudança de estrutura sem mudar comportamento |
   | `test/` | só testes |
   | `docs/` | só documentação |
   | `ci/` | pipeline e automação |
   | `chore/` | dependências e manutenção |

   O nome depois do prefixo diz o assunto, em minúsculas e com hífens: `feature/reserva-recorrente`, `fix/fuso-na-agenda`.

2. Faça commits no padrão [Conventional Commits](https://www.conventionalcommits.org/pt-br/), em português: `tipo(escopo opcional): descrição no imperativo`.
   - Tipos: `feat`, `fix`, `refactor`, `test`, `docs`, `ci`, `chore`, `perf`.
   - Exemplos: `feat(frota): reserva recorrente semanal`, `fix: fuso da agenda em reservas antigas`, `chore(deps): laravel 12.x`.
   - Mudança que quebra quem consome a API: `feat!:` e um parágrafo `BREAKING CHANGE:` explicando o que muda.

3. Abra um pull request para `main`. `main` é protegido: só entra por PR, com o CI verde.

## Antes de abrir o PR

| O quê | Comando |
| --- | --- |
| Testes (SQLite) | `php artisan test` |
| Estilo | `vendor/bin/pint --test` (corrigir: `vendor/bin/pint`) |
| Análise estática | `vendor/bin/phpstan analyse --memory-limit=1G` |
| Contrato da API | `php artisan l5-swagger:generate` e commitar `storage/api-docs/api-docs.json` |

Testes em MySQL 8, como no job "Testes em MySQL" do CI (com Docker):

```bash
docker run -d --name mycar-testes -p 33061:3306 -e MYSQL_ROOT_PASSWORD=teste -e MYSQL_DATABASE=testing mysql:8
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=33061 DB_DATABASE=testing DB_USERNAME=root DB_PASSWORD=teste php artisan test
docker rm -f mycar-testes
```

Nunca rode `migrate:fresh` (nem `--env=testing`) contra o banco de desenvolvimento: sem `.env.testing`, ele apaga o banco local. Os testes usam o SQLite em memória definido no `phpunit.xml`.

## Regras que o CI confere

- **Isolamento entre clientes:** todo model cuja tabela tem `conta_id` ou `oficina_id` usa `PertenceAConta` ou `PertenceAOficina` (`TraitDeTenantTest`). Exceção só com motivo escrito no teste.
- **Contrato da API:** toda rota de `/api` está documentada em `app/OpenApi` (`CoberturaOpenApiTest`), e o `api-docs.json` commitado é o gerado.
- **Análise estática:** nenhum problema novo além de `phpstan-baseline.neon`. Ao corrigir um da baseline, regenere-a com `--generate-baseline`.
- **Dependências:** `composer audit` sem vulnerabilidade conhecida.

## Mudanças na API

O frontend é publicado separado do backend. Por isso:

1. Mudança só aditiva (campo ou rota nova) pode entrar a qualquer momento.
2. Para remover ou renomear um campo ou rota: marque `deprecated: true` no OpenAPI, publique o frontend sem o uso e só então remova no backend.
3. Versionar a API (`/api/v1`) fica para quando houver um consumidor que não seja publicado junto, como um app móvel ou uma integração.

## Versões

Versionamento semântico (`MAJOR.MINOR.PATCH`), com tag `vX.Y.Z` em `main` e uma entrada no `CHANGELOG.md`:

- `PATCH`: só `fix`.
- `MINOR`: algum `feat`, sem quebrar quem consome.
- `MAJOR`: algum `BREAKING CHANGE`.

## Deploy

O merge em `main` dispara o deploy depois que o CI passa (`.github/workflows/deploy.yml` → `scripts/deploy.sh`): backup do banco, atualização, healthcheck em `/api/health` e volta automática do código se algo falhar. Detalhes e restauração de backup: `docs/operacao/backup-e-restauracao.md`.
