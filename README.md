# Website: setup guide

PHP 8.1 or newer with pdo_sqlite (or pdo_mysql), mbstring and curl. No build step.

## Try it on your computer
    php -S localhost:8000 index.php
Open http://localhost:8000. In this mode the login code is shown on screen.

## Put it on hosting
1. Upload everything, including the hidden .htaccess files, to public_html or a subfolder.
2. Make the storage and uploads folders writable by PHP.
3. In app/config.php set mail_from to an address on your domain. For MySQL, also set db_dsn, db_user and db_pass.
4. Open /nguadmin. Paste the key from storage/setup-key.txt and create your username and password.
5. Turn on HTTPS.
On Nginx, block access to /app and /storage and send other requests to index.php, because .htaccess is only read by Apache and LiteSpeed.

## Before you go live
The site will not take payments or show public recommendations until a company name and a SEBI number are saved and "Site is live" is switched on (Site settings, Go live). Each plan also needs a real price, with its "Sample price" switch off.
- Have a compliance officer review every policy page.
- Razorpay: add keys in app/config.php, then make a small test payment. This flow has not been run against a real Razorpay account.
- KYC and Aadhaar e-sign: staff mark these complete in Admin, Clients. No provider is connected yet.
- The yearly fee check uses this client's paid orders plus the family fees they declare.
- Refunds are made in Razorpay or your bank, then the order is marked refunded.

## Plan cards
Log in at /nguadmin and open Plan cards to add, edit, reorder, hide or delete the cards on the plans page. The switch in the list hides or shows a card at once. A card with orders can be hidden but not deleted. Change the username and password under Login details.

## Blog and stock news
Add and edit posts at /nguadmin under Blog and Stock news. A post can be a draft or have a future date. The Picture, Layout, Table, Link and HTML buttons sit above the text. HTML is for pasting a ready template. The text editor is TinyMCE 6 (MIT licence, in assets/tinymce). Saved HTML is cleaned by app/rich.php: scripts, embeds and style blocks are removed. Pictures are saved in the uploads folder, which must be writable by PHP and needs the GD and DOM extensions. They are not in git.

The admin menu shows Plan cards, Blog, Stock news, Site settings and Login details. Other sections (leads, orders, clients, research calls, posts and more) are switched off. List them under 'admin_sections' in app/config.php to bring them back. Clients and orders are needed before you start selling.

## Reservations in Google Sheets
When a visitor clicks Reserve, they leave a name and mobile number on one form. No account or login code is needed. The details and the plan are saved in the site database (leads table) and sent to a Google Sheet. Once the site is live the button becomes Pay now, which needs an account.
1. Paste docs/google-sheet.gs into the sheet's Apps Script and deploy it as a web app (steps are at the top of the file).
2. Save the web app URL under Site settings, Google Sheet, "Apps Script web app link". Do not put it in the code, because the repository is public.
The same place shows when the last row was sent, or why it failed.

## Brand
All colours are in assets/brand.css, six-digit hex only. The animations read them too. The logo is mark() in app/views/_bits.php and assets/favicon.svg. The admin has its own look in assets/cms.css and assets/cms.js, and its icons and form fields are in app/views/_cms-bits.php. It uses the same colours.

## Market data
The site uses the first of these that is available:
1. storage/market.json, written by your licensed data vendor's scheduled job.
2. Live prices, when 'live_feed' is 'yahoo' in app/config.php. The server fetches them at most every 30 seconds in market hours and saves them in storage, so visitors never call the source.
3. Sample numbers, labelled as samples.

The Yahoo Finance feed is unofficial. It can change or stop without notice, and showing NSE and BSE prices to the public normally needs a data licence. Use it for preview and testing, and connect a licensed vendor before launch, or set 'live_feed' to ''.
The label beside the prices always gives the time of the last price. If the source stops answering, the last good prices stay with their own time.
Option chain open interest and option prices stay as samples until market.json supplies a chain.

Your vendor's job should write:
    {"asof":"...","indices":[STOCK],"stocks":[STOCK],"chain":{"NIFTY":[{"k":26000,"co":98,"po":44,"c":47.1,"p":109.9}]}}
STOCK is {"s":"RELIANCE","n":"Reliance Industries","sec":"Energy","w":9,"p":1510.5,"c":0.8,"k":[[open,high,low,close,volume], 90 rows, oldest first]}.
Chain fields: k strike, co/po call and put open interest in lakh, c/p prices.

## Backups
Copy the storage and uploads folders regularly. They hold the database and the post pictures.
