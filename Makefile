OC_URL ?= https://opencart-russia.ru/down.php?opencart3.0.5.1
TMP_DIR := .oc_tmp
AUTO_INSTALL ?= 1
DEMO_STORE ?= 1
PHP_BIN ?= $(shell if [ -x /usr/local/bin/php8.3 ]; then echo /usr/local/bin/php8.3; elif [ -x /usr/local/bin/php8.2 ]; then echo /usr/local/bin/php8.2; elif command -v php8.3 >/dev/null 2>&1; then command -v php8.3; elif command -v php83 >/dev/null 2>&1; then command -v php83; else command -v php; fi)

-include .env

DB_HOST ?= localhost
DB_USER ?= root
DB_PASS ?=
DB_NAME ?= opencart
DB_PREFIX ?= oc_
ADMIN_USER ?= admin
ADMIN_PASS ?= admin
ADMIN_EMAIL ?= admin@example.com
HTTP_SERVER ?= https://example.com/

HTTP_SERVER := $(strip $(HTTP_SERVER))
HTTP_SERVER := $(if $(filter %/,$(HTTP_SERVER)),$(HTTP_SERVER),$(HTTP_SERVER)/)

.PHONY: start core install setup cache clean

start: core
	@"$(PHP_BIN)" -r 'exit(version_compare(PHP_VERSION, "8.1.0", ">=") ? 0 : 1);' || { echo "Error: PHP 8.1 or newer is required."; exit 1; }
	cp -n config-dist.php config.php
	cp -n admin/config-dist.php admin/config.php
	chmod 666 config.php admin/config.php
	@if [ "$(AUTO_INSTALL)" = "1" ] && [ -f install/cli_install.php ]; then \
		$(MAKE) install; \
	fi
	@if [ "$(AUTO_INSTALL)" = "1" ] && [ ! -f install/cli_install.php ]; then \
		echo "Error: OpenCart archive does not contain install/cli_install.php."; exit 1; \
	fi
	@if [ "$(AUTO_INSTALL)" = "1" ] && [ ! -s config.php ]; then \
		echo "Error: OpenCart installation did not create a valid config.php."; exit 1; \
	fi
	@if [ "$(AUTO_INSTALL)" = "1" ] && [ "$(DEMO_STORE)" != "0" ] && [ -s config.php ] && [ -f admin/config.php ] && [ -f tools/oxyo_cli_setup.php ]; then \
		rm -rf storage/modification storage/cache; mkdir -p storage/modification storage/cache; \
		"$(PHP_BIN)" tools/oxyo_cli_setup.php "$(DEMO_STORE)"; \
	fi
	@echo ""
	@echo "OpenCart 3.0.5.1 (rs.1) has been deployed successfully."
	@echo "Storefront: $(HTTP_SERVER)"
	@echo "Admin: $(HTTP_SERVER)admin/"
	@echo "Login: $(ADMIN_USER)"
	@echo ""
	@echo "Modification and Twig caches have been rebuilt automatically."
	@echo "No manual modification refresh is required."

core:
	mkdir -p $(TMP_DIR)
	curl -fL -e "https://opencart-russia.ru/" "$(OC_URL)" -o $(TMP_DIR)/oc.zip
	unzip -q $(TMP_DIR)/oc.zip -d $(TMP_DIR)/extracted
	@SRC_DIR=$$(find $(TMP_DIR)/extracted -maxdepth 2 -type d -name "upload*" | head -n 1); \
	if [ -n "$$SRC_DIR" ]; then \
		cp -rn "$$SRC_DIR"/. .; \
	else \
		cp -rn $(TMP_DIR)/extracted/. .; \
	fi
	rm -rf $(TMP_DIR)

install:
	"$(PHP_BIN)" install/cli_install.php install \
		--db_hostname $(DB_HOST) \
		--db_username $(DB_USER) \
		--db_password "$(DB_PASS)" \
		--db_database $(DB_NAME) \
		--db_driver mysqli \
		--db_prefix $(DB_PREFIX) \
		--username $(ADMIN_USER) \
		--password "$(ADMIN_PASS)" \
		--email $(ADMIN_EMAIL) \
		--http_server $(HTTP_SERVER)
	@if [ ! -s config.php ] || [ ! -s admin/config.php ]; then \
		echo "Error: OpenCart CLI installation produced empty configuration files."; exit 1; \
	fi
	@if case "$(HTTP_SERVER)" in https://*) true;; *) false;; esac; then \
		sed -i.bak 's|http://|https://|g' config.php admin/config.php; \
		rm -f config.php.bak admin/config.php.bak; \
	fi
	rm -rf install

setup:
	rm -rf storage/modification storage/cache
	mkdir -p storage/modification storage/cache
	"$(PHP_BIN)" tools/oxyo_cli_setup.php "$(DEMO_STORE)"
	@echo "Modification and Twig caches have been rebuilt automatically."
	@echo "No manual modification refresh is required."

cache:
	@if [ -d storage/cache ]; then rm -rf storage/cache; mkdir -p storage/cache; fi
	@if [ -d storage/modification ]; then rm -rf storage/modification; mkdir -p storage/modification; fi
	@if [ -d ../storage/cache ]; then rm -rf ../storage/cache; mkdir -p ../storage/cache; fi
	@if [ -d ../storage/modification ]; then rm -rf ../storage/modification; mkdir -p ../storage/modification; fi

clean:
	rm -rf $(TMP_DIR) config.php admin/config.php
