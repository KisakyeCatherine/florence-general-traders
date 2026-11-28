# Florence General Traders - Retail & Wholesale Website

Website for **Florence General Traders**, built for the course unit **BIT 2103 Internet Technologies & Advanced Website Development** (Mountains of the Moon University).

- **Stack:** PHP 8 (no framework), MySQL/MariaDB via PDO prepared statements, HTML5, CSS3, vanilla JavaScript, Apache (cPanel).
- **Live site:** https://[YOUR-DOMAIN]
- **Student:** [YOUR NAME], [REG NO]

## Features

| Area | What it does |
|---|---|
| Public site | Home, Shop (categories + search), Product pages, Wholesale, About, Blog, Contact |
| Homepage hero | Four database-managed image slides with responsive controls and autoplay |
| Retail + wholesale | Each product has a retail price and an optional wholesale price/minimum quantity; the cart switches to wholesale automatically |
| Checkout | Creates an order in a DB transaction and reduces stock; payments are **test mode** only |
| Wholesale quotes | Form stored in the `quotes` table for staff follow-up |
| Admin panel (`/admin`) | CRUD for products (with image upload), categories, blog posts and hero slides; manage orders, quotes, messages; dashboard |
| Security | Prepared statements, CSRF tokens, output escaping, CSP and security headers, bcrypt passwords, login-attempt limit, TOTP 2FA, session hardening, safe uploads, HTTPS enforcement |
| SEO / performance | Friendly URLs, unique titles/descriptions, canonical tags, Open Graph, JSON-LD, `sitemap.xml`, `robots.txt`, gzip + browser caching, lazy-loaded images |

## Project structure

```
index.php, shop.php, product.php, cart.php, checkout.php, wholesale.php, blog.php, post.php, about.php, contact.php
admin/            admin panel (login, dashboard, CRUD, hero slider, orders, quotes, messages, 2FA)
includes/         db.php (PDO), functions.php (security + helpers), header/footer, totp.php
assets/           css, js, images
database/         schema.sql (tables + starter data)
docs/             documentation pack and deployment guide
uploads/          product and hero slider photos (not committed)
```

## Local setup (XAMPP / WAMP)

1. Copy the folder to `htdocs/florence-general-traders`.
2. Create a database `florence_traders` and import `database/schema.sql`.
3. Copy `config.local.php.sample` to `config.local.php`.
4. Open `http://localhost/florence-general-traders/admin/setup.php` and create the first administrator (not "admin"; 12+ character password).
5. Log in at `/admin/login.php`.

## Deploying to cPanel

See `docs/Deployment_and_Evidence_Guide.md`.

## Database overview

`categories` 1→N `products` · `orders` 1→N `order_items` N→1 `products` · `hero_slides` · `quotes` · `messages` · `posts` · `users` · `login_attempts`

## Security notes

- Never commit `config.local.php` (it is in `.gitignore`).
- Delete `admin/setup.php` after creating the administrator.
- Sample product data in `schema.sql` must be replaced with the client's real stock.

## Licence / ownership

Built for the client under a signed agreement; ownership transfers to the client after full payment.
