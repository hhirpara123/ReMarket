# Online Second-Hand Marketplace Platform

A PHP/MySQL web application to buy and sell second-hand products.

## How to Set Up (MAMP/XAMPP)

1. Clone or extract this repository to your local web server's document root (e.g. `/Applications/MAMP/htdocs/ecom`).
2. Start Apache and MySQL via MAMP/XAMPP.
3. Open a tool like phpMyAdmin or use MySQL CLI to run the `database.sql` script to create the `ecom` database and its tables.
4. Verify database connection settings in `config/database.php`. (Default for MAMP: `root`/`root`, Default for XAMPP: `root`/``).
5. Open your browser and navigate to `http://localhost:8888/ecom` (or your configured port).
6. An admin account is pre-created: Email: `admin@example.com`, Password: `admin123`.

## Folder Structure
- `admin/` - Admin panel views and logic.
- `config/` - Database configuration.
- `includes/` - Reusable components (header, footer, auth handling).
- `uploads/` - Destination for user-uploaded product images.
- Roots: Central application logic, routing mapped through `.php` files directly.

## Stack
- Frontend: HTML5, CSS3, JS, Bootstrap 5
- Backend: PHP
- Database: MySQL
