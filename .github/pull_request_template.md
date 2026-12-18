## O que muda

<!-- Uma ou duas frases: o comportamento novo, não a lista de arquivos. -->

## Por quê

<!-- O problema ou o pedido que motivou a mudança. -->

## Como foi verificado

- [ ] `php artisan test`
- [ ] `vendor/bin/pint --test`
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G`
- [ ] Rota nova ou alterada documentada em `app/OpenApi` e `php artisan l5-swagger:generate` rodado
- [ ] Model novo com `conta_id`/`oficina_id` usa a trait de isolamento

## Impacto no frontend

<!-- Nenhum / campo novo / mudança que exige publicar o frontend antes (ver CONTRIBUTING.md, "Mudanças na API"). -->
