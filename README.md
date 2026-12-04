# Demo Store

A small online store made for learning. It uses PHP, Symfony 7.4 (long term support), Doctrine with SQLite, Twig and Bootstrap 5.

Payment is fake. No real money moves.

## What you need

1. PHP 8.3 or newer
2. The PHP extension `pdo_sqlite` (open your `php.ini` file and remove the `;` in front of `extension=pdo_sqlite`)
3. Composer
4. The Symfony CLI (optional)

## Setup

Run these commands inside the project folder.

```bash
composer install
php -r "file_put_contents('.env.local', 'APP_SECRET='.bin2hex(random_bytes(16)).PHP_EOL, FILE_APPEND);"
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
symfony serve
```

If you do not have the Symfony CLI, use the web server that comes with PHP:

```bash
php -S 127.0.0.1:8000 -t public
```

Then open http://127.0.0.1:8000 in your browser.

## Demo logins

Admin

1. Email: `admin@demo.test`
2. Password: `password`

Customer

1. Email: `user@demo.test`
2. Password: `password`

## Try the whole flow

1. Browse the home page and filter by category
2. Open a product and add it to your cart
3. Go to checkout, then log in or sign up
4. Fill in your name, address and phone number
5. Press "Pay now (demo)"
6. Open "My orders" to see your order
7. Log in as the admin, open "Manage orders" and change the status

## Run the tests

```bash
php bin/phpunit
```

The tests use their own database file, so your demo data stays safe. You may see one "Access Denied" log line while they run. That is expected, because one test checks that a normal user is blocked.

## Learn how it works

Read [LEARNING.md](LEARNING.md).
