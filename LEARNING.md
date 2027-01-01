# Learning Guide

> **Teaching example.** This shop was built with AI assistance (Claude is credited as co-author in the Git history). Use it to learn from. Do not submit it, or parts of it, as coursework.

The guide has four parts:

1. **How this shop works:** the phases below, from setup to brand
2. **Core concepts explained:** the ideas in plain English
3. **Workbook: build your own marketplace:** what to work out at each stage, following the assessment brief, with no ready-made code
4. **Demo practice:** questions to answer about your own code

This guide explains how the store was built, one phase at a time. Phases 1 to 10 each have their own git commit, phases 11 to 13 share one, and phase 14 has its own. Run `git log` and then `git show` with a commit's code to see exactly what changed.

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
5. A `Review` belongs to one `Product` and one `User`, its author.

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

Three users, four categories, twelve products and three reviews, so the store is not empty when you first open it.

### Commands

```bash
php bin/console doctrine:fixtures:load
```

This command deletes the current data before loading the demo data.

### Key files

1. `src/DataFixtures/AppFixtures.php` creates the demo records
2. `src/Service/SlugService.php` turns a name into a unique URL friendly word, and the admin area uses it later

Product pictures are photos in `public/images/products`, so they work without the internet. They came from StockSnap under the CC0 licence, which lets anyone use them. The shop still names each photographer on its Photo credits page (`/photo-credits`). Always check the licence before you use someone's photo, and keep a link to where you found it.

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
2. `src/Controller/SecurityController.php` shows the account page with the Log in tab open
3. `src/Controller/RegistrationController.php` handles sign up, and shows the same page with the Sign up tab open
4. `src/Form/RegistrationType.php` describes the sign up form
5. `src/Service/UserService.php` hashes the password and saves the user
6. `templates/security/account.html.twig` is the page, with both forms in tabs

### Key concepts

1. **Firewall** is the part of Symfony Security that works out who the current user is.
2. **`handleRequest()`** reads the submitted data into the form.
3. **`isSubmitted()` and `isValid()`** check that the form was sent and that all validation rules passed.
4. **CSRF token** is a secret value in a form. It stops other websites from sending forms in your name.
5. **`Security::login()`** logs a user in from PHP code, which we use right after sign up.
6. **`access_control`** blocks whole URL areas by role.

### Try it yourself

Add a "phone number" field to the user and to the sign up form, with a validation rule.

## Phase 5: Product catalog

### What we built and why

The Products page lists products, with category buttons and page numbers. (It began as the home page. Phase 14 moved it to `/products`.) Each product has its own page with a readable address such as `/product/learning-php`.

### Commands

```bash
php bin/console cache:clear
php bin/console debug:router
```

### Key files

1. `src/Controller/ProductController.php` reads the category and page number from the URL, and also shows one product
2. `src/Controller/HomeController.php` shows the home page with the newest products
3. `src/Repository/ProductRepository.php` builds the database query
4. `src/Twig/MoneyExtension.php` adds the `money` filter that formats kobo as naira
5. `templates/product/index.html.twig` and `templates/product/show.html.twig` are the pages

### Key concepts

1. **`QueryBuilder`** builds a database query step by step in PHP.
2. **`setParameter()`** passes values into a query safely and prevents SQL injection.
3. **`Paginator`** returns one page of results and can still count all of them.
4. **`#[MapEntity]`** loads an entity from a value in the URL, and shows a 404 page if there is none.
5. **Twig `extends` and `block`** let pages share one layout.

### Try it yourself

Add a "Sort by price" link to the product list.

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

## Phase 11: Reviews and ownership

### What we built and why

A logged in customer can review a product once. They can edit and delete their own review. The admin can delete any review, but cannot rewrite someone's words. This is the clearest example in the shop of letting people change only what belongs to them.

### Commands

```bash
php bin/console make:entity Review
php bin/console make:voter ReviewVoter
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

The files here were written by hand, but these commands create similar starting points.

### Key files

1. `src/Entity/Review.php` links a product and an author, and allows one review per person per product
2. `src/Security/Voter/ReviewVoter.php` decides who may edit or delete a review
3. `src/Controller/ReviewController.php` handles edit and delete
4. `src/Controller/ProductController.php` shows the reviews and accepts a new one
5. `tests/ReviewTest.php` tries to break the rules

### Key concepts

1. **Voter** is a class that answers one question: may this user do this to this object? `supports()` says which questions it handles. `voteOnAttribute()` answers yes or no.
2. **`#[IsGranted('REVIEW_EDIT', subject: 'review')]`** asks the voter before the controller method runs.
3. **`is_granted('REVIEW_EDIT', review)`** in Twig asks the same voter, so the page shows a button only to someone who may use it.
4. **Setting the author on the server.** The controller passes the logged in user to `new Review()`. The form has no author field, so nobody can post as someone else.
5. **Two layers of uniqueness.** `#[UniqueEntity]` gives a friendly message. The unique index in the database is the real guarantee.

### How a blocked edit flows

1. Tolu types the address of Ada's review, `/review/1/edit`
2. Symfony loads the review and asks the voter for `REVIEW_EDIT`
3. The voter compares the author's id with Tolu's id, and says no
4. Symfony returns 403, and the controller method never runs

### Try it yourself

Only let customers review a product they have bought. Decide where that rule belongs: the controller, a service or the voter.

## Phase 12: Search and page numbers

### What we built and why

A search box, and page numbers on the admin product list and both order lists. Lists that grow should never load every row.

### Key files

1. `src/Repository/ProductRepository.php` adds the search to the query
2. `src/Repository/OrderRepository.php` returns one page of orders
3. `templates/_pagination.html.twig` draws the page numbers for every list

### Key concepts

1. **`LIKE` with `setParameter()`** searches text safely. What the visitor types is never joined into the query itself.
2. **GET for searching.** The search is in the address, so it can be bookmarked and shared. Use POST only when something changes.
3. **The N+1 problem.** Showing a category name for ten products could run one query for the list and ten more for the names. `addSelect('c')` with `join()` fetches everything in one go. Compare the query count in the Symfony Profiler with and without it.
4. **Keeping the filters.** The page links carry the search and category along, or page 2 would forget them.

### Try it yourself

Add "Previous" and "Next" links to `_pagination.html.twig`.

## Phase 13: Brand and styling

### What we built and why

The made-up brand, Ojalane, takes its name from "ọjà", the Yoruba word for market. The pattern comes from adire, a Yoruba indigo-dyed cloth, and the colours from a market stall: greens, parchment and brick red. They started from this [palette on coolors.co](https://coolors.co/palette/386641-6a994e-a7c957-f2e8cf-bc4749).

### Key files

1. `public/css/app.css` holds the colours and the few custom styles
2. `templates/_head.html.twig`, `_navbar.html.twig` and `_footer.html.twig` are shared by the pages
3. `templates/_order_status.html.twig` draws an order status the same way everywhere
4. `public/images` holds the pattern drawing and the product photos

### Key concepts

1. **CSS variables** such as `--brand` name a colour once, by its job and not its shade. The shop was first indigo. Changing it to green meant editing the values at the top of `app.css`, plus the drawings, which hold their own colours.
2. **Contrast.** A pretty palette is not automatically readable. Lime on white is too faint for text, so lime is only used behind dark text or as decoration.
3. **Customise, do not fight.** Bootstrap buttons read their colours from variables, so we set those instead of overriding many rules.
4. **Partials** keep repeated HTML in one file.
5. **Accessibility basics:** every field has a label, keyboard focus is visible, there is a "Skip to content" link, and status is written in words as well as colour.
6. **Small screens first to check.** Wide tables scroll inside `.table-responsive` so the page itself does not.

### Try it yourself

Design your own brand. Pick a subject, two colours and one typeface, then change the variables at the top of `app.css`.

## Phase 14: Design improvements

### What we built and why

We looked at every page on a wide and a narrow screen, wrote down the problems, and fixed the most important first.

| Problem | Fix |
|---|---|
| On a phone, opening the menu pushed the page down | The menu now drops over the page |
| No main menu | Home, Products, Categories, About and Contact |
| Cart and account were hidden in the phone menu | Icons that are always visible |
| Log in and Sign up were two separate pages | One account page with tabs |
| Product pages said very little | Features, buying information and related products |
| The footer was one block of text | Columns of links |

### Commands

```bash
php bin/console make:entity ContactMessage
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Key files

1. `templates/_navbar.html.twig` and `templates/_footer.html.twig` are the menu and footer
2. `public/js/app.js` closes the phone menu when you press Escape or click elsewhere
3. `templates/product/_card.html.twig` is the product card, used on three pages
4. `src/Twig/CategoryExtension.php` gives the menu and footer the list of categories
5. `src/Controller/PageController.php` shows About and Contact, and saves contact messages
6. `src/Controller/Admin/MessageController.php` lets the admin read them

### Key concepts

1. **Overlay, not push.** With `position: absolute`, the open menu no longer takes up space in the page, so nothing below it moves.
2. **One template, two routes.** `/login` and `/register` both show the account page and only the open tab differs. If sign up fails, the visitor returns to the Sign up tab with the errors showing.
3. **Working without JavaScript.** Each tab is a real link, so it still works if the script does not load.
4. **Icons support words.** An icon next to text has `aria-hidden="true"`, so screen readers skip it. An icon alone needs an `aria-label`, such as "Add Ceramic Mug to cart".
5. **Remembering a result.** `CategoryExtension` keeps the categories after the first query, so the menu and footer do not ask the database twice.
6. **Escaping.** Twig turns `<b>` in a visitor's message into harmless text. That stops someone running a script in the admin's browser. A test checks it.
7. **Honest placeholders.** Footer items without a page are plain text, not links that go nowhere.

### Try it yourself

Write a Delivery page and turn its footer placeholder into a real link.

## Tests

There are 24 functional tests. They share `tests/StoreTestCase.php`, which builds a fresh test database before each test.

1. `tests/StoreTest.php` covers the home page, search, sign up, cart, a full purchase and the admin area
2. `tests/ReviewTest.php` covers posting, editing and deleting reviews, including attempts that must fail
3. `tests/PagesTest.php` covers the account tabs, product features, contact messages, category icons, photo credits and footer links

```bash
php bin/phpunit
```

Key concepts:

1. **`WebTestCase`** lets a test act like a browser.
2. **`submitForm()`** fills in and sends a form by its button text.
3. **`loginUser()`** logs in without using the login page.
4. **`SchemaTool`** builds the tables in the test database.
5. **Test the "no" as well as the "yes".** The most useful tests here check that someone is blocked. One of them copies a valid CSRF token from the attacker's own page first. Without that, the request would fail for the wrong reason and the ownership rule would never be tested.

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

Each concept in plain English, using Ojalane as the example.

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
2. **Many-to-many:** each record on one side can link to many on the other, such as a product in several categories. The database needs a third **join table**, which Doctrine manages. Ojalane does not use this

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

This answers **"what may you do?"** Ojalane uses three layers:

1. `access_control` protects every URL starting with `/admin`
2. `#[IsGranted('ROLE_ADMIN')]` protects a controller
3. An **ownership check** in the controller stops a customer seeing another customer's order:

```php
if ($order->getUser() !== $this->getUser()) {
    throw $this->createAccessDeniedException();
}
```

A **voter** is a class that holds such a rule in one place, so controllers and templates can ask the same question. Reviews use one: see `src/Security/Voter/ReviewVoter.php` and Phase 11. Hiding a button is not security. The server must still check.

A **role hierarchy** lets one role include another, such as admin including moderator. Ojalane does not use one.

### 9. CSRF protection

**Cross-site request forgery** is when another website tricks your logged-in browser into sending a request. The defence is a secret **token** in the form that the other site cannot read. Symfony forms add it automatically when CSRF protection is on. Hand-written forms need it added and then checked with `isCsrfTokenValid()`.

### 10. Pagination

Pagination loads one page of results at a time. In `src/Repository/ProductRepository.php`, `setMaxResults()` sets the page size and `setFirstResult()` skips earlier pages. With 6 per page, page 3 skips 12. The total count gives the number of pages.

### 11. Testing

A **functional test** acts like a browser: it requests a page and checks the result. `tests/StoreTest.php` checks things such as buying a product and that a normal user cannot open the admin area. A **unit test** checks one class on its own. Tests use a separate database so your demo data stays safe.

### 12. Advanced topics

These go beyond Ojalane.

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

## Workbook: build your own marketplace

This part follows the Advanced Software Development brief (Assignment 2). The brief asks for a marketplace where users post **adverts**. That is a different application from this shop: there is no cart or payment, and ordinary users, not an admin, create the listings.

**Read this first.** The brief does not allow AI tools to generate code for the project or content for the report. It gives no marks for anything you cannot explain in the demo. So this workbook gives you questions to settle, things to read and checks to run, and no code. If you are unsure whether you may use this material, ask the module leader.

For every stage: read the linked page, decide, write the code, run the checks, commit, then write two or three sentences on what you chose and why. Those notes will help you write your report.

| Stage | What it adds | Mark band in the brief |
|---|---|---|
| 1 to 4 | Accounts, adverts, ownership | 50-59 |
| 5 | Categories | 60-69 |
| 6 and 7 | Roles, images and other advanced features | 70-79 |
| 8 | Interface | 80-89 |
| 9 | Tests, documentation, readiness | 90-100 |

Each band needs everything in the bands below it, so finish a stage before you start the next. The bands are indicative.

### Stage 1: Plan and set up

Read: [Installing Symfony](https://symfony.com/doc/current/setup.html), and Part 6 of `SETUP_GUIDE.md`.

1. Draw your entities as boxes on paper, with lines for how they connect.
2. List every page. Next to each, write who may open it: anyone, a logged in user, the owner, a moderator or an admin.

Check: your empty project runs, and your first commit is made.

### Stage 2: Accounts

Read: [Security](https://symfony.com/doc/current/security.html) and [Forms](https://symfony.com/doc/current/forms.html).

Decide:

1. What identifies a user when they log in?
2. What will other people see next to an advert? Think about privacy before you show an email address.
3. What makes a password acceptable?

Check: you can sign up, log out and log in. A second sign up with the same email gets a clear message. The password in the database is not readable.

### Stage 3: Adverts that anyone can browse

Read: [Doctrine](https://symfony.com/doc/current/doctrine.html), [Associations](https://symfony.com/doc/current/doctrine/associations.html) and [Pagination](https://www.doctrine-project.org/projects/doctrine-orm/en/current/tutorials/pagination.html).

The brief requires a title, a description and the user who created the advert. Price and location are for higher marks.

Decide:

1. What kind of relationship joins an advert to its creator, and which side holds the foreign key?
2. How will you store a price, and why not as a decimal number?
3. What should happen to a person's adverts if their account is deleted?
4. In what order should adverts appear, and how many on a page?

Check: log out and browse. The list has pages, and clicking a title opens the full advert. An advert that does not exist gives a 404 page.

### Stage 4: Create, edit and delete your own adverts

Read: [Voters](https://symfony.com/doc/current/security/voters.html), [Validation](https://symfony.com/doc/current/validation.html) and [CSRF protection](https://symfony.com/doc/current/security/csrf.html).

This is the most important stage. Without proper protection here, the brief places a project in the 40-49 band even if every feature works.

Decide:

1. Where is the creator set, and could a user change it by editing the form in their browser?
2. Where does the "is this mine?" rule live, so you write it only once?
3. Why must deleting use POST?

Check, using two accounts:

1. As the second user, type the edit address of the first user's advert. You should be refused.
2. Log out and try the same address. You should be sent to log in.
3. The edit and delete buttons appear only for the owner.
4. Submit an empty form. You should see messages, not a crash.

### Stage 5: Categories

Read: the many-to-many section of [Associations](https://symfony.com/doc/current/doctrine/associations.html).

The 60-69 band asks for management of advert categories, or comparable many-to-many relationships.

Decide:

1. Can an advert be in several categories? How does that change the database?
2. Which side is the owning side, and what goes wrong if you only update the other one?
3. Who may manage categories, and what happens when one that is in use gets deleted?

Check: put one advert in two categories, then look in the join table and explain each row.

### Stage 6: Moderators and admins

Read: the roles and role hierarchy sections of [Security](https://symfony.com/doc/current/security.html).

The brief suggests that moderators can edit and delete anyone's adverts, and that admins can promote and demote moderators and delete accounts.

Decide:

1. Should an admin be able to do everything a moderator can? How do you express that once?
2. How does your Stage 4 rule grow without being copied?
3. Could an admin delete or demote themselves and lock everyone out?

Check: make a table with a row for each action and a column for each kind of user. Try every cell.

### Stage 7: Something advanced

Read: [Uploading files](https://symfony.com/doc/current/controller/upload_file.html).

The brief suggests image upload, location data, reviews or messaging. One finished feature you understand is better than three half-built ones.

For images, decide:

1. Which file types and sizes do you accept, and where is that checked?
2. Why should you not keep the name the user gave the file?
3. What happens to the file when the advert is deleted or the picture is replaced?

Check: upload a text file renamed to `.jpg`, and a file that is too large. Both should give a clear message.

### Stage 8: Interface

1. Ask someone who has never seen it to post an advert without help. Write down where they hesitate.
2. Use it on a phone-sized screen, and with only the keyboard.
3. Look at every empty list and every error. Does each one say what to do next?
4. Check that people only see buttons they can use.

### Stage 9: Testing, documentation and readiness

Read: [Testing](https://symfony.com/doc/current/testing.html) and [Deployment](https://symfony.com/doc/current/deployment.html).

1. Turn your Stage 6 table into automated tests. Start with the actions that must be refused.
2. Write comments where the reason for some code is not obvious.
3. Run it with `APP_ENV=prod` and check that visitors see a friendly error page.
4. Set the project up again in a new folder using only your own instructions.

### The report

The brief asks for up to 5,000 words, with APA 7 references, on how you developed the application and the tools you used. It asks for the "why" and "how" of your own project, not general descriptions. It also asks which more advanced tools could help in professional environments. Write it yourself, from your own notes and commit history.

Your notes should let you answer these:

1. Which tool or package saved you the most time, and what would you have done without it?
2. What went wrong, how did you find the cause, and what did you change?
3. Which decision would you make differently now?
4. What would a professional team add to your process, and what problem would it solve?

## Demo practice

Ask a friend to pick questions at random. Answer each one with **your own** code open, and show the exact line.

**Finding your way around**

1. Show me what happens, file by file, when I open an advert.
2. Where is the address of this page defined?
3. Where would you change the number of adverts on a page?

**Data**

4. Explain the relationship between adverts and users. Where is the foreign key?
5. What is in this migration, and how would you undo it?
6. How many database queries does the list page run? Show me.

**Security**

7. I am logged in as someone else and I know your advert's address. What stops me editing it?
8. I removed the hidden token from the form. What happens, and why?
9. How are passwords stored?
10. What stops someone putting a script in an advert description?
11. If you hide the delete button, is the advert safe?

**Judgement**

12. Why did you choose this approach, and what else did you consider?
13. Show me a test that would fail if your ownership rule were removed. Remove the rule and run it.
14. What would you fix first with one more week?

If you cannot answer one, go back to that stage, change the code, and watch what breaks.
