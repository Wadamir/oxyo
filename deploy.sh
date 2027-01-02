#!/usr/bin/env bash
set -e

if [ -z "${PHP_BIN:-}" ]; then
	if [ -x /usr/local/bin/php8.3 ]; then
		PHP_BIN=/usr/local/bin/php8.3
	elif [ -x /usr/local/bin/php8.2 ]; then
		PHP_BIN=/usr/local/bin/php8.2
	elif command -v php8.3 >/dev/null 2>&1; then
		PHP_BIN="$(command -v php8.3)"
	elif command -v php83 >/dev/null 2>&1; then
		PHP_BIN="$(command -v php83)"
	else
		PHP_BIN="$(command -v php)"
	fi
fi

# Load local environment values before setting defaults.
if [ -f .env ]; then
	set -a
	source .env
	set +a
fi

OC_URL="${OC_URL:-https://opencart-russia.ru/down.php?opencart3.0.5.1}"
OC_VERSION="${OC_VERSION:-}"
TMP_DIR=".oc_tmp"

DB_HOST="${DB_HOST:-localhost}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_NAME="${DB_NAME:-opencart}"
DB_PREFIX="${DB_PREFIX:-oc_}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-admin}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@example.com}"
HTTP_SERVER="${HTTP_SERVER:-https://example.com}"
AUTO_INSTALL="${AUTO_INSTALL:-1}"
DEMO_STORE="${DEMO_STORE:-1}"

# OpenCart CLI installation expects an HTTP_SERVER URL with a trailing slash.
[[ "$HTTP_SERVER" != */ ]] && HTTP_SERVER="${HTTP_SERVER}/"

require_php() {
	PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;' 2>/dev/null || true)"
	PHP_MAJOR="${PHP_VERSION%%.*}"
	PHP_MINOR="${PHP_VERSION#*.}"
	if [ -z "$PHP_MAJOR" ] || [ "$PHP_MAJOR" -lt 8 ] || { [ "$PHP_MAJOR" -eq 8 ] && [ "${PHP_MINOR:-0}" -lt 1 ]; }; then
		echo "Error: PHP 8.1 or newer is required. Current PHP: ${PHP_VERSION:-unknown}." >&2
		exit 1
	fi
}

cmd_core() {
	require_php
    mkdir -p "$TMP_DIR"
    if ! curl -fL -e "https://opencart-russia.ru/" "$OC_URL" -o "$TMP_DIR/oc.zip"; then
		echo "Error: Could not download OpenCart archive." >&2
		exit 1
	fi
	if ! unzip -tq "$TMP_DIR/oc.zip" >/dev/null 2>&1; then
		echo "Error: Downloaded OpenCart archive is invalid." >&2
		exit 1
	fi
	unzip -q "$TMP_DIR/oc.zip" -d "$TMP_DIR/extracted"
    SRC_DIR=$(find "$TMP_DIR/extracted" -maxdepth 2 -type d -name "upload*" | head -n 1)
    ARCHIVE_ROOT="$TMP_DIR/extracted"
    if [ -n "$SRC_DIR" ]; then
        ARCHIVE_ROOT="$SRC_DIR"
        cp -rn "$SRC_DIR"/. .
    else
        cp -rn "$TMP_DIR/extracted"/. .
    fi
    if [ -z "$OC_VERSION" ]; then
        OC_VERSION=$(grep -m 1 -o "define('VERSION', '[^']*')" "$ARCHIVE_ROOT/index.php" | sed "s/.*'\\([^']*\\)'.*/\\1/")
    fi
    if [ -n "$OC_VERSION" ]; then
        for entry in index.php admin/index.php; do
            if [ -f "$entry" ]; then
                "$PHP_BIN" -r '$file=$argv[1];$version=$argv[2];$content=file_get_contents($file);if($content===false){exit(1);} $updated=preg_replace("/define\([\x27]VERSION[\x27],\s*[\x27][^\x27]+[\x27]\)/","define(\x27VERSION\x27, \x27".$version."\x27)",$content,1);if($updated===null||$updated===false||$updated===$content){exit(1);}exit(file_put_contents($file,$updated)===false?1:0);' "$entry" "$OC_VERSION" || {
                    echo "Error: Could not set OpenCart VERSION in $entry." >&2
                    exit 1
                }
            fi
        done
    fi
    rm -rf "$TMP_DIR"
}

cmd_start() {
	cmd_core
	rm -rf \
		admin/controller/extension/module/hpmodel.php \
		admin/language/en-gb/extension/module/hpmodel.php \
		admin/language/ru-ru/extension/module/hpmodel.php \
		admin/language/uk-ua/extension/module/hpmodel.php \
		admin/model/extension/module/hpmodel.php \
		admin/view/template/extension/module/hpmodel.twig \
		admin/view/template/extension/module/hpmodel_edit_type.twig \
		admin/view/template/extension/module/hpmodel_list.twig \
		admin/view/javascript/hpmodel \
		catalog/controller/extension/module/hpmodel \
		catalog/model/extension/module/hpmodel.php \
		catalog/view/javascript/hpmodel \
		catalog/view/theme/default/template/extension/module/hpmodel \
		system/hyper_multi_product_models.ocmod.xml
	cp -n config-dist.php config.php
	cp -n admin/config-dist.php admin/config.php
	chmod 666 config.php admin/config.php
	if [ "$AUTO_INSTALL" = "1" ]; then
		if [ ! -f install/cli_install.php ]; then
			echo "Error: OpenCart archive does not contain install/cli_install.php." >&2
			exit 1
		fi
		cmd_install
	fi
	if [ "$AUTO_INSTALL" = "1" ] && [ ! -s config.php ]; then
		echo "Error: OpenCart installation did not create a valid config.php." >&2
		exit 1
	fi
	if [ "$AUTO_INSTALL" = "1" ] && [ "$DEMO_STORE" != "0" ] && [ -s config.php ] && [ -f admin/config.php ] && [ -f tools/oxyo_cli_setup.php ]; then
		rm -rf storage/modification storage/cache
		mkdir -p storage/modification storage/cache
		if ! "$PHP_BIN" tools/oxyo_cli_setup.php "$DEMO_STORE"; then
			echo "Error: Oxyo demo store import failed." >&2
			exit 1
		fi
	fi
	echo ""
	echo "OpenCart 3.0.5.1 (rs.1) has been deployed successfully."
	echo "Storefront: ${HTTP_SERVER}"
	echo "Admin: ${HTTP_SERVER}admin/"
	echo "Login: ${ADMIN_USER}"
	echo "Password: set from the ADMIN_PASS variable in .env"
	if [ "$AUTO_INSTALL" = "1" ] && [ "$DEMO_STORE" != "0" ]; then
		echo "Demo store #${DEMO_STORE} has been imported."
	fi
	echo ""
	echo "Modification and Twig caches have been rebuilt automatically."
	echo "No manual modification refresh is required."
}

cmd_cache() {
	for storage_dir in storage ../storage; do
		if [ -d "$storage_dir/cache" ]; then
			rm -rf "$storage_dir/cache"
			mkdir -p "$storage_dir/cache"
		fi
	done
}

cmd_install() {
	if [ -z "$DB_USER" ] || [ -z "$DB_NAME" ]; then
		echo "Error: DB_USER and DB_NAME must be set in .env or environment." >&2
		exit 1
	fi
	if [ -z "$HTTP_SERVER" ]; then
		echo "Error: HTTP_SERVER must be set in .env or environment." >&2
		exit 1
	fi
	if ! "$PHP_BIN" install/cli_install.php install \
		--db_hostname "$DB_HOST" \
		--db_username "$DB_USER" \
		--db_password "$DB_PASS" \
		--db_database "$DB_NAME" \
		--db_driver mysqli \
		--db_prefix "$DB_PREFIX" \
		--username "$ADMIN_USER" \
		--password "$ADMIN_PASS" \
		--email "$ADMIN_EMAIL" \
		--http_server "$HTTP_SERVER"; then
		echo "Error: OpenCart CLI installation failed." >&2
		exit 1
	fi
	if [[ "$HTTP_SERVER" == https://* ]]; then
		sed -i.bak 's|http://|https://|g' config.php admin/config.php
		rm -f config.php.bak admin/config.php.bak
	fi
	if [ ! -s config.php ] || [ ! -s admin/config.php ]; then
		echo "Error: OpenCart CLI installation produced empty configuration files." >&2
		exit 1
	fi
	rm -rf install
}

cmd_setup() {
	rm -rf storage/modification storage/cache
	mkdir -p storage/modification storage/cache
	require_php
	"$PHP_BIN" tools/oxyo_cli_setup.php "${DEMO_STORE}"
	echo "Modification and Twig caches have been rebuilt automatically."
	echo "No manual modification refresh is required."
}

cmd_clean() {
    rm -rf "$TMP_DIR" config.php admin/config.php
}

case "${1:-start}" in
	start)   cmd_start ;;
	core)    cmd_core ;;
	install) cmd_install ;;
	setup)   cmd_setup ;;
	cache)   cmd_cache ;;
	clean)   cmd_clean ;;
	*)       echo "Usage: $0 {start|core|install|setup|cache|clean}" ;;
esac
