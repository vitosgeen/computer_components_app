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
2. На сервері у файлі `computer-components/.env` впиши `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` і `CONTACT_EMAIL` (пошта для сторінки Privacy).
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
    docker compose exec site php artisan up

Копії робляться щодня й лежать на тому самому сервері. Час від часу забирай їх до себе:

    scp -r user@server:computer-components/backups .
