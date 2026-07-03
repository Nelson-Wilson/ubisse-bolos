#!/bin/bash
# ============================================================
# Ubisse Bolos — Backup automático (banco de dados + uploads)
# Uso manual:    ./scripts/backup.sh
# Uso via cron:  0 3 * * * /caminho/para/ubisse-bolos/scripts/backup.sh >> /var/log/ubisse-backup.log 2>&1
# ============================================================
set -euo pipefail

# --- Configuração (ajuste conforme o ambiente) ---
DB_NAME="${DB_NAME:-ubisse_bolos}"
DB_USER="${DB_USER:-ubisse_user}"
DB_PASS="${DB_PASS:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$APP_DIR/storage/backups}"
RETENCAO_DIAS="${RETENCAO_DIAS:-14}"
DATA="$(date +%Y%m%d_%H%M%S)"

mkdir -p "$BACKUP_DIR"

echo "[$(date)] Iniciando backup..."

# 1. Backup do banco de dados (estrutura + dados)
DUMP_FILE="$BACKUP_DIR/db_${DB_NAME}_${DATA}.sql.gz"
if [ -n "$DB_PASS" ]; then
    mysqldump --single-transaction --quick --routines --triggers \
        -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" | gzip > "$DUMP_FILE"
else
    mysqldump --single-transaction --quick --routines --triggers \
        -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" | gzip > "$DUMP_FILE"
fi
echo "[$(date)] Banco de dados salvo em: $DUMP_FILE"

# 2. Backup dos uploads (imagens de produtos, comprovativos, avatares)
UPLOADS_FILE="$BACKUP_DIR/uploads_${DATA}.tar.gz"
tar -czf "$UPLOADS_FILE" -C "$APP_DIR/public" uploads 2>/dev/null || echo "[$(date)] Aviso: pasta uploads vazia ou inexistente."
echo "[$(date)] Uploads salvos em: $UPLOADS_FILE"

# 3. Backup das configurações (.env, config.php) — sem credenciais sensíveis expostas em texto claro fora do servidor
CONFIG_FILE="$BACKUP_DIR/config_${DATA}.tar.gz"
tar -czf "$CONFIG_FILE" -C "$APP_DIR" config 2>/dev/null || true

# 4. Limpeza de backups antigos (retenção configurável, padrão 14 dias)
find "$BACKUP_DIR" -type f -mtime "+${RETENCAO_DIAS}" -name "*.gz" -delete
echo "[$(date)] Backups com mais de ${RETENCAO_DIAS} dias removidos."

# 5. (Opcional) Enviar para armazenamento externo — descomente e configure conforme o provedor
# aws s3 cp "$DUMP_FILE" s3://seu-bucket/ubisse-bolos/backups/
# rclone copy "$DUMP_FILE" remoto:ubisse-bolos-backups/

echo "[$(date)] Backup concluído com sucesso."
