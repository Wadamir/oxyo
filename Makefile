OC_URL ?= https://opencart-russia.ru/down.php?opencart3.0.5.1
TMP_DIR := .oc_tmp
AUTO_INSTALL ?= 1
DEMO_STORE ?= 1

-include .env

DB_HOST ?= localhost
DB_USER ?= root
DB_PASS ?=
DB_NAME ?= opencart
DB_PREFIX ?= oc_
ADMIN_USER ?= admin
ADMIN_PASS ?= admin
ADMIN_EMAIL ?= admin@example.com
HTTP_SERVER ?= https://oxyo.ru/

HTTP_SERVER := $(strip $(HTTP_SERVER))
HTTP_SERVER := $(if $(filter %/,$(HTTP_SERVER)),$(HTTP_SERVER),$(HTTP_SERVER)/)

.PHONY: start core install setup clean

start: core
	cp -n config-dist.php config.php
	cp -n admin/config-dist.php admin/config.php
	chmod 666 config.php admin/config.php
	@if [ "$(AUTO_INSTALL)" = "1" ] && [ -f install/cli_install.php ]; then \
		$(MAKE) install; \
	fi
	@if [ "$(AUTO_INSTALL)" = "1" ] && [ "$(DEMO_STORE)" != "0" ] && [ -s config.php ] && [ -f admin/config.php ] && [ -f tools/oxyo_cli_setup.php ]; then \
		php tools/oxyo_cli_setup.php "$(DEMO_STORE)"; \
	fi
	@echo ""
	@echo "OpenCart 3.0.5.1 (rs.1) успешно развернут."
	@echo "Витрина: $(HTTP_SERVER)"
	@echo "Админка: $(HTTP_SERVER)admin/"
	@echo "Логин:   $(ADMIN_USER)"
	@echo "Пароль:  $(ADMIN_PASS)"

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
	php install/cli_install.php install \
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
	@if case "$(HTTP_SERVER)" in https://*) true;; *) false;; esac; then \
		sed -i.bak 's|http://|https://|g' config.php admin/config.php; \
		rm -f config.php.bak admin/config.php.bak; \
	fi
	rm -rf install

setup:
	php tools/oxyo_cli_setup.php "$(DEMO_STORE)"

clean:
	rm -rf $(TMP_DIR) config.php admin/config.php
