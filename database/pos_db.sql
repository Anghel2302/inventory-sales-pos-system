-- ============================================================
--  Inventory and Sales (POS) System - Database
--  Import this file in phpMyAdmin (it creates `pos_db`).
--  Default accounts:
--    admin        / admin123       (Admin)
--    cashier      / cashier123     (Cashier)
-- ============================================================

DROP DATABASE IF EXISTS pos_db;
CREATE DATABASE pos_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_db;

-- ---------- System users (people who log in) ----------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,    -- User number
  fullname    VARCHAR(100) NOT NULL,             -- Full name
  username    VARCHAR(50)  NOT NULL UNIQUE,      -- Login name
  password    VARCHAR(255) NOT NULL,             -- Hashed password
  role        VARCHAR(30)  NOT NULL,             -- Role that decides which pages the user can open
  status      ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', -- Inactive users cannot log in
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- Date created
) ENGINE=InnoDB;

-- ---------- Settings (name / value pairs) ----------
CREATE TABLE settings (
  name   VARCHAR(50) PRIMARY KEY,                -- Setting name
  value  TEXT                                    -- Setting value
) ENGINE=InnoDB;

-- ---------- Audit log ----------
CREATE TABLE audit_log (
  id          INT AUTO_INCREMENT PRIMARY KEY,    -- Log number
  user_id     INT NULL,                          -- User who did the action
  action      VARCHAR(255) NOT NULL,             -- What was done
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- When it was done
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Product categories ----------
CREATE TABLE categories (
  id    INT AUTO_INCREMENT PRIMARY KEY,          -- Category number
  name  VARCHAR(100) NOT NULL UNIQUE             -- Category name
) ENGINE=InnoDB;

-- ---------- Suppliers ----------
CREATE TABLE suppliers (
  id              INT AUTO_INCREMENT PRIMARY KEY, -- Supplier number
  name            VARCHAR(150) NOT NULL,          -- Supplier / company name
  contact_person  VARCHAR(100) NULL,              -- Contact person
  contact_no      VARCHAR(20)  NULL,              -- Phone number
  address         VARCHAR(255) NULL               -- Address
) ENGINE=InnoDB;

-- ---------- Products ----------
CREATE TABLE products (
  id             INT AUTO_INCREMENT PRIMARY KEY,  -- Product number
  barcode        VARCHAR(50)  NOT NULL UNIQUE,    -- Barcode or product code
  name           VARCHAR(150) NOT NULL,           -- Product name
  category_id    INT NULL,                        -- Category
  unit           VARCHAR(20)  NOT NULL DEFAULT 'pc', -- Unit (pc, pack, kg, bottle)
  cost_price     DECIMAL(10,2) NOT NULL DEFAULT 0, -- Buying price per unit
  selling_price  DECIMAL(10,2) NOT NULL DEFAULT 0, -- Selling price per unit
  stock          INT NOT NULL DEFAULT 0,           -- Quantity on hand
  reorder_level  INT NOT NULL DEFAULT 5,           -- Alert when stock reaches this
  status         ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', -- Inactive products are hidden from the POS
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Sales (one row per receipt) ----------
CREATE TABLE sales (
  id              INT AUTO_INCREMENT PRIMARY KEY, -- Sale number
  invoice_no      VARCHAR(30) NOT NULL UNIQUE,    -- Receipt / invoice number
  user_id         INT NULL,                       -- Cashier who made the sale
  subtotal        DECIMAL(10,2) NOT NULL,         -- Total before discount
  discount_pct    DECIMAL(5,2)  NOT NULL DEFAULT 0, -- Discount percent
  discount        DECIMAL(10,2) NOT NULL DEFAULT 0, -- Discount amount
  total           DECIMAL(10,2) NOT NULL,         -- Amount due (VAT inclusive)
  amount_paid     DECIMAL(10,2) NOT NULL,         -- Amount received
  change_amount   DECIMAL(10,2) NOT NULL,         -- Change given
  payment_method  ENUM('Cash','GCash','Card') NOT NULL DEFAULT 'Cash', -- How the customer paid
  status          ENUM('Completed','Voided') NOT NULL DEFAULT 'Completed', -- Voided sales return stock
  created_at      DATETIME NOT NULL,              -- Date and time of sale
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Items in each sale ----------
CREATE TABLE sale_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,     -- Line number
  sale_id     INT NOT NULL,                       -- Sale this line belongs to
  product_id  INT NOT NULL,                       -- Product sold
  quantity    INT NOT NULL,                       -- Quantity sold
  price       DECIMAL(10,2) NOT NULL,             -- Selling price at the time of sale
  cost        DECIMAL(10,2) NOT NULL,             -- Cost price at the time of sale (for profit)
  line_total  DECIMAL(10,2) NOT NULL,             -- quantity x price
  CONSTRAINT fk_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ---------- Every change in stock ----------
CREATE TABLE stock_movements (
  id           INT AUTO_INCREMENT PRIMARY KEY,    -- Movement number
  product_id   INT NOT NULL,                      -- Product
  type         ENUM('Stock In','Adjustment','Sale','Void') NOT NULL, -- Reason for the change
  quantity     INT NOT NULL,                      -- + adds stock, - removes stock
  supplier_id  INT NULL,                          -- Supplier (for Stock In)
  remarks      VARCHAR(255) NULL,                 -- Notes (DR number, reason for adjustment)
  user_id      INT NULL,                          -- User who recorded it
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- When it happened
  CONSTRAINT fk_mov_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_mov_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  CONSTRAINT fk_mov_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
--  Sample data
-- ============================================================
INSERT INTO users (fullname, username, password, role) VALUES
('Store Owner', 'admin', '$2y$10$1GwXIWt8qjHQSx37z0Fmt..7ioR0WJM3XciR58WVz6G1NLfJlWamO', 'Admin'),
('Jenny Cruz', 'cashier', '$2y$10$go4zjb88NRlI0JwlFyI/oujTRj6AalUtqdwRwhTBJC70T2c8DisoG', 'Cashier');

INSERT INTO settings (name, value) VALUES
('system_name', 'Sari-Sari Mart'),
('store_address', '123 Rizal St., Brgy. San Isidro'),
('vat_rate', '12'),
('receipt_footer', 'Thank you for shopping!');

INSERT INTO categories (name) VALUES ('Beverages'), ('Snacks'), ('Canned Goods'), ('Rice & Noodles'), ('Personal Care'), ('Household');

INSERT INTO suppliers (name, contact_person, contact_no, address) VALUES
('ABC Trading', 'Mario Lim', '09171112222', 'Divisoria, Manila'),
('Metro Wholesale', 'Liza Tan', '09182223333', 'Quezon City');

INSERT INTO products (barcode, name, category_id, unit, cost_price, selling_price, stock, reorder_level) VALUES
('4800016644504', 'Bottled Water 500ml',       1, 'bottle', 9.00,  15.00, 48, 12),
('4800024550017', 'Cola 1.5L',                 1, 'bottle', 58.00, 75.00, 20, 6),
('4800092110017', 'Instant Coffee 3-in-1',     1, 'sachet', 7.50,  10.00, 100, 20),
('4800016030017', 'Potato Chips 60g',          2, 'pack',  22.00, 30.00, 30, 10),
('4800194110016', 'Chocolate Bar',             2, 'pc',    18.00, 25.00, 4, 8),
('4800047810013', 'Corned Beef 150g',          3, 'can',   32.00, 42.00, 24, 8),
('4800249100016', 'Sardines 155g',             3, 'can',   19.00, 26.00, 36, 12),
('4800016130014', 'Instant Noodles Chicken',   4, 'pack',  11.00, 15.00, 60, 20),
('4800361350017', 'Rice 1kg',                  4, 'kg',    48.00, 58.00, 3, 10),
('4800888100017', 'Shampoo Sachet',            5, 'sachet', 6.00,  8.00, 80, 20),
('4800888200014', 'Bath Soap 90g',             5, 'pc',    28.00, 38.00, 15, 6),
('4800417100012', 'Dishwashing Liquid 250ml',  6, 'bottle', 35.00, 45.00, 10, 5);

-- two sample sales from yesterday and today
INSERT INTO sales (invoice_no, user_id, subtotal, discount_pct, discount, total, amount_paid, change_amount, payment_method, created_at) VALUES
('INV-000001', 2, 135.00, 0, 0, 135.00, 200.00, 65.00, 'Cash',  NOW() - INTERVAL 1 DAY),
('INV-000002', 2,  84.00, 0, 0,  84.00,  84.00,  0.00, 'GCash', NOW() - INTERVAL 2 HOUR);
INSERT INTO sale_items (sale_id, product_id, quantity, price, cost, line_total) VALUES
(1, 2, 1, 75.00, 58.00, 75.00), (1, 4, 2, 30.00, 22.00, 60.00),
(2, 6, 2, 42.00, 32.00, 84.00);
INSERT INTO stock_movements (product_id, type, quantity, remarks, user_id) VALUES
(2, 'Sale', -1, 'INV-000001', 2), (4, 'Sale', -2, 'INV-000001', 2), (6, 'Sale', -2, 'INV-000002', 2),
(1, 'Stock In', 48, 'Opening stock', 1);

