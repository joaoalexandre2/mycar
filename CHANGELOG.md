# Changelog

Mudanças relevantes da API do MyCar. Formato inspirado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/); versões no padrão semântico (ver `CONTRIBUTING.md`).

## [Não lançado]

### Adicionado
- Deploy com backup do banco antes, healthcheck em `/api/health` e volta automática do código se algo falhar.
- Cópia do backup para fora do servidor (rclone), com teste de restauração documentado.
- Rastreio de erros com Sentry, sem dados pessoais nem corpo de requisição.
- Alerta de fila parada (`fila:verificar`).
- Cabeçalho `X-Request-Id` em toda resposta e no contexto dos logs; login aceito e recusado registrados no log.
- Documentação OpenAPI de todas as rotas, conferida no CI.

### Testes e CI
- Suíte também em MySQL 8.
- Teste de concorrência nas reservas.
- Teste que exige a trait de isolamento em todo model com `conta_id` ou `oficina_id`.
- Análise estática com Larastan.
