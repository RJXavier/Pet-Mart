# PetSmart

A pet adoption and pet supplies store written in plain PHP. Customers can browse
and adopt pets, shop for food, treats, toys and accessories, check out with cash
on delivery, track their orders and leave reviews. Staff use the admin panel to
manage the catalogue, process orders and review adoption requests.

![PetSmart home page](docs/screenshots/home.png)

## Screenshots

### Storefront

| Store | Pet adoption (dark mode) |
| --- | --- |
| ![Store landing page with banner, pets and categories](docs/screenshots/store.png) | ![Pet listing in dark mode](docs/screenshots/pets-dark.png) |
| **Product page** | **Cart** |
| ![Product detail page](docs/screenshots/product.png) | ![Shopping cart with order summary](docs/screenshots/cart.png) |
| **Sign in / sign up** | **My account** |
| ![Sliding sign-in and sign-up panels](docs/screenshots/sign-in.png) | ![Customer order history](docs/screenshots/account.png) |

**Mobile**

![Home, store and pets pages on a phone](docs/screenshots/mobile.png)

### Admin panel

![Admin dashboard with revenue chart, best sellers and recent orders](docs/screenshots/admin-dashboard.png)

| Products | Adoption requests |
| --- | --- |
| ![Product management table](docs/screenshots/admin-products.png) | ![Adoption request review](docs/screenshots/admin-adoptions.png) |

## Features

**Storefront (`/user`)**
- Home page with live stats, featured pets and products
- Pet listing with species/size filters and search, plus pet detail pages with an adoption request form
- Store landing page, product catalogue with categories, search, sorting and pagination
- Product pages with stock levels and related products
- Session cart, checkout (cash on delivery, free delivery threshold), order confirmation and tracking, order cancellation while pending
- Account area: order history, adoption requests (withdraw while pending), profile, password change, account deletion
- Sign in / sign up with the original sliding panel design; secure password reset by email link
- Reviews (moderated), contact form, About page
- Dark / light mode that remembers your choice, responsive layout with the slide-out mobile menu

**Admin (`/admin`)**
- Dashboard with revenue and order totals, a 14-day revenue chart, best sellers, low-stock alerts, recent orders and pending adoptions
- Products (with image upload, discount price, stock, featured/hidden), categories
- Pets (with photo upload and status), adoption requests (approving one marks the pet adopted and declines the other requests)
- Orders with status workflow (cancelling restocks items), customers (edit, send reset link, delete), reviews moderation, contact messages
- Multiple admin accounts, password change

**Security**
- All queries use PDO prepared statements
- Passwords hashed with `password_hash()` (bcrypt), so plaintext passwords are never stored or shown
- CSRF tokens on every form; sign-out is a POST
- Output escaping everywhere, hardened session cookies, session ID regeneration on login
- Login, reset and contact rate limiting
- Password reset tokens are random, stored hashed, single use and expire after 1 hour, and the response never reveals whether an email exists
- Upload validation (real image check, 3 MB limit, random file names), with script execution disabled in `/uploads`
- `includes/`, `database/`, `storage/` and `config.php` are blocked from the web

## Requirements

- PHP 7.4 or newer (8.x recommended) with `pdo_mysql` or `pdo_sqlite`, `mbstring` and `fileinfo`
- MySQL 5.7+ / MariaDB 10.3+ (e.g. XAMPP), **or** SQLite for quick local testing

## Setup with XAMPP (MySQL)

1. Copy this folder into `C:\xampp\htdocs\` (any folder name works, e.g. `PetSmart`).
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Create the database. Pick one of these:
   - **Command line:** `C:\xampp\php\php.exe database\install.php`
   - **phpMyAdmin:** open the *Import* tab and import `database/schema.mysql.sql`, then `database/seed.sql` (demo content).
4. Open `http://localhost/PetSmart/`.
5. Open `http://localhost/PetSmart/admin/` and create the first admin account. This page only works from the server itself. You can also run:
   `php database/create-admin.php admin "Your Name"`

Database credentials live in `config.php`. The defaults match XAMPP: `root` with no password, database `pet_smart`.

## Quick start with SQLite (no MySQL needed)

```bash
# in config.php set 'driver' => 'sqlite'
php database/install.php
php -S localhost:8000 router.php
```

Then open http://localhost:8000.

## Configuration (`config.php`)

| Key | Purpose |
| --- | --- |
| `app.url` | Leave empty to auto-detect; set it if the site lives behind a proxy or alias |
| `app.debug` | Shows detailed errors and a dev-only reset link when mail is logged. **Set to `false` in production.** |
| `app.currency`, `app.delivery_fee`, `app.free_delivery_over` | Store pricing |
| `db.*` | Database driver and credentials |
| `mail.driver` | `log` writes emails to `storage/logs/mail.log`; `mail` uses PHP's `mail()` |

## Project layout

```
admin/       admin panel pages (+ inc/ layout, assets/ Bootstrap template)
user/        storefront pages (+ partials/, css/, js/, images/)
includes/    bootstrap, database, auth, cart, mail and upload helpers
database/    schema (MySQL + SQLite), demo seed, installer, create-admin
storage/     logs and the SQLite database (not web-accessible)
uploads/     product, pet and category images uploaded by admins
docs/        README screenshots
```

## Reinstalling

`php database/install.php --fresh` **drops every PetSmart table** and recreates them with demo content.
