#!/usr/bin/env bash
set -e

OC_URL="${OC_URL:-https://opencart-russia.ru/down.php?opencart3.0.5.1}"
TMP_DIR=".oc_tmp"

DB_HOST="${DB_HOST:-localhost}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_NAME="${DB_NAME:-opencart}"
DB_PREFIX="${DB_PREFIX:-oc_}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-admin}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@example.com}"
HTTP_SERVER="${HTTP_SERVER:-https://oxyo.ru}"

cmd_core() {
    mkdir -p "$TMP_DIR"
    curl -fL "$OC_URL" -o "$TMP_DIR/oc.zip"
    unzip -q "$TMP_DIR/oc.zip" -d "$TMP_DIR/extracted"
    SRC_DIR=$(find "$TMP_DIR/extracted" -maxdepth 2 -type d -name "upload*" | head -n 1)
    if [ -n "$SRC_DIR" ]; then
        cp -rn "$SRC_DIR"/. .
    else
        cp -rn "$TMP_DIR/extracted"/. .
    fi
    rm -rf "$TMP_DIR"
}

cmd_start() {
    cmd_core
    cp -n config-dist.php config.php
    cp -n admin/config-dist.php admin/config.php
    chmod 666 config.php admin/config.php
    echo "Ядро OpenCart 3.0.5.1 (rs.1) развернуто. Откройте сайт в браузере или выполните './deploy.sh install'."
}

cmd_install() {
    php install/cli_install.php install \
        --db_hostname "$DB_HOST" \
        --db_username "$DB_USER" \
        --db_password "$DB_PASS" \
        --db_database "$DB_NAME" \
        --db_driver mysqli \
        --db_prefix "$DB_PREFIX" \
        --username "$ADMIN_USER" \
        --password "$ADMIN_PASS" \
        --email "$ADMIN_EMAIL" \
        --http_server "$HTTP_SERVER"
    rm -rf install
}

cmd_clean() {
    rm -rf "$TMP_DIR" config.php admin/config.php
}

case "${1:-start}" in
    start)   cmd_start ;;
    core)    cmd_core ;;
    install) cmd_install ;;
    clean)   cmd_clean ;;
    *)       echo "Использование: $0 {start|core|install|clean}"; exit 1 ;;
esac
