# ShopKenya — Web-Based E-Commerce System

A PHP + MySQL e-commerce platform built for Kenyan SMEs, with M-Pesa (Safaricom Daraja API) payment integration, inventory management, order tracking, and an admin dashboard.

<img width="1346" height="594" alt="Screenshot (13)" src="https://github.com/user-attachments/assets/5419192f-2bab-48f9-ab87-a784a899032e" />


This implements the system described in the project proposal: customer registration/login, product catalog with search & category filters, shopping cart, checkout with saved delivery addresses and coupons, M-Pesa STK Push payments, order tracking, product reviews, and a full admin back office (products, categories, inventory, orders, payments, customers, coupons, sales reports).

## Tech Stack
- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend:** PHP 8 (procedural, MySQLi with prepared statements)
- **Database:** MySQL
- **Payments:** Safaricom Daraja API (Lipa Na M-Pesa Online / STK Push)
- **Local server:** XAMPP (Apache + MySQL + PHP)

## Project Structure
```
shopkenya/
├── admin/                 Admin panel (dashboard, products, categories, inventory,
│                           orders, payments, customers, coupons, reports)
├── customer/               Customer-facing pages (register, login, products,
│                           product detail, cart, checkout, orders, profile)
├── config/                 db.php (DB credentials), mpesa_config.php (Daraja keys)
├── includes/                Shared header/footer/admin layout + functions.php (helpers)
├── mpesa/                    MpesaClient.php, stk_push.php, callback.php, status.php
├── assets/                  css/style.css, js/main.js, img/
├── uploads/products/         Uploaded product images
├── database/schema.sql       Full database schema + seed data
└── index.php                 Storefront homepage
```

## Setup Instructions (XAMPP / local)

1. **Install XAMPP** (or any Apache + PHP 8 + MySQL stack).
2. **Copy the project folder** into your web root, e.g. `C:\xampp\htdocs\shopkenya` (Windows) or `/Applications/XAMPP/htdocs/shopkenya` (Mac).
3. **Create the database:**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`)
   - Import `database/schema.sql` — this creates the `shopkenya` database, all tables, and seed data (sample categories, products, and an admin account).
4. **Configure the database connection:**
   - Edit `config/db.php` if your MySQL username/password differ from the XAMPP defaults (`root` / empty password).
5. **Configure M-Pesa (Daraja API):**
   - Register at [developer.safaricom.co.ke](https://developer.safaricom.co.ke) and create an app to get a **Consumer Key** and **Consumer Secret**.
   - For testing, use the sandbox **Shortcode `174379`** and the sandbox **Passkey** provided in Safaricom's documentation.
   - Edit `config/mpesa_config.php` and fill in your credentials.
   - Since Safaricom needs a public HTTPS URL to send payment callbacks to, use a tool like [ngrok](https://ngrok.com) to expose your local server during development, and set `MPESA_CALLBACK_URL` to that tunnel's `/mpesa/callback.php` URL.
6. **Visit the site:** `http://localhost/shopkenya/`

## Default Admin Login
```
Email:    admin@shopkenya.co.ke
Password: Admin@123
```
(Change this password immediately after first login via **My Profile**.)

## Key Features Implemented

**Customer Module**
- Registration & secure login (bcrypt password hashing)
- Product catalog with search and category filtering
- Product detail pages with ratings & reviews
- Shopping cart (add/update/remove, live stock checks)
- Checkout with saved delivery addresses & coupon codes
- M-Pesa STK Push payment with real-time status polling
- Order history & tracking, profile management

**Admin Module**
- Dashboard with revenue, order, product & customer stats and low-stock alerts
- Product management (add/edit/delete, image upload, stock & reorder levels)
- Category management
- Inventory management with low-stock filtering
- Order management with status updates (pending → paid → processing → shipped → delivered)
- M-Pesa payment transaction log
- Customer management (enable/disable accounts)
- Coupon/promotion management
- Sales reports (date-range revenue, top-selling products, daily breakdown)

## Notes & Next Steps
- The M-Pesa integration is a fully wired Daraja API client (`mpesa/MpesaClient.php`); you only need to supply real API credentials to go live.
- `database/schema.sql` includes sample products/categories so the store isn't empty on first run — replace with your own catalog via the admin panel.
- For production, move `config/mpesa_config.php` secrets into environment variables, enable HTTPS, and set `session.cookie_secure` in PHP.
- Suggested next iterations (from the original proposal): AI-powered recommendations, SMS/email notifications, PWA support, multi-language (English/Kiswahili), multi-vendor marketplace.
