# Технологический стек TRVL

**Ядро и фреймворки**
- **PHP 8.4** — язык приложения (Docker-образы на базе `php:8.4-fpm-bookworm` / `php:8.4-cli-bookworm`)
- **Yii 2** — фреймворк приложения (`yiisoft/yii2`, `yii2-bootstrap5`, `yii2-symfonymailer`)
- **Composer** — менеджер зависимостей

**Сборка и окружение**
- **Docker / Docker Compose** — основной способ запуска: образы `docker/php` (PHP-FPM), `docker/php-cli` (консольные парсеры и очереди), `nginx:stable-alpine`, `postgres:16-alpine`
- **nginx** — веб-сервер (порт `127.0.0.1:8081` по умолчанию)

**База данных**
- **PostgreSQL 16** — основная СУБД (`yii_dev` / `yii_test`), миграции через `yii migrate`

**Тестирование**
- **Codeception 5** — фреймворк тестов (Unit, Functional, Acceptance); настройки в `app/codeception.yml`, `app/tests/Unit.suite.yml`, `app/tests/Functional.suite.yml`, `app/tests/Acceptance.suite.yml`. Acceptance-тесты (`app/tests/Acceptance/*Cest.php`) формально включены, но в Docker не поднимаются (нет WebDriver/Selenium, нет функционального окружения), поэтому на практике покрыт только Unit-набор. CAPTCHA требует расширение GD/Imagick
- **phpstan** — статический анализ (`composer static`)
- **phpcs (PHP_CodeSniffer)** — проверка стиля (`yiisoft/yii2-coding-standards`, `composer cs`)

**Интеграции и сервисы**
- **nutgram/nutgram ^4.50** — клиент Telegram Bot API
- phpBB-парсеры форума `forum.awd.ru` (CurlHttpClient)
- Memcached / Redis / Phing / Jenkins / Selenium **в проект не входят** и в документе больше не фигурируют.

**Архитектура приложения**
- Слои: **Framework / infrastructure** (Yii, зависимости) → **Shared** (модули `Forum`, `Gallery`, `Publications`, `Settings`, `Telegram`, `Llm`) → **Application** (`app/`: контроллеры, console-команды, конфигурация)
- Периодические задачи выполняются в контейнерах `parser`, `telegram` и `llm` через supercronic (графики — переменные `*_CRON_SCHEDULE`; основные перечислены в `.env.example`, остальные — в `docker-compose.yml` и `docker/php-cli/entrypoint.sh`)
