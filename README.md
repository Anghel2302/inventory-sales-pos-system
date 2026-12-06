# 🛒 Inventory and Sales (POS) System (PHP + MySQL) — Free Capstone / Thesis Reference

A complete, working **Point of Sale and Inventory System** for small stores: barcode-ready POS checkout, stock in, low-stock alerts, receipts, voids and sales reports.
Comes with a **Chapter 1–5 documentation template**, ERD, DFD, flowchart, and user manual.
Free to use as a **reference or starting point** for your capstone or thesis project.

![Dashboard](screenshots/02-dashboard.png)

## ⬇️ Download

Click the green **Code** button → **Download ZIP**, then extract it. Everything (code, database, documentation) is inside.

## ✨ Features

| Module | What it does |
|---|---|
| 🧾 POS Checkout | Search or scan a barcode, build the cart, apply discount, take cash / GCash / card, print receipt |
| 📦 Products | Barcode, category, unit, cost and selling price, stock, reorder level |
| 📥 Stock In | Receive deliveries from suppliers, adjust stock, full stock movement history |
| ⚠️ Low Stock | Products at or below their reorder level, shown on the dashboard |
| 🧮 Sales | Sales history, reprint receipts, void a sale (stock goes back automatically) |
| 📈 Reports | Sales per day, top products, sales per cashier, gross profit, inventory value |
| 🛡️ Admin | User accounts with roles, system settings, audit log of every action |

Security basics are built in: prepared statements (no SQL injection), output escaping (no XSS), CSRF tokens on every form, hashed passwords and role-based access.

## 🛠️ Installation (XAMPP)

1. Install **[XAMPP](https://www.apachefriends.org/)** and start **Apache** and **MySQL**.
2. Copy the `source-code/pos` folder to `C:\xampp\htdocs\`.
3. Open **http://localhost/phpmyadmin** → **Import** → choose `database/pos_db.sql` → **Import**.
4. Open **http://localhost/pos**.

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Cashier | `cashier` | `cashier123` |

> Works offline: Bootstrap and icons are included, so no internet is needed during your defense.

## 📁 What's inside

```
source-code/pos/   PHP source code (copy this to htdocs)
database/pos_db.sql   Database with sample data
documentation/
  Chapter-1-to-5-Template.docx / .pdf   Editable thesis template with guide notes
  User-Manual.docx / .pdf               Step-by-step user manual
  diagrams/                             ERD, Context Diagram, DFD Level 1, System Flowchart
screenshots/             Screens of every main page
```

## 📝 About the documentation template

The template already contains the system-specific parts (objectives, scope, ERD, DFD, flowchart, data dictionary, tools, test cases). Parts that **must be your own** are marked with yellow **GUIDE** boxes:

- Background of the study → interview **your** target organization
- Chapter 2 (Related Literature and Studies) → write from **real sources you actually read**
- Evaluation results → use **your own** survey data

## ⚠️ Please use this responsibly

This project is meant to help you **learn and build faster**, not to be submitted as-is. Your panel will ask you to explain the code and the database, so study how it works:

- Understand every module before your defense (start with `pos.php` and `stock.php`)
- Customize it for your target organization and add your own features
- Follow your school's rules on using reference code

## 🧰 Built with

PHP 8 · MySQL / MariaDB · Bootstrap 5 · Bootstrap Icons · Vanilla JavaScript

## 📜 License

MIT, free for personal and educational use. See [LICENSE](LICENSE).

---

⭐ If this helped you, give the repo a star and follow the channel for more free thesis systems!
