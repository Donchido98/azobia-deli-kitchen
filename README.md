# Wazobia Deli Kitchen website

Plain PHP 8.1+ and MySQL. No framework, no Composer, no build step. Upload and run the installer.

## What's inside

| Area | Where | What it does |
|---|---|---|
| Public website | `index.php` | Single page: hero, scroll-driven exploded plate, menu with categories, search and dish options, how-to-order, story, catering + quote form, gallery, reviews, delivery areas, contact, WhatsApp chat button |
| Checkout | basket drawer + 3-step checkout | Guest checkout, optional "save my details" (creates an account), delivery area or pickup, preferred date/time, manual payment choice |
| Order tracking | `track.php` | Customers track by order number + phone, or by the link in their email. Bank/Zelle payers tap "I have paid" and can attach a screenshot |
| Customer dashboard | `account/` | Orders in progress with live timeline, history, favourites, profile, saved address, password reset by email |
| Admin dashboard | `admin/` | Sales overview, orders (confirm, status, mark as paid, message the customer, print ticket), dishes with photos and options, categories, every text and image on the page, gallery, reviews, catering packages, payment accounts, delivery areas, catering requests, customers, settings, team (owner + staff) |

## Quote mode (current setting)

Admin → **Settings & team → How customers order** is set to **Request a quote on WhatsApp**:

- No prices show anywhere on the website.
- Customers add dishes to the basket, then tap **Request a quote**. They enter name, phone, pickup or delivery, and optional date, number of people and notes.
- The request is saved in Admin → **Quote requests** (and emailed to you), then WhatsApp opens on +1 (757) 828-8386 with the whole list typed out. The customer presses send.
- In the admin, open a request, tap **Reply on WhatsApp** (it pre-types the list for you to add the price), and track it: New → Price sent → Confirmed → Completed.

Switch the setting to **Online checkout with prices** later to turn prices and the checkout back on. Keep dish prices filled in for that day.

## Payment (manual only)

Admin → **Payment accounts** holds the options shown at checkout:

- **Transfer** (Zelle, Cash App, bank…): the account details you type show after the order. The customer pays, taps "I have paid" with a reference, and you get an email. Mark it paid in the order screen.
- **Pay on delivery**: offered only for delivery orders.
- **Pay at pickup**: offered only for pickup orders.

## Delivery

Admin → **Delivery areas**: add each area with a fee, minimum order and delivery time. Two areas come set up: "Hampton Roads, VA" (local delivery) and "Nationwide shipping (USA)". Turn every area off to offer pickup only.

## Install on cPanel hosting

1. In cPanel → **MySQL® Databases**, create a database and a user, and add the user to the database with ALL PRIVILEGES.
2. Upload everything in this folder to `public_html` (or a subfolder) with File Manager or FTP.
3. Visit `https://yourdomain.com/install.php`, enter the database details and your owner email + password.
4. Delete `install.php` from the server.
5. Sign in at `https://yourdomain.com/admin/`.
6. Admin → **Settings & team**: add Gmail SMTP so order emails arrive reliably (see below), then press **Send test email**.
7. Replace the starter dish photos (taken from the flyer) with real photos in Admin → **Dishes**, and fill in your real bank/Zelle details in **Payment accounts**.

PHP extensions needed: `pdo_mysql` (or `pdo_sqlite`), `fileinfo`/`gd` for image checks, `openssl` for SMTP. All are on by default on most hosts.

## Updating a site that is already live (Hostinger)

Your database is upgraded automatically: the first page load after the new files are uploaded adds the new tables and settings. Nothing is deleted and you do not run install.php again.

1. Back up first: hPanel → Files → Backups (or download `public_html` and export the database in phpMyAdmin).
2. hPanel → Files → File Manager → `public_html`. Upload `wazobia-deli-kitchen-UPDATE.zip` and choose **Extract** into `public_html`, replacing files when asked. The update zip has no `config.php`, `install.php`, `data/` or `uploads/`, so your settings, photos and orders stay as they are.
3. Make sure the files land directly in `public_html` (you should see `index.php` there, not a new folder). If the zip extracted into a folder, open it, select everything, and **Move** it up into `public_html`.
4. Open your website once. Then sign in to `/admin/` and check **Quote requests** appears in the menu.
5. If you deploy from GitHub instead: replace the repository files with the contents of the update zip, commit, push, and redeploy in hPanel → Advanced → Git.

## Order emails to Gmail

Mail sent with PHP's `mail()` from shared hosting often lands in spam. For reliable delivery use Gmail SMTP:

- SMTP server `smtp.gmail.com`, port `465`, encryption SSL
- Username: your Gmail address
- Password: a Google **App password** (Google Account → Security → 2-Step Verification → App passwords)

## Try it on your computer

With PHP installed: `php -S localhost:8000` in this folder, open http://localhost:8000/install.php and choose **SQLite**.

## Editing the look

- Colours and fonts: the variables at the top of `assets/css/site.css` (they match the WDK brand kit).
- Logo: built in from the brand kit (`assets/img/brand/`). You can upload a different logo in Admin → Page content → Brand & SEO.
- Exploded plate: the layers are drawn in `inc/svg.php` (`plate_layer()`); their names and descriptions are editable in Admin → Page content → Exploded plate.

## Security notes

Passwords are hashed (bcrypt), every form has a CSRF token, all queries are prepared statements, uploads are checked as real images and stored with random names, and `uploads/` cannot run scripts. Use HTTPS on your domain (free AutoSSL in cPanel).
