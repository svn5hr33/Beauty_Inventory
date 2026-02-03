# Glamour Beauty - Cosmetics Management System

Inventory management system for beauty and cosmetic products built with PHP and MySQL.

---

## Login Credentials

**Default Admin Account**
- Username: `admin`
- Password: `admin123
- Access Level: Manager (Full Access)

**Access Levels**
- Manager: Full access to all features including staff management, partners, and stock corrections
- Associate: Limited access - can view products and perform basic stock operations

New staff accounts can be created by managers through the Staff Management page.

---

## Setup Instructions

### Prerequisites
- XAMPP (or similar stack with Apache + PHP + MySQL)
- PHP 7.4+ with PDO extension enabled
- MySQL 5.7+ or MariaDB

### Installation Steps

1. Copy the Beauty_Inventory folder to your XAMPP htdocs directory:
   ```
   c:\xampp\htdocs\Beauty_Inventory
   ```

2. Start XAMPP Services (Apache and MySQL)

3. Database Setup:
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create a new database named `np03cs4a240390`
   - Import the database schema

4. Configure database connection in `config/db.php`:
   ```php
   $host = "localhost";
   $db   = "np03cs4a240390";
   $user = "np03cs4a240390";
   $pass = "GlBWz08bLH";
   ```

5. Access the application:
   ```
   http://localhost/Beauty_Inventory/public/login.php
   ```

### Database Tables Required
- staff_accounts
- cosmetic_items
- beauty_collections
- brand_partners
- inventory_transactions
- system_audit_log

---

## Features Implemented

### Authentication and Security
- Secure login/logout with session management
- Password hashing (bcrypt)
- CSRF token protection
- Input sanitization (XSS prevention)
- Role-based access control
- Activity logging

### Dashboard
- Statistics overview (products, partners, inventory value)
- Recent transactions display

### Product Management
- View, add, edit, delete products
- Live AJAX search
- Filter by collection, brand, partner
- SKU code management

### Brand Partners
- Add, edit, delete suppliers
- Partner types: Drugstore, Luxury, Independent, K-Beauty, Natural

### Stock Management
- Record stock movements (restock, sale, return, damaged)
- Stock corrections (Admin only)
- Transaction history with audit trail

### Staff Management (Admin Only)
- Create and delete staff accounts
- Access levels: Manager and Associate
- Last activity tracking

---

## Project Structure

```
Beauty_Inventory/
├── ajax/
│   ├── check_username.php
│   └── product_search.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── config/
│   └── db.php
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── public/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── products.php
│   ├── add_product.php
│   ├── edit_product.php
│   ├── delete_product.php
│   ├── view_product.php
│   ├── partners.php
│   ├── stock_movements.php
│   ├── update_stock.php
│   ├── users.php
│   └── search.php
└── README.md
```

---

## Known Issues

1. Database tables must exist before first use
2. No password reset functionality
3. No automatic session timeout
4. Product images not supported
5. Products page limited to 100 items
6. No built-in database backup
7. Currency hardcoded to NPR

---

## Security Notes

- Change default database credentials in production
- Use HTTPS in production
- Keep config directory secured

---

*Last Updated: February 2, 2026*
