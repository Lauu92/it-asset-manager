<div align="center">

# 🖥️ IT Asset Manager

**Full-stack CRUD application for managing IT inventory**

Track laptops, monitors, servers, licenses and more across your organization.

[![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

</div>

---

## 📋 About

A clean, production-style inventory management system built with **PHP** (backend API) and **vanilla JavaScript** (frontend SPA). Designed to demonstrate full-stack fundamentals with a strong focus on **best practices**, **security**, and **clean architecture**.

> Built as a portfolio project to showcase PHP + JavaScript proficiency with real-world patterns.

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| **Backend** | PHP 8.1+, PDO, Composer (PSR-4 autoload) |
| **Frontend** | Vanilla JavaScript (ES Modules), HTML5, CSS3 |
| **Database** | MySQL 8.0+ / MariaDB 10.4+ |
| **Server** | Apache (XAMPP) |

---

## ✨ Features

- **Full CRUD** — Create, read, update and delete IT assets
- **Filtering** — Filter by asset status (available, in use, repair, retired) and type (laptop, monitor, server, etc.)
- **REST-like API** — JSON responses with standardized structure
- **Input validation** — Server-side validation with detailed error messages
- **Security** — Prepared statements (SQL injection), input sanitization (XSS), CORS headers
- **Responsive UI** — Clean, professional interface that works on desktop and mobile
- **Duplicate detection** — Prevents duplicate serial numbers

---

## 🏗️ Architecture

The project follows a **layered architecture** with clear separation of concerns:

```
it-asset-manager/
│
├── 📁 database/
│   └── schema.sql                  # Database setup + sample data
│
├── 📁 public/                      # Frontend (served to browser)
│   ├── index.html                  # Single-page application
│   ├── 📁 css/
│   │   └── styles.css              # Design system with CSS variables
│   └── 📁 js/
│       ├── app.js                  # Entry point — event handling & orchestration
│       ├── api.js                  # API layer — fetch wrapper & endpoints
│       └── ui.js                   # UI layer — DOM rendering & manipulation
│
├── 📁 src/                         # Backend (PHP classes, PSR-4)
│   ├── 📁 Config/
│   │   └── Database.php            # PDO connection (Singleton)
│   ├── 📁 Controllers/
│   │   └── AssetController.php     # HTTP request handling (thin controller)
│   ├── 📁 Models/
│   │   └── Asset.php               # Database queries (prepared statements)
│   └── 📁 Helpers/
│       ├── Response.php            # Standardized JSON responses
│       └── Validator.php           # Input validation & sanitization
│
├── api.php                         # API entry point / router
├── composer.json                   # PSR-4 autoload config
├── .htaccess                       # Apache security rules
└── .gitignore
```

### Data Flow

```
Browser (JS)  →  fetch()  →  api.php (Router)  →  Controller  →  Model  →  MySQL
                                                      ↓
Browser (JS)  ←  render()  ←  JSON Response  ←  Controller  ←  Model  ←  MySQL
```

---

## 🚀 Getting Started

### Prerequisites

- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP 8.1+)
- [Composer](https://getcomposer.org/)

### Installation

**1. Clone the repository**

```bash
git clone https://github.com/YOUR_USERNAME/it-asset-manager.git
```

**2. Move to XAMPP htdocs**

```bash
cp -r it-asset-manager C:/xampp/htdocs/
```

**3. Create the database**

Open [phpMyAdmin](http://localhost/phpmyadmin), go to the **Import** tab, and import `database/schema.sql`.

This creates the database, table, and inserts 10 sample assets for testing.

**4. Install autoloader**

```bash
cd C:/xampp/htdocs/it-asset-manager
composer dump-autoload
```

**5. Configure database** *(only if your setup differs from XAMPP defaults)*

Edit `src/Config/Database.php`:

```php
private const HOST     = 'localhost';
private const DB_NAME  = 'it_asset_manager';
private const USERNAME = 'root';
private const PASSWORD = '';
```

**6. Open the app**

```
http://localhost/it-asset-manager/public/
```

---

## 📡 API Reference

Base URL: `/api.php`

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `?action=list` | List all assets |
| `GET` | `?action=list&status=available&type=laptop` | List with filters |
| `GET` | `?action=get&id=1` | Get single asset |
| `POST` | `?action=create` | Create new asset |
| `PUT` | `?action=update&id=1` | Update asset (partial) |
| `DELETE` | `?action=delete&id=1` | Delete asset |

### Request body example

```json
{
  "asset_type": "laptop",
  "brand": "Dell",
  "model": "Latitude 5540",
  "serial_number": "DL-2024-011",
  "assigned_to": "Laura García",
  "status": "in_use",
  "purchase_date": "2024-08-01",
  "notes": "i7 13th Gen, 16GB RAM, 512GB SSD"
}
```

### Response format

All endpoints return a consistent JSON structure:

```json
// Success
{ "success": true, "data": { ... } }

// Error
{ "success": false, "error": "Error message here" }
```

---

## ✅ Best Practices

### 🐘 PHP

| Practice | Implementation |
|----------|---------------|
| **Strict typing** | `declare(strict_types=1)` in every file |
| **Type hints** | All parameters and return types declared |
| **SQL injection prevention** | PDO with named prepared statements |
| **XSS prevention** | `htmlspecialchars()` on all user output |
| **PSR-12** | Code style follows PHP-FIG standard |
| **PSR-4 autoload** | Class loading via Composer |
| **Namespaces** | `App\Models`, `App\Controllers`, etc. |
| **Dependency Injection** | Controller receives Model, Model receives PDO |
| **Single Responsibility** | Each class has one job |
| **Whitelist validation** | Only allowed fields can be updated |

### ⚡ JavaScript

| Practice | Implementation |
|----------|---------------|
| **ES Modules** | `import`/`export` for code separation |
| **const by default** | `let` only when reassignment is needed |
| **Async/await** | All API calls with `try`/`catch` |
| **Event delegation** | Single listener on table for all buttons |
| **Template literals** | Clean HTML rendering with `${}` |
| **Destructuring** | Clean data extraction from objects |
| **Optional chaining** | `?.` for nullable field access |
| **Nullish coalescing** | `??` for default values |
| **Module scope** | No global variables |
| **JSDoc** | Documentation on all functions |

### 🔒 Security

- Prepared statements prevent **SQL injection**
- `htmlspecialchars()` prevents **XSS**
- CORS headers configured
- Input validation on all endpoints (type, length, format)
- Duplicate serial number detection
- Whitelist approach for updatable fields
- Directory listing disabled via `.htaccess`

---

## 📄 License

This project is licensed under the [MIT License](LICENSE).

---

<div align="center">

Built with ❤️ using PHP & JavaScript

</div>
