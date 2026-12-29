# Apex Inventory — POS & Inventory Management System

![Apex Inventory dashboard](https://ahmadabbasportfolio.netlify.app/images/projects/project1.png)

Point-of-sale and inventory system with stock alerts, purchase tracking, invoicing, and sales reports. Built for small businesses to manage products, vendors, customers, and day-to-day billing from one dashboard.

## Features
- POS billing with invoicing
- Product inventory with low-stock alerts and notifications
- Purchase and sales transaction tracking
- Vendor and customer management with balances
- Sales reports and dashboard charts
- Multi-business support with user invitations and roles
- Secure login with OTP-based password reset and audit logging
- Configurable SMTP email settings (credentials stored encrypted)

## Tech stack
PHP · MySQL (PDO) · JavaScript · HTML/CSS · Chart.js

## Setup
1. Copy `.env.example` to `.env` and fill in your database and mail settings. Generate a random `APP_KEY` value — it is used to protect recovery and SMTP credentials, so keep it private.
2. Create a MySQL database (e.g. `inventory_db`) and import `database/schema.sql` (structure only, no data).
3. Serve the project with Apache/XAMPP, or run the PHP built-in server from the project root:
   `php -S 127.0.0.1:8000 server.php`
   On Windows, `start_server.bat` does this for you.
4. Open `http://127.0.0.1:8000` in your browser and create your admin account. If you seed demo data, change any default/demo passwords before using the system for real.

## Author

**Ahmad Abbas** — Full-stack web developer, Sahiwal, Pakistan
[Portfolio](https://ahmadabbasportfolio.netlify.app) · [LinkedIn](https://www.linkedin.com/in/ahmad-abbas-dev)
