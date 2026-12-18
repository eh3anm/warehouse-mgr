# Warehouse & Order Management System (`warehouse-mgr`)

A relational PHP & MySQL CRUD web application for managing warehouses, product categories, inventory items, orders, customers, employees, and person records via MySQL stored procedures and a modern RTL Persian interface.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Version](https://img.shields.io/badge/Version-2.0.0-0ea5e9?style=for-the-badge)
![License](https://img.shields.io/badge/License-MIT-10b981?style=for-the-badge)

---

## Visual Showcase

### Interactive Welcome Hub
Clicking the animated `welcome` dock flips each tile to reveal direct navigation across all seven management modules.

![Interactive Welcome Hub](assets/screenshots/01-welcome-hub.png)

### Warehouses & Products Management
| Warehouses Management | Products Management |
| :---: | :---: |
| ![Warehouses Management](assets/screenshots/02-warehouses-management.png) | ![Products Management](assets/screenshots/03-products-management.png) |

### Orders, Multi-Product Selection & Employees
| Orders Management | Edit Order Modal |
| :---: | :---: |
| ![Orders Management](assets/screenshots/04-orders-management.png) | ![Edit Order Modal](assets/screenshots/05-order-edit-modal.png) |

![Employees Management](assets/screenshots/06-employees-management.png)

---

## Overview & Key Features

`warehouse-mgr` was built around a normalized relational database schema (`person`, `employe`, `customer`, `warehouse`, `category`, `product`, `order`, and `include`) and modernized with clean modular PHP, strict security controls, and a responsive RTL interface:

- **7 Integrated CRUD Modules:** Full Create, Read, Update, and Delete workflows for Persons, Employees, Customers, Warehouses, Categories, Products, and Orders.
- **Stored-Procedure Data Layer:** All entity queries and mutations execute through parameterized MySQL stored procedures with proper result-set draining (`more_results()` / `next_result()`).
- **Transactional Multi-Item Orders:** Creating, editing, and deleting orders runs inside explicit MySQL transactions (`beginTransaction` / `commit` / `rollback`) across the `order` and `include` tables, displaying item lists and calculated totals.
- **Security Hardening:**
  - Session-based **CSRF protection** on every `POST` action.
  - **Prepared statements** across all database calls (`mysqli` strict error mode).
  - **XSS-safe escaping** (`htmlspecialchars` with UTF-8 encoding and safe `data-*` JSON serialization).
  - **Post/Redirect/Get (PRG)** with session flash alerts to prevent duplicate form submissions on page refresh.
  - Server-side input validation (10-digit National ID, Iranian mobile number `09xxxxxxxxx`, email format, positive integers, and allowed enum values) plus user-friendly Persian error messages for MySQL constraint violations.
- **Environment-Driven Configuration:** Zero hardcoded secrets—database settings load from `.env` (with `.env.example` provided).
- **Responsive RTL Persian UI:** Shared layout with top module navigation, CSS Grid forms, scrollable tables, status/tier badges, and keyboard-accessible (`Esc`) edit modals.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 8.3+ (`mysqli`, strict types, session CSRF & PRG) |
| **Database** | MySQL 8.0 (InnoDB, `utf8mb4`, foreign key cascades, 30 stored procedures) |
| **Frontend** | HTML5, CSS3 (CSS Grid, Flexbox, Conic Gradients), Vanilla JavaScript (ES6+) |
| **Typography & Icons** | Google Fonts (`Vazirmatn`, `Poppins`), Font Awesome 6 |

---

## Getting Started

### Prerequisites

- **PHP 8.1+** (tested on **PHP 8.3.6**) with the `mysqli` extension enabled
- **MySQL 8.0+** (or compatible MariaDB server)

### Installation & Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/eh3anm/warehouse-mgr.git
   cd warehouse-mgr
   ```

2. **Import the database schema, stored procedures, and seed data**
   ```bash
   mysql -u root -p < database/database.sql
   ```
   This creates the `warehouse_mgr` database, all 8 relational tables, sample records, and all stored procedures.

3. **Configure environment variables**
   ```bash
   cp .env.example .env
   ```
   Update `.env` with your local MySQL credentials:
   ```dotenv
   APP_NAME="سیستم مدیریت انبار و سفارشات"
   APP_ENV=local

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=warehouse_mgr
   DB_USER=root
   DB_PASS=your_password
   ```

4. **Run the application locally**
   ```bash
   php -S 127.0.0.1:8080
   ```
   Then open [`http://127.0.0.1:8080`](http://127.0.0.1:8080) in your browser.

---

## Usage & Database Design

### Typical Workflow
1. **Persons (`pages/person.php`):** Register individuals using their 10-digit National ID, contact phone (`09...`), and email.
2. **Employees & Customers (`pages/employee.php`, `pages/customer.php`):** Assign registered persons as warehouse employees (with role, salary, and assigned warehouse) or customers (with address and tier such as `سطح طلایی` or `vip`).
3. **Categories & Warehouses (`pages/category.php`, `pages/warehouse.php`):** Define product categories and storage warehouses with capacity and location.
4. **Products (`pages/product.php`):** Add inventory products linked to a category and warehouse.
5. **Orders (`pages/order.php`):** Create orders for a customer with date, status (`موفق`, `نامعلوم`, `ناموفق`), and one or more selected products; edit existing orders and line items via the modal.

### Entity-Relationship Diagram

![Entity-Relationship Diagram](docs/ER.png)

---

## Project Structure

```text
warehouse-mgr/
├── assets/
│   ├── css/
│   │   └── app.css                  # Shared RTL styles, grid forms, tables, badges & modals
│   ├── js/
│   │   └── app.js                   # Shared modal open/close & data-* edit record binding
│   └── screenshots/                 # Application screenshots for documentation
│       ├── 01-welcome-hub.png
│       ├── 02-warehouses-management.png
│       ├── 03-products-management.png
│       ├── 04-orders-management.png
│       ├── 05-order-edit-modal.png
│       └── 06-employees-management.png
├── database/
│   └── database.sql                 # MySQL 8.0 schema, seed data & stored procedures
├── docs/
│   └── ER.png                       # Entity-Relationship Diagram
├── pages/
│   ├── category.php                 # Category CRUD module
│   ├── customer.php                 # Customer CRUD module
│   ├── employee.php                 # Employee CRUD module
│   ├── order.php                    # Transactional Order & Order-Items CRUD module
│   ├── person.php                   # Person CRUD module
│   ├── product.php                  # Product CRUD module
│   └── warehouse.php                # Warehouse CRUD module
├── src/
│   ├── bootstrap.php                # App initialization & database error handling
│   ├── config.php                   # .env loader and configuration array
│   ├── Database.php                 # MySQLi wrapper with transactions & procedure draining
│   ├── Helpers.php                  # Escaping, CSRF tokens, PRG flash alerts & validation
│   └── Layout.php                   # Shared RTL page header, navigation bar & footer
├── .env.example                     # Example environment variable configuration
├── .gitignore                       # Git ignore rules (.env, vendor, logs, IDE files)
├── index.php                        # Animated welcome hub entry point
├── LICENSE                          # MIT License
└── README.md                        # Project documentation
```

---

## License & Author

- **License:** Distributed under the [MIT License](LICENSE).
- **Author:** [Ehsan Khodadust (@eh3anm)](https://github.com/eh3anm)