# Автосервис «Заречье» — лендинг и обработка заявок

Готовый одностраничный сайт для автосервиса «Заречье» в Ногинске с PHP-бэкендом для заявок, SEO-разметкой, юридическими страницами и резервным хранением обращений вне публичной директории.

## Требования

- PHP 8.2+
- Composer
- Доступ к SMTP, если нужна отправка на e-mail
- HTTPS на продакшене

## Быстрый запуск

```bash
composer install
cp .env.example .env
php -S localhost:8000 -t public
```

Откройте `http://localhost:8000`.

## Настройка окружения

1. В `.env` замените `APP_SECRET` на длинную случайную строку.
2. Укажите реальный домен в `SITE_URL`.
3. Замените `https://example.com` в `public/robots.txt` и `public/sitemap.xml` на реальный домен.
4. Для резервного хранения заявок оставьте `SAVE_LEADS=true`. Файлы будут появляться в `storage/leads/`.
5. Для SMTP включите `MAIL_ENABLED=true` и заполните `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM`, `MAIL_TO`.
6. Для Telegram включите `TELEGRAM_ENABLED=true`, добавьте `TELEGRAM_BOT_TOKEN` и `TELEGRAM_CHAT_ID`.
7. Для CRM/webhook включите `CRM_ENABLED=true` и заполните `CRM_WEBHOOK_URL`.

## Структура

```text
autoservice-zarechie/
  composer.json
  .env.example
  README.md
  public/
    index.php
    privacy.php
    consent.php
    robots.txt
    sitemap.xml
    api/lead.php
    assets/css/styles.css
    assets/js/app.js
    assets/img/
  src/
    config.php
    csrf.php
    validator.php
    rate-limit.php
    mailer.php
    telegram.php
    crm.php
    lead-storage.php
    response.php
    security-headers.php
  storage/
    logs/
    leads/
```

## Безопасность формы

Форма принимает только POST-запросы, проверяет CSRF-токен, honeypot-поле, обязательные согласия, телефон, имя и описание проблемы. Rate limit работает по связке сессии и хэша IP. Технические ошибки пишутся в `storage/logs/app.log`, пользователю внутренние детали не раскрываются.

Если включено резервное хранение, заявка сохраняется в JSONL с хэшем IP, но без открытого IP-адреса.

## Проверка

```bash
composer run lint
```

После настройки `.env` можно отправить тестовую заявку через сайт. Если SMTP, Telegram и CRM выключены, оставьте `SAVE_LEADS=true`, чтобы заявка сохранилась локально в `storage/leads/`.

## Продакшен

Публичной директорией веб-сервера должна быть только папка `public/`. Директории `src/`, `storage/`, `.env` и `vendor/` не должны быть доступны из браузера.
