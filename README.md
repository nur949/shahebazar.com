<p align="center">
  <img src="public/uploads/brand/logo-full-en.png" alt="Shahe Bazar" width="560">
</p>

<h3 align="center">Royal Choice. Everyday Value.</h3>

<p align="center">
  Online grocery and daily needs store for Bangladesh: groceries, fresh fish and meat,<br>
  baby care, beauty, gadgets and home essentials, delivered with cash on delivery.
</p>

<p align="center">
  <a href="https://shahebazar.com"><b>shahebazar.com</b></a>
  &nbsp;&middot;&nbsp;
  <a href="https://www.facebook.com/shahebazar">Facebook</a>
  &nbsp;&middot;&nbsp;
  <a href="https://www.linkedin.com/company/shahe-bazar">LinkedIn</a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3">
  <img src="https://img.shields.io/badge/MySQL-utf8mb4-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Alpine.js-CSP_build-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white" alt="Alpine.js">
  <img src="https://img.shields.io/badge/Admin-Tabler-206BC4?style=flat-square" alt="Tabler admin">
</p>

---

## Screenshots

<p align="center">
  <img src="docs/screenshots/home-desktop.jpg" alt="Home page" width="100%">
</p>

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/category-desktop.jpg" alt="Category page"></td>
    <td width="50%"><img src="docs/screenshots/product-desktop.jpg" alt="Product page"></td>
  </tr>
  <tr>
    <td align="center"><sub>Category with sub-category filters and sorting</sub></td>
    <td align="center"><sub>Product with size options, delivery estimate and payment methods</sub></td>
  </tr>
</table>

<table>
  <tr>
    <td width="50%" align="center"><img src="docs/screenshots/home-mobile.jpg" alt="Home on mobile" width="300"></td>
    <td width="50%" align="center"><img src="docs/screenshots/product-mobile.jpg" alt="Product on mobile" width="300"></td>
  </tr>
  <tr>
    <td align="center"><sub>Mobile home with bottom navigation</sub></td>
    <td align="center"><sub>Mobile product page</sub></td>
  </tr>
</table>

---

## What it does

### Storefront

| Area | Details |
|---|---|
| Catalogue | Categories with one level of sub-categories, brands, size or weight variants (`label\|price\|offer price`), colours, hot deals with countdown, new and best sellers |
| Shopping | AJAX cart and drawer, quick view, wishlist, coupons, buy-more discounts, restock alerts, product reviews |
| Checkout | Cash on delivery, manual bKash and Nagad with sender number and TrxID, inside or outside Dhaka delivery charge, order tracking |
| Wholesale | Separate wholesale price list with minimum quantity |
| Landing pages | Single-product landing pages with their own order form |
| Accounts | Customer sign up by mobile number, order history, returns and exchanges |
| Content | CMS pages, FAQ, store locations, contact form, newsletter, sitemap, Bangla rendering with a Hind Siliguri fallback |

### Admin panel

| Area | Details |
|---|---|
| Orders | Status flow with stock sync, call center assignment, incomplete order recovery, printable A4 invoice with MRP, line discount and totals |
| Couriers | Steadfast, Pathao and Carrybee booking from the order page, bulk Steadfast booking |
| Mail | Company mailboxes (sales, info, and more) read and sent over IMAP and SMTP: folders, search, reply, forward, attachments, sanitized HTML in a sandboxed frame |
| Catalogue and content | Generic CRUD driven by `config/admin.php`, hero slides, promo banners, testimonials, pages |
| Settings | Every heading and section editable from `config/settings.php` tabs, secret fields never echoed back |
| Team | Users, roles and per-section permissions, IP and device blocking, reports |

---

## Tech stack

- **Backend:** Laravel 13, PHP 8.3, MySQL (utf8mb4), timezone `Asia/Dhaka`
- **Storefront:** Blade, hand-written CSS in `public/assets/site/site.css`, Alpine.js CSP build in `public/assets/site/ui.js`, no build step
- **Admin:** Tabler, Quill editor, `public/assets/admin`
- **Mail:** PHP `imap` extension plus Laravel SMTP mailer (no extra package)
- **Security:** strict CSP with per-request nonces, Symfony HTML sanitizer for rich text and received mail, rate-limited auth and forms, private uploads, encrypted secrets at rest

---

## Run locally

```bash
git clone https://github.com/nur949/shahebazar.com.git
cd shahebazar.com

composer install
cp .env.example .env
php artisan key:generate
```

Set your database in `.env` (MySQL, utf8mb4) and pick an admin password:

```dotenv
DB_DATABASE=shahibazaar
DB_USERNAME=root
DB_PASSWORD=
SEED_ADMIN_PASSWORD=choose-a-strong-password
```

Then build the demo store and start it:

```bash
php artisan migrate --seed
php artisan serve --port=8030
```

| URL | What |
|---|---|
| `http://127.0.0.1:8030` | Storefront |
| `http://127.0.0.1:8030/admin` | Admin, `admin@shahibazaar.com` with your `SEED_ADMIN_PASSWORD` |

> The Mail section needs the PHP `imap` extension and real mailboxes on the server. Locally, run its tests with
> `php -d extension=imap artisan test --filter=AdminMailTest`.

---

## Project layout

```
app/
  Http/Controllers/          Storefront: Shop, Cart, Checkout, Page, Account, Wholesale, Landing
  Http/Controllers/Admin/    Orders, couriers, mail, settings, users and the generic ResourceController
  Support/                   Cart, Courier/*, MailboxClient, Sanitizer, Uploader, helpers
config/
  admin.php                  Admin resources: fields, columns, filters
  settings.php               Settings tabs shown in the admin
public/assets/
  site/                      Storefront CSS and Alpine components
  admin/                     Admin CSS and JS
resources/views/
  site/                      Storefront pages and lazy home sections
  admin/                     Admin screens, invoice, mail
database/seeders/            Demo catalogue, pages and settings
docs/screenshots/            Images used in this README
```

---

## Deployment notes

- Production runs with `APP_DEBUG=false`, config, route and view caches, and OPcache.
- After uploading changed files, clear `bootstrap/cache/{routes,config}*.php`, then run `config:cache`, `route:cache`, `view:clear` and `view:cache`.
- `.env`, the database, sessions and logs are never committed. Mailbox and courier credentials live in the database, encrypted with `APP_KEY`, so keep the same key when moving servers.

---

<p align="center">
  <sub>Developed by <a href="https://faraitltd.com">Fara IT Fusion Ltd.</a></sub>
</p>
