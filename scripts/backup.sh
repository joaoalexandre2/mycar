#!/usr/bin/env bash
# Backup do banco de produção, com cópia opcional para fora do servidor.
# Rode no servidor, na pasta do projeto:
#   bash scripts/backup.sh [rotulo]
#
#   rotulo: prefixo do arquivo (padrão "diario"; o deploy usa "pre-deploy").
#
# Saída padrão: só o caminho do dump (o deploy captura esse valor).
# Mensagens vão para a saída de erro.
#
# Códigos de saída:
#   0  backup local válido (e cópia externa feita, se configurada)
#   1  falha no backup local
#   3  backup local válido, mas a cópia externa falhou
#
# Variáveis no .env:
#   BACKUPS_MANTER       quantos dumps locais guardar por rótulo (padrão 10)
#   BACKUP_REMOTE        destino do rclone, ex.: mycar-cripto:  (vazio = só local)
#   BACKUP_REMOTE_DIAS   apaga do remoto dumps mais velhos que isso (padrão 30)
# As credenciais do remoto ficam no rclone.conf do servidor, nunca no repositório.
# Passo a passo: docs/operacao/backup-e-restauracao.md
set -euo pipefail

cd "$(dirname "$0")/.."

set -a
. ./.env
set +a

log() { echo "$*" >&2; }

ROTULO="${1:-diario}"
DIR_BACKUP="storage/app/backups"
BACKUPS_MANTER="${BACKUPS_MANTER:-10}"
BACKUP_REMOTE_DIAS="${BACKUP_REMOTE_DIAS:-30}"

if [ "${DB_CONNECTION:-}" != "mysql" ]; then
  log "Backup recusado: só cobre MySQL (DB_CONNECTION=${DB_CONNECTION:-vazio})."
  exit 1
fi

# 1. Dump local, validado.
mkdir -p "$DIR_BACKUP"
ARQUIVO="$DIR_BACKUP/$ROTULO-$(date +%Y%m%d-%H%M%S)-$(git rev-parse --short HEAD).sql.gz"
# O dump é gravado num temporário e só ganha o nome final depois de validado:
# uma falha nunca deixa arquivo parcial nem sobrescreve um backup bom.
TEMPORARIO="$ARQUIVO.parcial"
log "Gerando backup em $ARQUIVO"
# MYSQL_PWD em vez de -p na linha de comando: a senha não aparece na lista de processos.
if ! MYSQL_PWD="$DB_PASSWORD" mysqldump --no-tablespaces -h "$DB_HOST" -u "$DB_USERNAME" "$DB_DATABASE" | gzip > "$TEMPORARIO"; then
  rm -f "$TEMPORARIO"
  log "Falha no mysqldump."
  exit 1
fi
if ! gzip -t "$TEMPORARIO"; then
  rm -f "$TEMPORARIO"
  log "Dump inválido (gzip -t falhou)."
  exit 1
fi
mv -f "$TEMPORARIO" "$ARQUIVO"
log "Backup válido."

# Retenção local: mantém só os mais recentes deste rótulo.
ls -1t "$DIR_BACKUP/$ROTULO"-*.sql.gz 2>/dev/null | tail -n +"$((BACKUPS_MANTER + 1))" | xargs -r rm --

# O caminho sai antes da cópia externa: mesmo que ela falhe, quem chamou sabe onde está o dump.
echo "$ARQUIVO"

# 2. Cópia externa (opcional).
if [ -z "${BACKUP_REMOTE:-}" ]; then
  log "BACKUP_REMOTE não configurado: backup só local."
  exit 0
fi

NOME="$(basename "$ARQUIVO")"
log "Copiando para $BACKUP_REMOTE"
if ! rclone copy "$ARQUIVO" "$BACKUP_REMOTE"; then
  log "AVISO: falha na cópia externa. O backup local continua válido: $ARQUIVO"
  exit 3
fi
if ! rclone lsf "$BACKUP_REMOTE" --include "$NOME" | grep -qxF "$NOME"; then
  log "AVISO: $NOME não apareceu no remoto depois da cópia. O backup local continua válido."
  exit 3
fi
log "Cópia externa confirmada."

# Poda do remoto. Falhar aqui não invalida a cópia que acabou de ser feita.
if ! rclone delete "$BACKUP_REMOTE" --min-age "${BACKUP_REMOTE_DIAS}d" --include "*.sql.gz"; then
  log "AVISO: não consegui apagar os dumps antigos do remoto."
fi
