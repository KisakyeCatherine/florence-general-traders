---
title: "Deployment, Evidence & Viva Guide"
subtitle: "Florence General Traders - step-by-step for Tasks 2, 4 and 5"
---

The code and documents are ready. The steps below are the parts that **only you can do** with your own accounts (domain, hosting, Google, GitHub), because the exam requires dated evidence traceable to your accounts. Follow them in order and take a screenshot where marked 📸.

# A. Build and test locally (XAMPP / WAMP)

1. Install XAMPP, start **Apache** and **MySQL**. Enable `mod_rewrite` (default on) and make sure `AllowOverride All` is set for `htdocs`.
2. Copy this folder to `C:\xampp\htdocs\florence-general-traders`.
3. Open `http://localhost/phpmyadmin` → create database `florence_traders` (collation `utf8mb4_general_ci`) → **Import** `database/schema.sql`.
4. Copy `config.local.php.sample` to `config.local.php` (the sample is already set for XAMPP).
5. Visit `http://localhost/florence-general-traders/`.
6. Visit `/admin/setup.php`, create your administrator (not "admin"), log in at `/admin/login.php`.
7. Test: add a product with a photo, add to cart, reach the wholesale quantity, check out, view the order in admin, send a quote request and a contact message.

> Pages you can click are `/shop`, `/wholesale`, `/blog`, `/about`, `/contact`. If friendly URLs show a 404 locally, `AllowOverride` is not enabled.

# B. Real client content (required by the exam)

- Edit `config.php`: phone, WhatsApp, emails, address, hours (marked `TODO`).
- Admin → Products: replace the **sample** products and prices with the client's real stock; upload real photos (compress to under 200KB each, e.g. at squoosh.app or tinypng.com).
- Edit the text in `about.php` using the client interview (owner's story, year started, photos).
- Replace the logo `assets/img/logo.svg` with the client's logo, and change colours in `assets/css/style.css` (`:root` variables) if the client has brand colours.
- Review the sample blog article (about 640 words, keyword "wholesale general goods in Fort Portal"). Change "Fort Portal" if the business is elsewhere, and edit it in Admin → Blog posts.

# C. Task 2 - Domain, hosting, cPanel

1. **Register a unique domain** (e.g. `florencegeneraltraders.com` or a `.co.ug`) with a registrar. 📸 receipt + WHOIS.
2. **Buy cPanel hosting.** In the registrar, set **nameservers** to the host's (e.g. `ns1.yourhost.com`) or add an **A record** pointing to the hosting IP. 📸 DNS records; verify at `dnschecker.org` (propagation up to 24-48h - do this early!).
3. **cPanel → MySQL Databases:** create a database, a user and a strong password; add the user to the database with ALL PRIVILEGES. 📸
4. **phpMyAdmin (cPanel):** import `database/schema.sql`. 📸
5. **File Manager or FTP (FileZilla):** upload the project into `public_html` (zip it, upload, then Extract). Create `config.local.php` there from the sample using the live DB name/user/password, `SITE_URL` = `https://www.yourdomain.com`, `BASE_URL` = `''`, `FORCE_HTTPS` = `true`, `DEBUG` = `false`. 📸
6. **Staging subdomain:** cPanel → Domains/Subdomains → create `staging.yourdomain.com`; upload a copy with its own database. 📸
7. **Email:** cPanel → Email Accounts → create `info@` and `sales@` (and optionally `admissions@`/`orders@`). Open webmail, send a message from one to the other and to a Gmail address, and reply. 📸 inbox + sent mail.
8. **Backup:** cPanel → Backup → download a Full Backup (or Home Directory + MySQL). 📸
9. Visit `https://yourdomain.com/admin/setup.php`, create the production administrator, then **delete `admin/setup.php`** from the server. Update `Sitemap:` in `robots.txt` to your real domain.

# D. Task 4 - Security (do on the live server)

1. **SSL:** cPanel → SSL/TLS Status → *Run AutoSSL* (free). 📸 padlock.
2. **Force HTTPS:** in `.htaccess` un-comment the three `RewriteCond/RewriteRule` lines under "Force HTTPS". Test `http://` → redirects to `https://`. 📸. Open DevTools → Console to confirm **no mixed-content** warnings. 📸
3. **Permissions** (File Manager → Permissions): folders `755`, files `644`, `config.local.php` `600`. 📸
4. **PHP version:** cPanel → MultiPHP Manager → choose PHP 8.2/8.3. 📸
5. **Malware scan / firewall:** cPanel → *Virus Scanner* or *ImunifyAV* → scan `public_html`. Enable **ModSecurity** if offered. 📸 results. (Optional: Cloudflare free plan as a firewall.)
6. **Admin hardening:** in Admin → *Account & 2FA*, switch 2FA **on** (scan/enter key in Google Authenticator). Try 6 wrong logins to show the lock-out. 📸
7. **Scheduled backups:** cPanel → *Backup / JetBackup* → enable daily/weekly; or add a cPanel Cron job. 📸
8. **Demonstrate a restore:** change a product name → restore the database backup (phpMyAdmin Import, or JetBackup restore) → show the name is back. Do this on the **staging** site. 📸 before/after.
9. **Fill in** the Security Report table in the Documentation Pack with your screenshots.
10. **Examiner account:** Admin has no user-management page by design; create the examiner account with a one-off SQL in phpMyAdmin:
    ```sql
    INSERT INTO users (username, password_hash, full_name)
    VALUES ('examiner01', '<paste a hash from: php -r "echo password_hash(\'ChooseAStrongPass#2026\', PASSWORD_DEFAULT);">', 'Examiner');
    ```
    After marking, delete it: `DELETE FROM users WHERE username='examiner01';`

# E. Task 5 - SEO and performance

1. **Search Console:** go to `search.google.com/search-console` → *Add property* → URL prefix → verify with the **HTML tag** (paste the meta tag in `includes/header.php` inside `<head>`, redeploy) or DNS TXT record. Then *Sitemaps* → submit `sitemap.xml`. 📸 verified property + sitemap "Success".
2. Check each page has a unique `<title>` and meta description (built in) - view-source on 3 pages. 📸
3. The article: `/blog/buying-wholesale-general-goods-in-fort-portal` (500+ words, keyword in title, first paragraph, headings). 📸
4. **Speed test BEFORE:** run `pagespeed.web.dev` or GTmetrix on the live site *before* enabling caching/compression: 📸. Then enable: `.htaccess` gzip + browser caching (already included), cPanel *Optimize Website* (compress), compress product photos, and (optional) Cloudflare. **AFTER:** run again 📸. Put both scores side by side in the portfolio.

# F. Git and GitHub (at least 8 meaningful commits + 1 merged PR)

```bash
cd florence-general-traders
git init
git branch -M main
git add config.php config.local.php.sample .gitignore .htaccess robots.txt database includes
git commit -m "Add project skeleton, config, schema and shared includes"
git add assets
git commit -m "Add stylesheet, logo, placeholder image and JavaScript"
git add index.php about.php shop.php product.php 404.php
git commit -m "Add home, about, shop and product pages"
git add cart.php checkout.php order-success.php
git commit -m "Add cart with automatic wholesale pricing and checkout with stock control"
git add wholesale.php contact.php blog.php post.php sitemap.php
git commit -m "Add wholesale quotes, contact form, blog and XML sitemap"
git add admin/_layout.php admin/login.php admin/logout.php admin/setup.php admin/index.php uploads/.htaccess assets/css/admin.css
git commit -m "Add secure admin login, first-run setup and dashboard"
git add admin/products.php admin/categories.php admin/posts.php
git commit -m "Add admin CRUD for products, categories and blog posts"
git remote add origin https://github.com/<your-username>/florence-general-traders.git
git push -u origin main

git checkout -b feature/order-quote-management
git add admin/orders.php admin/quotes.php admin/messages.php
git commit -m "Add admin order, wholesale quote and message management"
git add admin/security.php
git commit -m "Add password change and TOTP two-factor authentication"
git push -u origin feature/order-quote-management
```
Then on GitHub: **Compare & pull request** → describe the change → **Merge pull request**. Finally `git checkout main && git pull`, and add `docs/` + `README.md` in a last commit. Make the repo **public** or add the examiner as collaborator and give the link.

# G. Evidence portfolio checklist (PDF with dated screenshots)

| Item | ✔ |
|---|---|
| Domain receipt and WHOIS | |
| DNS / nameserver records | |
| cPanel dashboard (showing your username/domain, with the date visible) | |
| MySQL database and user | |
| File Manager / FTP upload | |
| Staging subdomain | |
| Email accounts + webmail send/receive | |
| SSL padlock + certificate details | |
| HTTP→HTTPS redirect, no mixed content | |
| Security report screenshots (see Security Report table) | |
| Backup schedule + restore demonstration | |
| Google Search Console verified + sitemap submitted | |
| PageSpeed/GTmetrix before and after | |
| GitHub commits + merged pull request | |

# H. Viva preparation - be ready to explain

- **Why custom PHP?** See Platform Justification (Section 9).
- **How wholesale pricing works:** `price_for()` in `includes/functions.php` - when `qty >= wholesale_min_qty` the wholesale price is used; the price type is stored on each `order_items` row.
- **Where are JOINs?** Shop listing (`products JOIN categories`), `cart_lines()`, admin order details (`order_items JOIN products`), dashboard.
- **Prepared statements:** every query uses `?` placeholders through PDO with `ATTR_EMULATE_PREPARES => false`.
- **Transaction in checkout:** `beginTransaction` → insert order → decrement stock with `WHERE stock >= qty` → `commit`, otherwise `rollBack`.
- **CSRF / XSS / sessions / uploads / login lock-out / 2FA:** see Security Report rows 5-12.
- **Troubleshooting a fault the examiner sets** - quick checklist:
  1. White/500 page → set `DEBUG` to `true` in `config.local.php` temporarily, or read cPanel *Errors* log.
  2. "temporarily unavailable" → DB credentials in `config.local.php` wrong, or DB user lacks privileges.
  3. 404 on friendly URLs → `.htaccess` missing/not uploaded (hidden file) or `mod_rewrite` off.
  4. Images missing → `uploads/` permissions or wrong filename.
  5. Redirect loop on HTTPS → remove duplicate force-HTTPS rule, or check `X-Forwarded-Proto` behind a proxy.
  6. Cannot log in → 5 failed attempts block for 15 minutes; clear `login_attempts` table.
  7. Mixed-content warning → an `http://` asset URL; change to relative/HTTPS.
