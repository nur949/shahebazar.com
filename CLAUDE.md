# Shahi Bazaar storefront

Laravel 13 (PHP 8.3, `C:\php83\php.exe`) multi-category e-commerce site for Bangladesh (groceries, gadgets, fish and meat, beauty, baby care and more). Built from the E&E World base. Design brief: like ghorerbazar.com, but more premium and not "AI looking".
Client resources: `C:\Users\nurja\OneDrive\Desktop\Shahi Bazaar` (logos, category list, Gadget sub-categories).

## Run locally
- MySQL via XAMPP, database `shahibazaar` (root, no password).
- `php artisan migrate:fresh --seed` then `php artisan serve --port=8030`.
- Admin: `/admin`, `admin@shahibazaar.com`, password from `SEED_ADMIN_PASSWORD` in `.env` (random when unset).

## Structure
- Storefront: `ShopController` (home, shop, category pages at `/collections/{slug}`, product, quick view, search suggest), `CartController` (session cart, coupon), `CheckoutController` (COD, manual bKash and Nagad with sender number + TrxID, order complete, track order), `PageController` (CMS pages, contact, FAQ, newsletter, sitemap, `/photo-credits`).
- Categories have one level of sub-categories (`categories.parent_id`). Products have `category_id` + `subcategory_id` (saving a sub-category sets its parent). `Product::scopeInCategory()` handles both levels.
- Products: `variants` list lines `label|price|offer price` (weight/size options, first one sets the card price and `unit`), optional `colors`, `brand`, `unit`, flags `is_hot` (hot deals row), `is_featured` (Shahi picks), `is_new`.
- Cart: `app/Support/Cart.php`, lines keyed `productId|colour|variant`, prices read live per variant. Cards add the first size directly; colours need the quick view.
- Orders: `Order::changeStatus()` keeps stock in sync. Couriers: `app/Support/Courier/Steadfast.php` (packzy API) and `Pathao.php` (Aladdin API, cached token, city/zone/area lists). Booking from the admin order page (`Admin\OrderController::sendCourier`, `refreshCourier`), bulk Steadfast from the order list. Credentials in Settings > Courier (secret fields never echo back, admins only).
- Hero and promo banners are IMAGE ONLY (client request): finished artwork with its own text, no HTML overlay. Layout copies ghorerbazar.com: wide slider 1600x640 (5:2, phone version 900x500) + ONE tall side banner 800x656 (first active `hero` banner; hidden on phones), then a centered "Featured Categories" one-row carousel, plus a floating cart widget on the right edge. Mid/shop banners 1600x560. Demo artwork in `uploads/seed/banners/hero-*.jpg`, `mid-*.jpg` was rendered from an HTML template with headless Chrome.
- Home sections: hero slider (`sliders`) + promo tiles (`banners`, positions hero/middle/shop), promise strip, category tiles, hot deals with countdown, Shahi picks, a product row for every category with "show on home", brand story band (festival art from the logo file), new/best, reviews, newsletter.
- Admin (Tabler, green theme): generic CRUD from `config/admin.php`; `belongs` fields support `scope` (`[col, null]`, `[col, '!null']`) and `group_by`. Settings tabs from `config/settings.php` (includes `secret` field type).
- AJAX/Alpine layer (ui.js): every cart response carries `count/total/lines/line_totals/summary` (`CartController::state()`); `syncCart()` fires `ee:sync`, which header, floating cart, product cards (`cardCart`: Add turns into a live - qty + stepper), cart page (`cartPage`) and drawer all follow. Home: hero, featured categories and New Arrivals render server side; every other section is a `lazySection` placeholder that loads `home/section/{key}` (views in `site/home/`) when it nears the viewport. Category rows: `catRow` tabs load `products/row/{slug}`. Product page: related row lazy (`product/{slug}/related`), `shipEstimate`, reviews "show more". Shop: infinite scroll via `[data-more-sentinel]`. Checkout: `couponBox` applies/removes promo codes with `cart/coupon` JSON. Loaders: first-visit splash (logo, sessionStorage `sb_splash`), top `nav-progress` bar on link clicks, brand loader `loaderHTML()` / `site.partials.loader` (`uploads/brand/logo-mark.png`).
- Alpine CSP gotcha: declare every component property in the data object (an undeclared `key` property stayed undefined), and only call method names from templates (no arguments).
- Demo product copy: `database/seeders/data/copy.php` (plain shop-style text per category).
- Frontend: `public/assets/site/site.css` + `ui.js` (Alpine CSP build, no build step; same rules as E&E: plain property names in templates, `this.$root` in methods). Fonts: Fraunces (headings), Manrope (body), Hind Siliguri (Bangla fallback).
- Brand assets: `public/uploads/brand/logo-en.png`, `logo-bn.png`, `festival.jpg` (cropped from the client files).
- Demo photos: `public/uploads/seed/{products,categories,banners}`, fetched by `database/seeders/fetch-images.php` (WordPress Photo Directory, CC0) and `fetch-commons.php` (Wikimedia Commons; CC BY/BY-SA credits go to `uploads/seed/credits.json`, shown on `/photo-credits`). Replace with the client's real product photos; delete the credits entries (or the whole seed folder) when replaced.
- Catalogue seed data: `database/seeders/data/catalog.php` (24 categories, sub-categories, ~96 products).

## Live
- https://shahe.marketleadbd.com (cPanel `shahemarketlead`, no SSH). App in `~/shahe`, web root `public_html` with a custom `index.php` using `$app->usePublicPath(__DIR__)`. DB `shahemarketlead_shop`.
- Update: upload changed files over WebDAV (port 2078), then a one-time PHP runner in public_html: `opcache_reset()` (OPcache is on, revalidate 60s), delete `bootstrap/cache/{routes,config}*.php`, run `config:cache`, `route:cache`, `view:clear`, `view:cache`, then delete the runner.

## Mail (admin > Mail)
- `App\Support\MailboxClient` reads over PHP's `imap` extension and sends over SMTP, both on loopback (`127.0.0.1:993` / `:465`, certificate check off because the default cert names the host provider). No package. PHP 8.4 removes `imap` from core, so install the PECL build before upgrading.
- Mailboxes are created in cPanel, then listed in the `mailboxes` table (password encrypted with APP_KEY, so rotating the key means re-entering them in Mail accounts). Mail accounts is super admin only; staff need a permission in the `mail` module and then see every mailbox.
- HTML mail renders sanitized (`Sanitizer::mail`) in a sandboxed srcdoc iframe with its own CSP; remote images load only after "Show images". Attachments always download.
- Local tests: `php -d extension=imap artisan test --filter=AdminMailTest` (the client is faked; real IMAP/SMTP only exists on the server).

## Rules
- Global team rules apply: no emojis, no em dashes, no pill kicker badges, Dhaka timezone, footer credit "Developed by Fara IT Fusion Ltd.", favicon from the logo setting.
- Inline scripts need `nonce="{{ $cspNonce ?? '' }}"` (strict CSP in `SecurityHeaders`).
- Grid tracks use `minmax(0, 1fr)`; plain `1fr` let long content push the phone layout wider than the screen.
