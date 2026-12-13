# Inventory System

A simple multi-user stock management web app built with **PHP**, **MySQL**, and vanilla **HTML/CSS/JavaScript**. It is designed to run locally on **XAMPP**.

Each user signs up for their own account and manages a private inventory of products. Every product query is scoped by `user_id`, so users can only see and edit their own items.

## Features

- User sign up, login, and logout (passwords hashed with `password_hash`)
- Session-protected dashboard that redirects unauthenticated users to the login page
- Add, edit, delete, and quick-adjust stock quantity for items
- Search by SKU or item name
- Filter by stock level: all, available, low stock (5 or fewer), or out of stock
- Sort by newest, oldest, name, quantity, or price
- Low-stock rows are highlighted automatically
- Prepared statements (PDO) throughout to guard against SQL injection

## Tech Stack

| Layer    | Technology                     |
| -------- | ------------------------------ |
| Server   | PHP 8+ (uses `never` return type and `declare(strict_types=1)`) |
| Database | MySQL / MariaDB (via XAMPP)    |
| Frontend | HTML, CSS, JavaScript (no frameworks) |

## Requirements

- [XAMPP](https://www.apachefriends.org/) with **PHP 8.1 or newer** (the `never` return type in `config.php` requires 8.1+)
- A modern web browser

## Installation

### 1. Download the project

Clone the repository or download it as a ZIP


### 2. Copy it into XAMPP's `htdocs`

Place the project folder here so the final path looks like this:

```
C:\xampp\htdocs\inventorysystem
```

(On macOS/Linux, use `/Applications/XAMPP/htdocs/` or `/opt/lampp/htdocs/`.)

### 3. Start Apache and MySQL

Open the **XAMPP Control Panel** and click **Start** next to both **Apache** and **MySQL**.

### 4. Import the database

1. Go to [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Click the **Import** tab
3. Choose the file `database/inventory.sql`
4. Click **Import**

This creates the `inventory_demo` database with the `users` and `products` tables.

> **Already have data?** Back up your existing database before importing, and migrate any existing products to the new schema (products now require a `user_id`).

### 5. Check the database settings

Open `config.php` and confirm the credentials match your XAMPP setup:

```php
$host   = 'localhost';
$dbname = 'inventory_demo';
$dbuser = 'root';
$dbpass = '';   // default XAMPP MySQL password is blank
```

Change these only if you have customized your MySQL setup.

### 6. Open the app

Visit:

- [http://localhost/inventorysystem/auth.html](http://localhost/inventorysystem/auth.html) to sign up or log in
- [http://localhost/inventorysystem/](http://localhost/inventorysystem/) to go to the dashboard (you'll be redirected to login if you aren't signed in)

Create an account on the **Sign up** tab (password must be at least 8 characters) and start adding items.

## Project Structure

```
inventorysystem/
├── auth.html            # Login / sign up page
├── auth.php             # Auth API: session, signup, login, logout
├── index.php            # Dashboard (requires login)
├── api.php              # Inventory API: GET, POST, PUT, PATCH, DELETE
├── config.php           # Database connection, session setup, helpers
├── style.css            # Styles
├── database/
│   └── inventory.sql    # Database schema
└── README.md
```

> `index.html` is an older static version of the dashboard. The active dashboard is `index.php`, which checks the session before rendering. You can safely remove `index.html` if you don't need it.

## API Overview

All endpoints return JSON. `api.php` requires an active login session.

### Authentication (`auth.php`)

| Method | Endpoint                | Description                |
| ------ | ----------------------- | -------------------------- |
| GET    | `auth.php?action=session` | Check the current session |
| POST   | `auth.php?action=signup`  | Create an account          |
| POST   | `auth.php?action=login`   | Log in                     |
| POST   | `auth.php?action=logout`  | Log out                    |

### Inventory (`api.php`)

| Method | Description                                              | Parameters                                   |
| ------ | -------------------------------------------------------- | -------------------------------------------- |
| GET    | List items                                               | `search`, `stock` (`all`/`low`/`available`/`out`), `sort` |
| POST   | Add an item                                              | JSON body: `sku`, `name`, `quantity`, `price` |
| PUT    | Update an item                                           | JSON body: `id`, `sku`, `name`, `quantity`, `price` |
| PATCH  | Adjust stock by an amount (never goes below 0)           | JSON body: `id`, `delta`                      |
| DELETE | Delete an item                                           | `?id=<item id>`                              |

## Troubleshooting

| Problem | Fix |
| ------- | --- |
| "Database connection failed" | Make sure MySQL is running in XAMPP, the database was imported, and `config.php` credentials are correct. |
| Port 80 or 3306 already in use | Stop the conflicting program (e.g. Skype, IIS, another MySQL), or change the port in the XAMPP Control Panel → Config. |
| Blank page or PHP parse error | Check that your XAMPP PHP version is 8.1 or newer. |
| Redirected to login repeatedly | Make sure cookies are enabled in your browser and that you're accessing the app via `localhost`. |
| 404 Not Found | Confirm the folder is named `inventorysystem` and sits directly inside `htdocs`. |

## Security Notes

This project is intended for local development and learning. Before deploying it anywhere public:

- Set a strong password for the MySQL `root` user, or create a dedicated database user with limited privileges
- Serve the app over HTTPS
- Consider adding login rate-limiting and CSRF protection
- Do not commit real database credentials to GitHub


