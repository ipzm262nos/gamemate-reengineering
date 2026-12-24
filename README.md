# GameMate

Вебплатформа для пошуку напарників для ігор: підбір гравців, ігрові кімнати, чат і відгуки.

Стек: PHP 8.2+, Symfony 7.4, Doctrine ORM 3, Twig, MySQL 8+.

## Запуск

Потрібні PHP, Composer і запущений MySQL. Адреса бази задається в `.env`; власну вкажіть у `.env.local`.

```powershell
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n
php -S 127.0.0.1:8000 -t public
```

Сайт: http://127.0.0.1:8000

Зробити користувача адміністратором (потім увійти знову):

```powershell
php bin/console dbal:run-sql "UPDATE users SET roles = JSON_ARRAY('ROLE_PLAYER', 'ROLE_ADMIN') WHERE email = 'you@example.com'"
```

Щоб створювати ігри на порожній базі, спершу додайте жанри:

```powershell
php bin/console dbal:run-sql "INSERT INTO genre (title) VALUES ('Shooter'), ('RPG'), ('MOBA')"
```

## Перевірка

Тести використовують окрему базу `gamemate_test`.

```powershell
php vendor/bin/phpunit
php vendor/bin/phpstan analyse
```

## Команди

| Команда | Дія |
|---|---|
| `app:close-inactive-rooms --hours=24` | Закриває кімнати без нових повідомлень |
| `app:clear-rooms` | Видаляє всі кімнати з чатами |
