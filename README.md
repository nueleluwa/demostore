# Ojalane

Ojalane is a made-up online shop for learning. It uses PHP, Symfony 7.4 (long term support), Doctrine with SQLite, Twig and Bootstrap 5.

Payment is fake. No real money moves.

> **Teaching example.** This shop was built with AI assistance (Claude is credited as co-author in the Git history). Use it to learn from. Do not submit it, or parts of it, as coursework.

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

Every password is `password`.

Admin

1. Email: `admin@demo.test`

Customers

1. Tolu: `user@demo.test`
2. Ada: `ada@demo.test`

## Try the whole flow

1. Open Products, search, and filter by category
2. Open a product and add it to your cart
3. Go to checkout, then use the Account page to log in or sign up
4. Fill in your name, address and phone number
5. Press "Pay now (demo)"
6. Open "My orders" to see your order
7. Write a review on a product, then edit it
8. Send a message from the Contact page
9. Log in as the admin. Use the account menu to change an order's status and read the message

## Run the tests

```bash
php bin/phpunit
```

The tests use their own database file, so your demo data stays safe. You will see a few "Access Denied" log lines while they run. They are expected, because some tests check that people are blocked.

## Learn how it works

1. [SETUP_GUIDE.md](SETUP_GUIDE.md): first-time setup, step by step, and how to start a project of your own
2. [LEARNING.md](LEARNING.md): how this shop works, a workbook for building your own marketplace, and demo practice questions
