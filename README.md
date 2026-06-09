# Multi-Vendor Gym Management System

A PHP + MySQL platform where gym owners (vendors) manage trainers, membership plans, and members, while a super admin oversees approvals and platform revenue. Members browse gyms, register, and pay via **Stripe Checkout**.

## Features

### Public
- Browse approved gyms
- Gym profile pages (trainers, plans, contact)
- Member and vendor self-registration
- Trainer time-slot lookup for booking

### Super Admin (`admin/`)
- Analytics dashboard (revenue, members, vendors)
- Approve / reject vendor applications
- Manage trainers, plans, and members across all gyms

### Vendor — Gym Owner (`vendor/`)
- Dashboard with revenue and member counts
- Manage trainers, membership plans, and members
- Upload gym cover image
- Preview public gym page

### Member (`member/`)
- Stripe payment gate before portal access
- View membership status and renewal dates
- Renew membership via Stripe Checkout

### Payments
- Stripe hosted Checkout (card data never touches your server)
- 30% platform / 70% vendor revenue split in `transactions`
- Webhook + return-url confirmation (idempotent)

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.0+ (7.3+ with polyfills) |
| Database | MySQL / MariaDB (PDO) |
| Frontend | Bootstrap 5.3, Chart.js (admin) |
| Payments | Stripe API via cURL |
| Server | Apache (WAMP, XAMPP, or Linux hosting) |

**PHP extensions:** `pdo_mysql`, `curl`, `fileinfo`, `json`, `openssl`, `session`

## Project Structure

```
project_gym/
├── README.md
├── LICENSE
├── .gitignore
└── gym_project/              ← Apache document root
    ├── config.local.php.example
    ├── index.php             Public gym directory
    ├── login.php             Unified login (3 roles)
    ├── admin/                Super admin panel
    ├── vendor/               Gym owner panel
    ├── member/               Member portal
    ├── payments/             Stripe integration
    ├── includes/             Auth, uploads, shared UI
    ├── sql/                  Database schema + migrations
    ├── uploads/              User-uploaded images
    ├── certs/                CA bundle for Stripe SSL on Windows
    └── images/               Static marketing assets
```

## Quick Start (Local — WAMP / XAMPP)

### 1. Clone and configure

```bash
git clone https://github.com/YOUR_USERNAME/project_gym.git
cd project_gym/gym_project
cp config.local.php.example config.local.php
```

Edit `config.local.php` with your database and Stripe keys.

### 2. Create the database

Import SQL files **in this order** via phpMyAdmin or CLI:

1. `sql/database.sql` — core schema + demo super admin
2. `sql/database_migration_member_photo.sql`
3. `sql/database_migration_member_cnic.sql`
4. `sql/create_transactions_table.sql`
5. `sql/trainer_availability_and_booking_columns.sql`

### 3. Point Apache to `gym_project/`

Example URL: `http://localhost/project_gym/gym_project/`

Ensure `uploads/` is writable by the web server.

### 4. Stripe (test mode)

1. [Stripe Dashboard](https://dashboard.stripe.com/test/apikeys) → copy **Secret key** (`sk_test_...`)
2. Paste into `config.local.php` → `stripe_secret_key`
3. (Optional) Add webhook endpoint → `payments/process_payment.php`, event `checkout.session.completed`, copy `whsec_...` into `stripe_webhook_secret`

**Test card:** `4242 4242 4242 4242` · any future expiry · any CVC

### 5. First login

| Role | Email | Password |
|------|-------|----------|
| Super Admin | `admin@platform.local` | `Admin@123` |

**Change this password immediately after first login.**

If admin login fails on a fresh install, run once on localhost only:
`bootstrap_super_admin.php?run=1` — then **delete** that file.

## Configuration

All secrets live in `config.local.php` (gitignored):

```php
return [
    'db_host' => 'localhost',
    'db_name' => 'multi_vendor_gym',
    'db_user' => 'your_db_user',
    'db_pass' => 'your_db_password',
    'stripe_secret_key' => 'sk_test_...',
    'stripe_webhook_secret' => 'whsec_...',
    'app_env' => 'local',
];
```

Never commit `config.local.php`. Never put `sk_test_` or `sk_live_` keys in JavaScript.

## Production Deployment

### Server checklist

- [ ] PHP 8.0+ with required extensions
- [ ] MySQL database with dedicated user (not `root`)
- [ ] HTTPS enabled (required for Stripe live mode)
- [ ] Document root = `gym_project/`
- [ ] `uploads/` writable, `config.local.php` created on server
- [ ] Stripe **live** keys (`sk_live_...`) and webhook configured
- [ ] Default admin password changed
- [ ] `bootstrap_super_admin.php` removed
- [ ] `app_env` set to `production` in config

### Apache

Enable `mod_rewrite` if needed. Ensure `AllowOverride` allows `.htaccess` in `uploads/` (blocks PHP execution in upload folders).

### Shared hosting

1. Upload `gym_project/` contents to `public_html/` (or a subfolder)
2. Import SQL files in order
3. Create `config.local.php` on the server via FTP/SSH
4. Set Stripe webhook URL: `https://yourdomain.com/payments/process_payment.php`

### Stripe webhook (production)

```
Endpoint URL: https://your-domain/payments/process_payment.php
Events: checkout.session.completed
```

Copy the signing secret (`whsec_...`) into `config.local.php`.

## Security Notes

**Included protections:**
- PDO prepared statements
- `password_hash()` / `password_verify()`
- Role-based access control
- Stripe webhook signature verification
- Upload MIME validation + random filenames
- Session cookies: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS
- Upload directory blocks script execution

**Before going public, also:**
- Rotate any keys that were ever committed to git
- Use strong, unique database credentials
- Consider adding CSRF tokens to forms (not yet implemented)
- Add rate limiting on login in production
- Review PII handling (CNIC field stores national ID numbers)

## Static Assets

Place marketing images in `gym_project/images/` — see `images/ASSETS.txt` for filenames (`heroImage.png`, `about.jpg`, etc.).

## Contributing

1. Fork the repository
2. Create a feature branch
3. Keep secrets in `config.local.php` only
4. Submit a pull request with a clear description

## License

[MIT License](LICENSE) — Copyright (c) 2026 Arshad Ali

## Author

**Arshad Ali** — Multi-Vendor Gym Management System
