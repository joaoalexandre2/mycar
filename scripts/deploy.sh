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
#
# Variável opcional: HEALTH_URL (padrão: $APP_URL/api/health).
# Variável opcional: BACKUPS_MANTER (quantos dumps guardar, padrão 10).
set -euo pipefail

cd "$(dirname "$0")/.."

set -a
. ./.env
set +a

DIR_BACKUP="storage/app/backups"
BACKUPS_MANTER="${BACKUPS_MANTER:-10}"
HEALTH_URL="${HEALTH_URL:-${APP_URL%/}/api/health}"
ANTERIOR="$(git rev-parse HEAD)"

if [ "${DB_CONNECTION:-}" != "mysql" ]; then
  echo "Deploy recusado: o backup automático só cobre MySQL (DB_CONNECTION=${DB_CONNECTION:-vazio})."
  exit 1
fi

# 1. Backup antes de qualquer mudança. Se falhar aqui, nada foi alterado no servidor.
mkdir -p "$DIR_BACKUP"
BACKUP="$DIR_BACKUP/pre-deploy-$(date +%Y%m%d-%H%M%S)-${ANTERIOR:0:7}.sql.gz"
echo "Gerando backup em $BACKUP"
# MYSQL_PWD em vez de -p na linha de comando: a senha não aparece na lista de processos.
MYSQL_PWD="$DB_PASSWORD" mysqldump --no-tablespaces -h "$DB_HOST" -u "$DB_USERNAME" "$DB_DATABASE" | gzip > "$BACKUP"
gzip -t "$BACKUP"
echo "Backup válido."

# Mantém só os backups mais recentes.
ls -1t "$DIR_BACKUP"/pre-deploy-*.sql.gz 2>/dev/null | tail -n +"$((BACKUPS_MANTER + 1))" | xargs -r rm --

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

echo "Deploy concluído em $(git rev-parse --short HEAD). Healthcheck OK."
