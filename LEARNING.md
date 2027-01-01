# Learning Guide

This guide explains how the store was built, one phase at a time. Each phase has its own git commit, so you can run `git log` and then `git show` to see exactly what changed.

The code has no comments on purpose. This file is where the explanations live.

## How a request flows through the app

Here is what happens when you press "Add to cart".

1. The browser sends a `POST` request to `/cart/add/3`
2. `public/index.php` starts Symfony
3. The router finds the method with the matching `#[Route]` attribute, which is `add()` in `CartController`
4. Symfony checks the CSRF token and loads the `Product` with id 3 from the database
5. The controller asks `CartService` to do the work
6. `CartService` saves the new quantity in the session
7. The controller adds a flash message and redirects to `/cart`
8. The browser requests `/cart`, the controller gets the items from `CartService` and passes them to a Twig template
9. Twig turns the template into HTML and Symfony sends it back

In short: route, then controller, then service, then Twig.

## How the entities connect

An entity is a PHP class that is saved as a database table.

1. A `Category` has many `Product` objects. Each product belongs to one category.
2. A `User` can have many `Order` objects. Each order belongs to one user.
3. An `Order` has many `OrderItem` objects. Each item belongs to one order.
4. An `OrderItem` points to one `Product`.

An order item copies the product name and price at the moment of purchase. If the admin later changes the price or deletes the product, old orders still show what the customer really paid. When a product is deleted, the item keeps its data and only the link becomes empty.

Money is stored as a whole number of kobo. For example, 250000 means ₦2,500.00. Whole numbers avoid the small rounding mistakes that decimal numbers can make.

## Phase 1: Project setup

### What we built and why

An empty Symfony project with only the packages we need. Starting small makes it easier to see where each feature comes from.

### Commands

First, `pdo_sqlite` and `sqlite3` were switched on in `php.ini`.

```bash
composer create-project symfony/skeleton:"7.4.*" demostore
cd demostore
composer config --json extra.symfony.docker false
composer require symfony/orm-pack symfony/twig-bundle symfony/security-bundle symfony/form symfony/validator symfony/security-csrf symfony/asset symfony/string symfony/translation
composer require --dev symfony/maker-bundle doctrine/doctrine-fixtures-bundle symfony/web-profiler-bundle symfony/stopwatch symfony/debug-bundle symfony/test-pack
git init
```

### Key files

1. `composer.json` lists the packages the project depends on
2. `.env.dist` holds safe default settings, including `DATABASE_URL`, which points to a SQLite file in the `var` folder. Secrets such as `APP_SECRET` go in `.env.local`, which Git ignores
3. `config/packages` holds one settings file per package
4. `public/index.php` is the single entry point for every web request
5. `bin/console` runs Symfony commands

### Key concepts

1. **Composer** downloads PHP packages and creates the autoloader, so you never write `require` for your own classes.
2. **Bundle** is a Symfony plugin. The list of active ones is in `config/bundles.php`.
3. **Service container** creates your objects for you. With *autowiring*, you just ask for a class in a constructor and Symfony passes it in.

### Try it yourself

Run `php bin/console about` and find your Symfony version and environment.

## Phase 2: Entities and migrations

### What we built and why

The five entities (`User`, `Category`, `Product`, `Order`, `OrderItem`) and the database tables for them.

### Commands

```bash
php bin/console make:user User --is-entity --identity-property-name=email --with-password --no-interaction
php bin/console make:entity Category --no-interaction
php bin/console make:entity Product --no-interaction
php bin/console make:entity Order --no-interaction
php bin/console make:entity OrderItem --no-interaction
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate
```

The `make:entity` commands created empty classes, and the fields were then written by hand. If you leave out `--no-interaction`, the command asks you for each field one by one, which is a nice way to practise.

### Key files

1. `src/Entity` holds the entity classes
2. `src/Repository` holds the classes used to search for entities
3. `src/Enum/OrderStatus.php` lists the allowed order states: pending, paid, shipped and cancelled
4. `migrations` holds the SQL that creates the tables

### Key concepts

1. **`#[ORM\Entity]` and `#[ORM\Column]`** are attributes that tell Doctrine how to save a class and its properties.
2. **`#[ORM\ManyToOne]` and `#[ORM\OneToMany]`** describe how two entities are linked.
3. **Enum** is a type with a fixed set of values. With `enumType`, Doctrine stores the text and gives you back the enum.
4. **Migration** is a file with SQL changes. It lets every computer build the same database.
5. **Validation constraints** such as `#[Assert\NotBlank]` describe what valid data looks like.

### Try it yourself

Add a `featured` true or false field to `Product`, then make and run a new migration.

## Phase 3: Demo data

### What we built and why

Two users, four categories and twelve products, so the store is not empty when you first open it.

### Commands

```bash
php bin/console doctrine:fixtures:load
```

This command deletes the current data before loading the demo data.

### Key files

1. `src/DataFixtures/AppFixtures.php` creates the demo records
2. `src/Service/SlugService.php` turns a name into a unique URL friendly word, and the admin area uses it later

Product pictures come from picsum.photos, so they are random photos and you need internet access to see them.

### Key concepts

1. **`persist()`** tells Doctrine to keep track of a new object. Nothing is saved yet.
2. **`flush()`** sends all waiting changes to the database.
3. **`UserPasswordHasherInterface`** scrambles passwords before saving. Never store a plain password.
4. **`SluggerInterface`** turns text such as a product name into safe text for a URL.

### Try it yourself

Add a fifth category with two products and load the fixtures again.

## Phase 4: Registration, login and logout

### What we built and why

Visitors can create an account, log in and log out. There are two roles: `ROLE_USER` for everyone with an account and `ROLE_ADMIN` for the store owner.

### Commands

These files were written by hand to keep them small. Symfony can also generate similar ones with `make:registration-form` and `make:security:form-login`.

```bash
php bin/console debug:router
php bin/console lint:twig templates
php bin/console lint:container
```

### Key files

1. `config/packages/security.yaml` sets up the login form, logout and the rule that protects `/admin`
2. `src/Controller/SecurityController.php` shows the login page
3. `src/Controller/RegistrationController.php` handles sign up
4. `src/Form/RegistrationType.php` describes the sign up form
5. `src/Service/UserService.php` hashes the password and saves the user
6. `templates/security` and `templates/registration` hold the pages

### Key concepts

1. **Firewall** is the part of Symfony Security that works out who the current user is.
2. **`handleRequest()`** reads the submitted data into the form.
3. **`isSubmitted()` and `isValid()`** check that the form was sent and that all validation rules passed.
4. **CSRF token** is a secret value in a form. It stops other websites from sending forms in your name.
5. **`Security::login()`** logs a user in from PHP code, which we use right after sign up.
6. **`access_control`** blocks whole URL areas by role.

### Try it yourself

Add a "full name" field to the user and to the sign up form.

## Phase 5: Product catalog

### What we built and why

The home page lists products, with category buttons and page numbers. Each product has its own page with a readable address such as `/product/learning-php`.

### Commands

```bash
php bin/console cache:clear
php bin/console debug:router
```

### Key files

1. `src/Controller/HomeController.php` reads the category and page number from the URL
2. `src/Controller/ProductController.php` shows one product
3. `src/Repository/ProductRepository.php` builds the database query
4. `src/Twig/MoneyExtension.php` adds the `money` filter that formats kobo as naira
5. `templates/home/index.html.twig` and `templates/product/show.html.twig` are the pages

### Key concepts

1. **`QueryBuilder`** builds a database query step by step in PHP.
2. **`setParameter()`** passes values into a query safely and prevents SQL injection.
3. **`Paginator`** returns one page of results and can still count all of them.
4. **`#[MapEntity]`** loads an entity from a value in the URL, and shows a 404 page if there is none.
5. **Twig `extends` and `block`** let pages share one layout.

### Try it yourself

Add a search box that filters products by name.

## Phase 6: Shopping cart

### What we built and why

A cart that remembers what you picked, even if you are not logged in. It lives in the session, so no database table is needed.

### Commands

```bash
php bin/console lint:twig templates
php bin/console lint:container
```

### Key files

1. `src/Service/CartService.php` can add, update, remove, count, total and clear
2. `src/Controller/CartController.php` receives the button presses
3. `templates/cart/index.html.twig` is the cart page

### Key concepts

1. **Session** is data the server keeps for one visitor between requests.
2. **`RequestStack`** gives a service access to the current request and its session.
3. **`#[IsCsrfTokenValid]`** rejects a request that has a wrong CSRF token.
4. **`addFlash()`** stores a message that is shown once on the next page.
5. **Redirect after POST** stops the form from being sent twice when you refresh.

We store only product ids and quantities. Prices are read fresh from the database, so a visitor cannot change them.

### Try it yourself

Add a wishlist. Copy the idea of `CartService`, but store only product ids.

## Phase 7: Checkout and orders

### What we built and why

A logged in customer enters delivery details, places an order and pays with a pretend button.

### Commands

```bash
php bin/console lint:container
```

### Key files

1. `src/Form/CheckoutType.php` is the name, address and phone form
2. `src/Service/OrderService.php` creates orders, reduces stock and marks orders as paid
3. `src/Controller/CheckoutController.php` connects the pages to the service
4. `src/Exception/CheckoutException.php` is thrown when checkout cannot continue
5. `templates/checkout` holds the checkout and payment pages

### Key concepts

1. **Transaction** means a group of database changes that all succeed or all fail. `wrapInTransaction()` does this for us.
2. **`refresh()`** reloads an entity so we check the newest stock number.
3. **`cascade: ['persist']`** means saving an order also saves its items.
4. **`#[IsGranted('ROLE_USER')]`** only lets logged in users reach a controller.
5. **Owner check**: the controller refuses to show or pay an order that belongs to someone else.

A real store would send the customer to a payment company and wait for it to confirm the payment. Here the button simply changes the status to paid.

### Try it yourself

Add a "Cancel order" button for pending orders that also puts the stock back.

## Phase 8: Customer order history

### What we built and why

Customers can see their past orders and open each one.

### Commands

```bash
php bin/console lint:twig templates
```

### Key files

1. `src/Controller/AccountController.php` lists and shows orders
2. `templates/account` holds the two pages
3. `templates/_order_items.html.twig` is a small table shared with the admin area

### Key concepts

1. **`findBy()`** fetches records that match some values, in the order you choose.
2. **`include()`** in Twig reuses a piece of a template.
3. **`$this->getUser()`** returns the logged in user.
4. **`createAccessDeniedException()`** produces a 403 "not allowed" response.

### Try it yourself

Show the number of items next to each order in the list.

## Phase 9: Admin area

### What we built and why

The admin can add, edit and delete products and categories, and change the status of any order.

### Commands

```bash
php bin/console make:crud Category
php bin/console make:crud Product
```

When asked for a controller name, we answered `Admin\CategoryController` and `Admin\ProductController`, and said no to generated tests. The generated code was then simplified.

### Key files

1. `src/Controller/Admin` holds the three admin controllers
2. `src/Form/ProductType.php`, `CategoryType.php` and `OrderStatusType.php` describe the forms
3. `templates/admin` holds the admin pages

### Key concepts

1. **CRUD** means create, read, update and delete.
2. **`MoneyType`** with `divisor` set to 100 lets the admin type naira while we store kobo.
3. **`EntityType`** shows a dropdown filled from the database.
4. **`EnumType`** shows a dropdown filled from an enum.
5. **`remove()`** followed by `flush()` deletes a record.

A category that still has products cannot be deleted. Changing the status to cancelled does not put stock back.

### Try it yourself

Add a filter to the admin order list that shows only paid orders.

## Phase 10: Polish

### What we built and why

A navigation bar with the cart count, friendly messages and a friendly error page.

### Commands

```bash
php bin/console cache:clear
php bin/console doctrine:fixtures:load
```

### Key files

1. `templates/_navbar.html.twig` is the top menu
2. `templates/_flashes.html.twig` shows flash messages
3. `src/Twig/CartExtension.php` adds the `cart_count()` function
4. `templates/bundles/TwigBundle/Exception/error.html.twig` replaces the default error page
5. `config/services.yaml` also switches on foreign key checks, which SQLite leaves off unless asked

### Key concepts

1. **`is_granted()`** in Twig shows links only to users with a role.
2. **`#[AsTwigFunction]`** turns a PHP method into a Twig function.
3. **`logout_path()`** builds the logout link with its CSRF token.
4. **Environments**: in `dev` you see detailed errors, and in `prod` visitors see your error page.

You can preview the error page while developing at `/_error/404`.

### Try it yourself

Show a "Low stock" label on products with fewer than ten items left.

## Tests

`tests/StoreTest.php` has three functional tests. They check that the home page loads, that a product can be added to the cart, and that a normal user cannot open the admin area.

```bash
php bin/phpunit
```

Key concepts:

1. **`WebTestCase`** lets a test act like a browser.
2. **`submitForm()`** fills in and sends a form by its button text.
3. **`loginUser()`** logs in without using the login page.
4. **`SchemaTool`** builds a fresh test database before each test.

Try it yourself: write a test that checks a visitor is sent to the login page when opening `/checkout`.

## Common errors and how to debug them

### Tools

1. `dump($value);` prints a value and keeps running. Look for it on the page or in the toolbar.
2. `dd($value);` prints a value and stops.
3. In Twig, use `{{ dump(product) }}`.
4. The **Symfony Profiler** is the bar at the bottom of each page in `dev`. Click it to see the route, database queries, logged in user and errors. You can also open `/_profiler`.
5. `php bin/console debug:router` lists every address in the app.
6. `php bin/console debug:container CartService` shows information about a service.
7. `php bin/console doctrine:schema:validate` checks that entities and tables match.

### Errors

**"could not find driver"**
The `pdo_sqlite` extension is off. Switch it on in `php.ini`. Run `php --ini` to find the file.

**"no such table"**
Run `php bin/console doctrine:migrations:migrate`.

**"No route found"**
Check the address with `debug:router`. Also check that the method is correct, for example `POST` and not `GET`.

**"Invalid CSRF token" or you are suddenly sent to the login page after pressing a button**
The page may be old. Reload it and try again. Make sure the form includes the token field.

**A change does not appear**
Run `php bin/console cache:clear`.

**"Access Denied"**
You are logged in without the needed role. Use the admin account for `/admin`.

**`composer install` ends with `cache:clear [KO]`**
This can happen when an old global Composer package gets in the way. Run `php bin/console cache:clear` yourself. If that works, the project is fine.

## Core concepts explained

Each concept in plain English, using the Demo Store as the example.

### 1. MVC and routing

MVC splits an app into three jobs:

1. **Model:** the data and its rules (`src/Entity`)
2. **View:** what the user sees (`templates`)
3. **Controller:** receives the request and returns a response (`src/Controller`)

A **route** connects a URL to a controller method:

```php
#[Route('/product/{slug}', name: 'app_product_show', methods: ['GET'])]
```

For `/product/ceramic-mug`, Symfony matches the route, finds the product with that slug and passes it to the method, which renders a Twig template. If no product matches, the visitor gets a 404 "not found" page.

**Services** hold reusable work, such as `src/Service/UserService.php`. Symfony supplies them to whatever asks for them in its constructor or method. This is **dependency injection**.

### 2. CRUD

Create, read, update and delete. See `src/Controller/Admin/ProductController.php`.

| Action | Typical request | Method |
|---|---|---|
| Create | GET shows the form, POST saves it | `new()` |
| Read | GET | `index()` |
| Update | GET shows the form, POST saves it | `edit()` |
| Delete | POST only | `delete()` |

Delete never uses GET, because visiting a link should not destroy data.

### 3. Entities and Doctrine

An **entity** is a PHP class mapped to a database table. Each object is a row. **Doctrine** translates between the two.

1. A **repository** fetches data
2. The **entity manager** saves and deletes it
3. `persist()` keeps track of a new object
4. `flush()` writes all waiting changes to the database
5. `remove()` marks an object for deletion at the next flush

An object loaded from the database is already tracked, so editing it only needs `flush()`.

### 4. Migrations

A **migration** is a file describing a change to the database structure. After changing an entity, you generate a migration, read it and run it. Everyone then gets the same structure, and the changes are recorded in Git.

### 5. Relationships

1. **One-to-many / many-to-one:** one category has many products, and each product has one category
2. **Many-to-many:** each record on one side can link to many on the other, such as a product in several categories. The database needs a third **join table**, which Doctrine manages. The Demo Store does not use this

The **owning side** is the one Doctrine watches when saving. In one-to-many, it is the "many" side, which holds the foreign key.

### 6. Forms and validation

A **form class** such as `src/Form/ProductType.php` lists the fields and links them to an entity.

1. `handleRequest()` reads the submitted data
2. `isSubmitted()` checks that the form was sent
3. `isValid()` checks rules such as `NotBlank` and `Positive`
4. If all pass, save and redirect. If not, show the form again with errors

Validation must happen on the server, because browser checks can be bypassed. Redirecting after saving stops a page refresh from submitting twice.

### 7. Authentication

This answers **"who are you?"**

1. The **firewall** in `config/packages/security.yaml` handles login and logout
2. The **user provider** looks users up by email
3. Passwords are **hashed**, which is a one-way scramble. At login, the entered password is checked against the hash. The original is never stored

### 8. Authorisation

This answers **"what may you do?"** The Demo Store uses three layers:

1. `access_control` protects every URL starting with `/admin`
2. `#[IsGranted('ROLE_ADMIN')]` protects a controller
3. An **ownership check** stops a customer seeing another customer's order:

```php
if ($order->getUser() !== $this->getUser()) {
    throw $this->createAccessDeniedException();
}
```

A **voter** is a class that holds such a rule in one place, so controllers and templates can ask the same question. Hiding a button is not security. The server must still check.

A **role hierarchy** lets one role include another, such as admin including moderator. The Demo Store does not use voters or a role hierarchy.

### 9. CSRF protection

**Cross-site request forgery** is when another website tricks your logged-in browser into sending a request. The defence is a secret **token** in the form that the other site cannot read. Symfony forms add it automatically when CSRF protection is on. Hand-written forms need it added and then checked with `isCsrfTokenValid()`.

### 10. Pagination

Pagination loads one page of results at a time. In `src/Repository/ProductRepository.php`, `setMaxResults()` sets the page size and `setFirstResult()` skips earlier pages. With 6 per page, page 3 skips 12. The total count gives the number of pages.

### 11. Testing

A **functional test** acts like a browser: it requests a page and checks the result. `tests/StoreTest.php` checks the home page, the cart and that a normal user cannot open the admin area. A **unit test** checks one class on its own. Tests use a separate database so your demo data stays safe.

### 12. Advanced topics

These go beyond the Demo Store.

1. **Image upload:** check the file type and size, give the file a new safe name, and save only that name in the database
2. **Role management:** let admins promote or demote users, and block everyone else
3. **Error handling:** show friendly error pages instead of crashes
4. **Deployment readiness:** production mode, debugging off, secrets kept out of Git and no demo passwords

### Check your understanding

Answer each in your own words before reading the answers.

1. What happens when someone opens a product page?
2. What is the difference between authentication and authorisation?
3. What stops one customer seeing another's order by changing the ID in the URL?
4. What is the difference between `persist()` and `flush()`?
5. Why use migrations instead of editing the database by hand?

Short answers:

1. Request, route, controller, database lookup, template, response
2. Identity compared with permission
3. A check on the server that the order belongs to the logged-in user
4. `persist()` tracks the object. `flush()` writes to the database
5. Database changes become repeatable, shared and recorded
