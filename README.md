# Website: setup guide

PHP 8.1 or newer with pdo_sqlite (or pdo_mysql), mbstring and curl. No build step.

## Try it on your computer
    php -S localhost:8000 index.php
Open http://localhost:8000. In this mode the login code is shown on screen.

## Put it on hosting
1. Upload everything, including the hidden .htaccess files, to public_html or a subfolder.
2. Make the storage folder writable by PHP.
3. In app/config.php set mail_from to an address on your domain. For MySQL, also set db_dsn, db_user and db_pass.
4. Open /admin. Paste the key from storage/setup-key.txt and create your admin account.
5. Turn on HTTPS.
On Nginx, block access to /app and /storage and send other requests to index.php, because .htaccess is only read by Apache and LiteSpeed.

## Before you go live
The site will not take payments or show public recommendations until a company name and a SEBI number are saved and "Site is live" is ticked. Each plan also needs a real price (untick "sample price").
- Have a compliance officer review every policy page.
- Razorpay: add keys in app/config.php, then make a small test payment. This flow has not been run against a real Razorpay account.
- KYC and Aadhaar e-sign: staff mark these complete in Admin, Clients. No provider is connected yet.
- The yearly fee check uses this client's paid orders plus the family fees they declare.
- Refunds are made in Razorpay or your bank, then the order is marked refunded.

## Reservations in Google Sheets
When a visitor clicks Reserve, they leave a name and mobile number on one form. No account or login code is needed. The details and the plan are saved in Admin, Leads, and sent to a Google Sheet. Once the site is live the button becomes Pay now, which needs an account.
1. Paste docs/google-sheet.gs into the sheet's Apps Script and deploy it as a web app (steps are at the top of the file).
2. Save the web app URL in Admin, Site settings, "Google Sheet link". Do not put it in the code, because the repository is public.
Admin, Overview shows when the last row was sent, or why it failed.

## Brand
All colours are in assets/brand.css, six-digit hex only. The animations read them too. The logo is mark() in app/views/_bits.php and assets/favicon.svg.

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
Copy the storage folder regularly. It holds the database.
