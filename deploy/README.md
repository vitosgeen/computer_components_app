# Запуск сайту на сервері

Потрібно: сервер з Ubuntu, 2 ГБ пам'яті й 20 ГБ диска, та домен.

## Один раз

1. У налаштуваннях домену створи запис `A` з IP-адресою сервера.
2. Постав на сервер Docker: https://docs.docker.com/engine/install/ubuntu/
3. Відкрий порти 22, 80 і 443, решту закрий.
4. Перевір, що `ssh user@server` заходить без пароля, за ключем.

Якщо на сервері вже є спільний Caddy у мережі Docker `edge`, порти не займаються, а в його Caddyfile треба додати:

    ssfe.pro {
        reverse_proxy computer-components-web:80
    }

## Викласти сайт або оновити його

З головної папки проєкту на своєму комп'ютері:

    deploy/deploy.sh user@server

Першого разу скрипт запитає домен, чи показувати сайт у Google, і ключі eBay. Паролі він придумає сам і збереже на сервері у файлі `computer-components/.env`.

## Викласти запчастини

Першого разу й після кожного нового імпорту:

    deploy/push-parts.sh user@server

Акаунти та збережені збірки на сервері не змінюються. Сайт на хвилину-дві закриється.

## Відкрити сайт для Google

На сервері у файлі `computer-components/.env` заміни `ROBOTS=noindex` на `ROBOTS=all` і виконай там `docker compose up -d`.

## Адміністратор

На сервері, у папці `computer-components`:

    docker compose exec site php artisan app:make-admin me@example.com

Якщо з цією поштою вже входили через Google, акаунт стане адмінським без пароля, і вхід лишиться через Google. Інакше команда запитає пароль для `/login`.

## Вхід через Google

1. На https://console.cloud.google.com/auth/clients створи клієнт типу Web application з адресою `https://ДОМЕН/auth/google/callback`.
2. На сервері у файлі `computer-components/.env` впиши `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` і `CONTACT_EMAIL` (пошта для сторінки Privacy). Для Google Analytics там же `GOOGLE_ANALYTICS_ID` (`G-…`).
3. Виконай там `docker compose up -d`.

Без цих ключів кнопки входу на сайті немає.

## Якщо щось пішло не так

Усе це на сервері, у папці `computer-components`.

Подивитися помилки:

    docker compose logs --tail 100 site

Повернути попередню версію сайту (зміни бази вона не скасовує):

    docker tag computer-components:previous computer-components:latest && docker compose up -d

Відновити базу з копії. Усе, що з'явилося після неї, зникне:

    ls backups
    gunzip -c backups/НАЗВА.sql.gz | docker compose exec -T db sh -c 'MYSQL_PWD=$MARIADB_PASSWORD exec mariadb -u "$MARIADB_USER" "$MARIADB_DATABASE"'
    docker compose exec site php artisan migrate --force
    docker compose exec site php artisan up

## Копії в Google Drive

Щодня сервер пакує базу, `.env`, маленькі фото й код в один зашифрований файл і надсилає його в папку `site-backups` на Google Drive. Там лежать копії за 30 днів. Один раз треба підключити:

1. У https://console.cloud.google.com увімкни **Google Drive API** і створи клієнт типу **Desktop app**. Застосунок має бути опублікований (Audience), інакше доступ зникне за тиждень.
2. Зі свого комп'ютера:

        ssh -t -L 53682:localhost:53682 user@server 'bash computer-components/drive-setup.sh'

3. Збережи пароль, який покаже скрипт. Без нього копії не відкрити.

Коли востаннє надіслано, видно на сайті в `/admin/backups`, там же є кнопка «зробити копію зараз». `deploy.sh` теж пише це наприкінці.

### Відновити сайт на новому сервері

1. Завантаж останній файл з Google Drive і розпакуй (запитає пароль):

        mkdir copy && openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -in НАЗВА.tar.gz.enc | tar -xz -C copy

2. Візьми код з GitHub. Якщо його там немає, розпакуй `copy/source.tar.gz` і виконай у ньому `git init && git add -A && git commit -m restore`: без git `deploy.sh` не працює.
3. На новому сервері зроби папку `computer-components`, поклади туди `copy/.env` і `copy/thumbs`, виконай `chmod 600 .env`. Якщо там немає спільного Caddy, заміни в `.env` рядки `COMPOSE_FILE=compose.yml` і `SITE_ADDRESS=ДОМЕН`.
4. Виклади сайт: `deploy/deploy.sh user@server`.
5. Поклади `copy/НАЗВА.sql.gz` у `computer-components/backups`, виконай `docker compose exec site php artisan down` і віднови базу, як написано вище.
6. Зміни в домені запис `A` на новий сервер.
