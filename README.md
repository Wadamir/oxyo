# Oxyo OpenCart Theme

Проект содержит тему Oxyo для OpenCart 3.0.5.1 и инструменты автоматической установки.

## Быстрая установка

1. Скопируйте пример локальной конфигурации:

```bash
cp .env.example .env
```

2. Укажите параметры базы данных, администратора и адрес сайта в `.env`.

```dotenv
DB_HOST=localhost
DB_USER=database_user
DB_PASS=database_password
DB_NAME=database_name
DB_PREFIX=oc_
HTTP_SERVER=https://example.com/
ADMIN_USER=admin
ADMIN_PASS=admin_password
ADMIN_EMAIL=admin@example.com
```

3. Запустите автоматическую установку:

```bash
./deploy.sh start
```

Альтернативно можно запустить автоматическую установку напрямую:

```bash
php tools/oxyo_cli_setup.php
```

При отсутствии установленного ядра OpenCart скрипт автоматически выполнит
`deploy.sh start`, используя параметры из `.env`.

Для принудительного выбора PHP используйте `PHP_BIN`:

```bash
PHP_BIN=/usr/local/bin/php8.3 ./deploy.sh start
```

Скрипт скачает OpenCart, создаст конфигурацию, установит базу данных, активирует тему Oxyo и импортирует демо-магазин №1.

Файл `.env` игнорируется Git и может использоваться как на хостинге, так и в Docker.

## Миграция вкладок товара

Полная схема вкладок Oxyo создаётся автоматически при запуске `tools/oxyo_cli_setup.php`.
Для ручного применения миграции в Docker используйте:

```bash
cd docker_files && docker compose exec -T mysql sh -lc 'MYSQL_PWD=root mysql -uroot oxyo_db' < ../html/public_html/tools/migrations/2027_01_02_create_product_tabs.sql
```

После завершения скрипт очищает кеши `storage/cache` и `storage/modification`. Для применения OCMOD:

```bash
./deploy.sh cache
```

В админке дополнительно выполните: **Расширения → Модификаторы → Обновить**, а затем очистите кеш шаблона/Twig.

Автоматическая установка выполняет активацию темы без ручного запуска модуля `oxyo_installer`, добавляет модификацию Oxyo, создает необходимые таблицы и задает `theme_default_directory=oxyo`.

При импорте демо-магазина дефолтные товары, категории, производители и отзывы OpenCart очищаются перед добавлением данных выбранного демо.

## Установка через Make

```bash
make start
make install
make setup DEMO_STORE=1
```

Переменная `DEMO_STORE` задаёт номер импортируемого демо-магазина.

## Установка демо на уже установленные OpenCart

```bash
./deploy.sh setup
```

или:

```bash
php tools/oxyo_cli_setup.php 1
```

CLI-helper разрешён только для запуска из терминала:

```bash
php tools/oxyo_cli_setup.php 1
```

Для другого демо-магазина передайте его номер:

```bash
DEMO_STORE=3 ./deploy.sh setup
php tools/oxyo_cli_setup.php 3
```

## Docker

Запустите контейнеры из корня репозитория:

```bash
cd docker_files
docker compose up -d --build
```

Внутри контейнера PHP выполните:

```bash
docker compose exec php php /var/www/html/public_html/tools/oxyo_cli_setup.php 1
```

## Параметры запуска

```bash
AUTO_INSTALL=0 ./deploy.sh start
DEMO_STORE=0 ./deploy.sh start
DEMO_STORE=5 ./deploy.sh setup
```

- `AUTO_INSTALL=0` пропускает CLI-установку OpenCart.
- `DEMO_STORE=0` пропускает импорт демо-магазина.
- `HTTP_SERVER` должен содержать полный адрес магазина с завершающим `/`.
