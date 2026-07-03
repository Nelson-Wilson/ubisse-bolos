#!/bin/bash
# ============================================================
# Ubisse Bolos — Recuperação de Desastre (restore)
# Uso: ./scripts/restore.sh /caminho/para/db_ubisse_bolos_20260101_030000.sql.gz
# ============================================================
set -euo pipefail

if [ "$#" -lt 1 ]; then
    echo "Uso: $0 <arquivo_backup.sql.gz> [uploads_backup.tar.gz]"
    exit 1
fi

DB_NAME="${DB_NAME:-ubisse_bolos}"
DB_USER="${DB_USER:-ubisse_user}"
DB_PASS="${DB_PASS:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DUMP_FILE="$1"
UPLOADS_FILE="${2:-}"

echo "ATENÇÃO: este processo irá SUBSTITUIR todos os dados atuais do banco '$DB_NAME'."
read -p "Confirma a restauração? (digite SIM para continuar): " CONFIRMA
if [ "$CONFIRMA" != "SIM" ]; then
    echo "Operação cancelada."
    exit 0
fi

echo "[$(date)] Restaurando banco de dados a partir de $DUMP_FILE..."
if [ -n "$DB_PASS" ]; then
    gunzip -c "$DUMP_FILE" | mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME"
else
    gunzip -c "$DUMP_FILE" | mysql -h "$DB_HOST" -u "$DB_USER" "$DB_NAME"
fi
echo "[$(date)] Banco de dados restaurado com sucesso."

if [ -n "$UPLOADS_FILE" ]; then
    echo "[$(date)] Restaurando uploads a partir de $UPLOADS_FILE..."
    tar -xzf "$UPLOADS_FILE" -C "$APP_DIR/public"
    echo "[$(date)] Uploads restaurados com sucesso."
fi

echo "[$(date)] Recuperação concluída. Verifique a aplicação antes de liberar o acesso aos usuários."
