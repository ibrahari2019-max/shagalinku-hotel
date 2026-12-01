# Shagalinku Hotel Booking Management System

A complete, production-ready hotel website, reservation engine, payment receipt verification workflow, and administration dashboard built with **HTML5, CSS3, Vanilla JavaScript, Procedural PHP, MySQL, and MySQLi**.

## XAMPP Installation & Setup

1. **Copy the Project Folder**
   Place the `shagalinku-hotel` folder inside your XAMPP `htdocs` directory:
   - Windows: `C:\xampp\htdocs\shagalinku-hotel`
   - macOS: `/Applications/XAMPP/htdocs/shagalinku-hotel`
   - Linux: `/opt/lampp/htdocs/shagalinku-hotel`

2. **Start Apache and MySQL**
   Open the **XAMPP Control Panel** and start both **Apache** and **MySQL**.

3. **Import the Database**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import**, choose `shagalinku-hotel/database/shagalinku_hotel.sql`, and click **Go**.
   - This creates the `shagalinku_hotel` InnoDB database, all tables, foreign keys, indexes, initial hotel rooms, and default bank settings.

4. **Database Connection Configuration**
   Edit `config/database.php` if your MySQL username, password, or port differs from XAMPP defaults (`127.0.0.1`, user `root`, empty password, port `3306`).

5. **Sign In to the Administrator Dashboard**
   - Open `http://localhost/shagalinku-hotel/admin/login.php`
   - Importing `database/shagalinku_hotel.sql` automatically creates the initial development administrator account:
     - **Username:** `admin`
     - **Password:** `admin`
   - After signing in, you can change your administrator password anytime in **Settings** (`admin/settings.php`).
   - If the `admins` table is empty, `login.php` will automatically route to `admin/setup.php` to create an administrator account.

6. **Configure Hotel Bank Transfer Details**
   Sign in to the Admin Dashboard (`admin/settings.php`) and update your official **Bank Name**, **Account Name**, and **Account Number** before accepting guest bookings.

## Folder Structure

```text
shagalinku-hotel/
├── index.php
├── rooms.php
├── room-details.php
├── booking.php
├── booking-success.php
├── track-booking.php
├── about.php
├── contact.php
├── api/
│   └── check-availability.php
├── admin/
│   ├── setup.php
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── rooms.php
│   ├── add-room.php
│   ├── edit-room.php
│   ├── bookings.php
│   ├── booking-details.php
│   ├── view-receipt.php
│   └── settings.php
├── config/
│   └── database.php
├── includes/
│   ├── functions.php
│   ├── auth.php
│   ├── csrf.php
│   ├── header.php
│   ├── footer.php
│   ├── admin-sidebar.php
│   └── admin-footer.php
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── uploads/
│   ├── rooms/
│   └── receipts/
└── database/
    └── shagalinku_hotel.sql
```

## Security & Concurrency Highlights

- **Double-Booking Prevention**: Booking creation runs inside an InnoDB transaction (`$db->begin_transaction()`) with `SELECT ... FOR UPDATE` on the room row and exclusive checkout overlap checking (`existing.check_in < new.check_out AND existing.check_out > new.check_in`).
- **Calendar-Month Arithmetic**: 1-calendar-month bookings use exact calendar date math (e.g., Jan 31 → Feb 28 or Feb 29 in leap years), recalculated and enforced on the PHP server.
- **Protected Uploads**: Payment receipts (`JPG`, `JPEG`, `PNG`, `PDF`, max 5MB) are validated via `finfo` MIME inspection, renamed randomly, stored inside `uploads/receipts/` protected by `.htaccess`, and streamed only to authenticated admins via `admin/view-receipt.php`.
- **CSRF & Prepared Statements**: Every state-changing form uses `hash_equals` CSRF validation, `htmlspecialchars()` output escaping, and parameterized MySQLi prepared statements.
