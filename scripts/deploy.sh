#!/usr/bin/env bash
# Atualiza a produção com backup prévio, healthcheck e rollback automático.
# Rode no servidor, na pasta do projeto:
#   bash scripts/deploy.sh
# O workflow .github/workflows/deploy.yml chama este script por SSH.
#
# Fluxo:
#   1. backup do banco (dump gzip validado) em storage/app/backups/
#   2. git pull + composer + migrate + caches
#   3. healthcheck em $APP_URL/api/health (com retentativas)
#   4. se qualquer passo ou o healthcheck falhar: volta o código para o commit anterior.
#      O banco NÃO é restaurado sozinho (isso apagaria o que foi gravado depois do backup).
#   5. deu certo: avisa o worker da fila para reiniciar com o código novo (queue:restart).
#
# Variável opcional: HEALTH_URL (padrão: $APP_URL/api/health).
# O backup (local e cópia externa) é feito por scripts/backup.sh; veja as variáveis lá.
set -euo pipefail

cd "$(dirname "$0")/.."

set -a
. ./.env
set +a

HEALTH_URL="${HEALTH_URL:-${APP_URL%/}/api/health}"
ANTERIOR="$(git rev-parse HEAD)"

# 1. Backup antes de qualquer mudança. Se falhar aqui, nada foi alterado no servidor.
#    Código 3 = backup local válido, só a cópia externa falhou: avisa e segue.
set +e
BACKUP="$(bash scripts/backup.sh pre-deploy)"
status_backup=$?
set -e
if [ "$status_backup" -eq 3 ]; then
  echo "AVISO: cópia externa do backup falhou. Seguindo com o backup local: $BACKUP"
elif [ "$status_backup" -ne 0 ] || [ -z "$BACKUP" ]; then
  echo "Deploy abortado: o backup falhou (código $status_backup). Nada foi alterado."
  exit 1
fi

reverter() {
  trap - ERR
  set +e
  echo "FALHA no deploy. Voltando o código para $(git rev-parse --short "$ANTERIOR")."
  git reset --hard "$ANTERIOR"
  composer install --no-dev --optimize-autoloader --no-interaction
  php artisan optimize:clear
  php artisan config:cache
  php artisan route:cache
  echo "Código revertido. O banco NÃO foi restaurado."
  echo "Se a migration alterou o schema, restaure à mão: $BACKUP"
  exit 1
}
trap reverter ERR

# 2. Atualização.
git pull --ff-only origin main
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache

# 3. Healthcheck com retentativas (a app pode levar alguns segundos para subir).
saudavel=0
for tentativa in 1 2 3 4 5 6; do
  if curl -fsS --max-time 5 "$HEALTH_URL" > /dev/null; then
    saudavel=1
    break
  fi
  echo "Healthcheck tentativa $tentativa falhou, aguardando..."
  sleep 5
done

if [ "$saudavel" -ne 1 ]; then
  echo "Healthcheck não respondeu em $HEALTH_URL"
  reverter
fi

# 4. O worker da fila guarda o código na memória: sem isto, e-mails e alertas da fila
#    rodariam com o código antigo até ele se reciclar (--max-time). Ele termina o job atual
#    e o supervisor sobe um novo. Só depois do healthcheck: se o deploy voltou, o código
#    antigo é o certo. Uma falha aqui não desfaz um deploy saudável.
if php artisan queue:restart; then
  echo "Worker da fila avisado para reiniciar com o código novo."
else
  echo "AVISO: não foi possível avisar o worker da fila; ele pega o código novo no próximo ciclo."
fi

echo "Deploy concluído em $(git rev-parse --short HEAD). Healthcheck OK."
