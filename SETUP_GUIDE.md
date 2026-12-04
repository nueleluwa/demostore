# Demo Store: Setup Guide and Project Story

This guide helps you run the Demo Store on your own laptop, then explains what the project is and how it was built.

The steps are written for Windows 10 or 11. There is a short section for Mac too. You need an internet connection.

## Part 1: What to install

1. **Git**, to see the history of the project
2. **PHP 8.3 or newer**, the programming language
3. **Composer**, which downloads the PHP packages
4. **Visual Studio Code** (optional), to read and edit the code

You do **not** need a database server, Node.js or XAMPP. The database is SQLite, which is just a file.

## Part 2: Install on Windows

Open **PowerShell** from the Start menu.

### Step 1: Install Git, the Visual C++ runtime and PHP

```powershell
winget install --id Git.Git -e
winget install --id Microsoft.VCRedist.2015+.x64 -e
winget install --id PHP.PHP.NTS.8.3 -e
```

Close PowerShell and open it again, then check that PHP works:

```powershell
php -v
```

### Step 2: Switch on the PHP extensions

Find the PHP folder, create the settings file if it is missing, and open it:

```powershell
$phpFolder = php -r "echo dirname(PHP_BINARY);"
if (-not (Test-Path "$phpFolder\php.ini")) { Copy-Item "$phpFolder\php.ini-development" "$phpFolder\php.ini" }
notepad "$phpFolder\php.ini"
```

In Notepad, search for each line below. Remove the `;` at the start of the line, then save the file.

```ini
extension_dir = "ext"
extension=curl
extension=fileinfo
extension=intl
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=zip
```

Check the result:

```powershell
php -m
```

You should see `pdo_sqlite` in the list.

### Step 3: Install Composer

1. Go to https://getcomposer.org/download/
2. Download and run `Composer-Setup.exe`
3. When it asks for PHP, choose the `php.exe` you just installed
4. Open a new PowerShell window and run `composer --version`

### Step 4: Install Visual Studio Code (optional)

```powershell
winget install --id Microsoft.VisualStudioCode -e
```

## Install on Mac

These steps have not been tested on a Mac. Install Homebrew from https://brew.sh, then run:

```bash
brew install git php composer
```

Then continue with Part 3. Use any folder you like in place of `C:\projects`.

## Part 3: Set up the project

### Step 1: Download the project

```powershell
mkdir C:\projects -Force
cd C:\projects
git clone https://github.com/nueleluwa/demostore.git
```

### Step 2: Go into the project folder

```powershell
cd C:\projects\demostore
```

### Step 3: Download the packages

```powershell
composer install
```

This takes a few minutes the first time.

### Step 4: Create your secret key

```powershell
php -r "file_put_contents('.env.local', 'APP_SECRET='.bin2hex(random_bytes(16)).PHP_EOL, FILE_APPEND);"
```

This saves a random key in `.env.local`. That file stays on your laptop and is never uploaded to GitHub.

### Step 5: Create the database

```powershell
php bin/console doctrine:migrations:migrate
```

Type `yes` if it asks you to confirm.

### Step 6: Load the demo data

```powershell
php bin/console doctrine:fixtures:load
```

Type `yes`. This command empties the database before filling it again.

### Step 7: Start the store

```powershell
php -S 127.0.0.1:8000 -t public
```

Open http://127.0.0.1:8000 in your browser. Keep the terminal open while you use the store. Press `Ctrl` and `C` to stop it.

The next time, you only need Step 2 and Step 7.

## Part 4: Login details

These are practice accounts for your own laptop only.

**Admin (store owner)**

1. Email: `admin@demo.test`
2. Password: `password`

**Customer**

1. Email: `user@demo.test`
2. Password: `password`

You can also create your own customer account with the "Sign up" link. The password must have at least 8 characters.

The database needs no username or password.

## Part 5: Try the store

1. Browse the products and click a category
2. Open a product and add it to your cart
3. Go to checkout and log in as the customer
4. Enter a name, address and phone number, then place the order
5. Press "Pay now (demo)". No real money moves.
6. Open "My orders"
7. Log out, then log in as the admin
8. Open "Manage orders" and change the status of the order
9. Try "Manage products" and add a new product

## Part 6: About the project

The Demo Store is a small online shop built to teach how online shopping works.

### What it can do

1. Visitors can browse products, filter by category and use a cart
2. Customers can sign up, log in, check out and see their past orders
3. The admin can manage products, categories and order status
4. Prices are shown in naira

### What it is built with

1. **PHP and Symfony 7.4**, the language and the framework
2. **Doctrine and SQLite**, which save the data
3. **Twig and Bootstrap 5**, which draw the pages
4. **PHPUnit**, which runs the tests

### How it works

A click in the browser goes to a **route**. The route runs a **controller**. The controller asks a **service** to do the work, such as adding to the cart or creating an order. Then a **Twig** template draws the page.

The data has five main parts: users, categories, products, orders and order items. A category has many products. A user has many orders. An order has many items.

## Part 7: The steps it took to build

The project was built in ten phases, then tests and documents were added.

1. **Project setup.** Created an empty Symfony project and added the packages.
2. **Entities and migrations.** Described the five kinds of data and created the database tables.
3. **Demo data.** Added two users, four categories and twelve products.
4. **Accounts.** Added sign up, log in, log out and the two roles.
5. **Catalog.** Built the product list, category filter, page numbers and product pages.
6. **Cart.** Built a cart that is remembered while you browse.
7. **Checkout and orders.** Added the delivery form, order creation, stock reduction and the demo payment.
8. **Order history.** Let customers see their own orders.
9. **Admin area.** Added screens to manage products, categories and orders.
10. **Polish.** Added the top menu, cart count, messages and an error page.
11. **Tests and documents.** Added three tests and the guides.

To see this history yourself:

```powershell
git log --oneline
```

For the commands, files and ideas behind each phase, with practice exercises, read `LEARNING.md`.

## Part 8: What the store does not do

1. No real payments
2. No emails or password reset
3. No picture uploads (the pictures are random photos from the internet)
4. No product search
5. Cancelling an order does not put the items back in stock

## Part 9: If something goes wrong

**"php" or "composer" is not recognized**
Close the terminal and open a new one. If it still fails, restart the laptop.

**"could not find driver"**
`pdo_sqlite` is not switched on. Repeat Part 2, Step 2.

**`composer install` says an extension is missing**
Switch on the extension it names in `php.ini`, in the same way.

**`composer install` says your PHP version is too old**
Install PHP 8.3 or newer.

**`composer install` ends with `cache:clear [KO]`**
Run `php bin/console cache:clear`. If it says OK, carry on.

**"no such table"**
Run Part 3, Step 5 again.

**The page does not open**
Check that the terminal from Part 3, Step 7 is still running.

**Port 8000 is already in use**
Use another number, for example `php -S 127.0.0.1:8001 -t public`.

**The pages look plain or pictures are missing**
Check your internet connection.

**You want to check that everything works**
Run `php bin/phpunit`. You should see `OK (3 tests, 11 assertions)`.
