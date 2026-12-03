"""
Automated SQL schema, seed data, foreign-key, and transactional integrity test.
Translates MySQL DDL from database/ecommerce.sql into SQLite (PRAGMA foreign_keys=ON)
to verify relational integrity, >=50 products, order math, and inventory deduction.
"""

import os
import re
import sqlite3

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SQL_PATH = os.path.join(ROOT, "database", "ecommerce.sql")


def mysql_to_sqlite(sql_text: str) -> str:
    # Remove MySQL-only header statements
    out_lines = []
    for line in sql_text.splitlines():
        s = line.strip()
        if s.startswith("CREATE DATABASE") or s.startswith("USE ") or s.startswith("SET FOREIGN_KEY_CHECKS"):
            continue
        out_lines.append(line)
    sql = "\n".join(out_lines)

    # Remove backticks
    sql = sql.replace("`", "")

    # Strip ENGINE=... table suffix
    sql = re.sub(r"\)\s*ENGINE=InnoDB[^;]*;", ");", sql)

    # Convert column attributes to SQLite equivalents
    sql = re.sub(r"\bINT\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT", "INTEGER", sql, flags=re.IGNORECASE)
    sql = re.sub(r"\bINT\s+UNSIGNED\b", "INTEGER", sql, flags=re.IGNORECASE)
    sql = re.sub(r"\bDECIMAL\(\d+,\s*\d+\)", "REAL", sql, flags=re.IGNORECASE)
    sql = re.sub(r"\bENUM\([^)]+\)", "TEXT", sql, flags=re.IGNORECASE)
    sql = re.sub(r"\bON UPDATE CURRENT_TIMESTAMP\b", "", sql, flags=re.IGNORECASE)
    sql = re.sub(r"\bUNIQUE KEY\s+\w+\s*\(", "UNIQUE (", sql, flags=re.IGNORECASE)
    sql = re.sub(r",\s*KEY\s+\w+\s*\([^)]+\)", "", sql, flags=re.IGNORECASE)
    sql = re.sub(r"\bON UPDATE\s+(?:CASCADE|RESTRICT|SET NULL)", "", sql, flags=re.IGNORECASE)

    # Remove standalone PRIMARY KEY (id) when id is already INTEGER PRIMARY KEY
    # Convert "id INTEGER," + "PRIMARY KEY (id)," -> "id INTEGER PRIMARY KEY AUTOINCREMENT,"
    sql = re.sub(r"\bid INTEGER,\s*", "id INTEGER PRIMARY KEY AUTOINCREMENT,\n  ", sql)
    sql = re.sub(r",\s*PRIMARY KEY\s*\(id\)", "", sql)

    return sql


def run_tests() -> None:
    with open(SQL_PATH, "r", encoding="utf-8") as f:
        raw_sql = f.read()

    sqlite_sql = mysql_to_sqlite(raw_sql)
    conn = sqlite3.connect(":memory:")
    conn.execute("PRAGMA foreign_keys = ON;")
    cur = conn.cursor()
    cur.executescript(sqlite_sql)

    # 1. Verify all 10 tables exist
    tables = {
        r[0]
        for r in cur.execute(
            "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"
        ).fetchall()
    }
    expected_tables = {
        "admins", "sellers", "staff", "users", "categories",
        "products", "inventory", "cart", "orders", "order_items",
    }
    missing = expected_tables - tables
    assert not missing, f"Missing tables: {missing}"

    # 2. Verify >= 50 active products and 1-to-1 inventory rows
    total_products = cur.execute("SELECT COUNT(*) FROM products WHERE status = 'active'").fetchone()[0]
    assert total_products >= 50, f"Expected >= 50 active products, got {total_products}"

    orphans = cur.execute(
        "SELECT COUNT(*) FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE i.id IS NULL"
    ).fetchone()[0]
    assert orphans == 0, f"Found {orphans} products without inventory rows"

    # 3. Verify all sample SVG images referenced in DB exist on disk
    img_paths = [r[0] for r in cur.execute("SELECT image_url FROM products").fetchall()]
    for rel_path in img_paths:
        full_img = os.path.join(ROOT, rel_path.replace("/", os.sep))
        assert os.path.isfile(full_img), f"Missing product image file: {full_img}"

    # 4. Reconcile order subtotals against order_items
    discrepancies = cur.execute("""
        SELECT o.order_number, o.subtotal, COALESCE(SUM(oi.line_total), 0) AS items_sum
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        GROUP BY o.id
        HAVING ABS(o.subtotal - items_sum) > 0.01
    """).fetchall()
    assert not discrepancies, f"Order total discrepancies found: {discrepancies}"

    # 5. Simulate Cart -> Checkout -> Stock Deduction transaction
    prod_id = 1
    before_stock = cur.execute("SELECT stock_quantity FROM inventory WHERE product_id = ?", (prod_id,)).fetchone()[0]
    cur.execute("INSERT INTO cart (user_id, product_id, quantity) VALUES (1, ?, 2)", (prod_id,))
    unit_price = cur.execute(
        "SELECT COALESCE(discount_price, price) FROM products WHERE id = ?", (prod_id,)
    ).fetchone()[0]
    line_total = round(unit_price * 2, 2)
    tax = round(line_total * 0.10, 2)
    total = round(line_total + tax, 2)

    cur.execute("""
        INSERT INTO orders (order_number, user_id, assigned_staff_id, subtotal, tax_amount, shipping_amount, total_amount,
                            payment_method, payment_status, order_status, shipping_name, shipping_phone,
                            shipping_address, shipping_city, shipping_state, shipping_postal)
        VALUES ('ORD-TEST-999', 1, 1, ?, ?, 0.0, ?, 'card', 'paid', 'confirmed',
                'Ananya Sharma', '+91-9830033001', '42 Park Avenue', 'Bengaluru', 'Karnataka', '560038')
    """, (line_total, tax, total))
    new_order_id = cur.lastrowid
    cur.execute("""
        INSERT INTO order_items (order_id, product_id, seller_id, product_name, unit_price, quantity, line_total, item_status)
        VALUES (?, ?, 1, 'AeroSound ANC Wireless Headphones', ?, 2, ?, 'pending')
    """, (new_order_id, prod_id, unit_price, line_total))
    cur.execute("UPDATE inventory SET stock_quantity = stock_quantity - 2 WHERE product_id = ?", (prod_id,))
    cur.execute("DELETE FROM cart WHERE user_id = 1")
    after_stock = cur.execute("SELECT stock_quantity FROM inventory WHERE product_id = ?", (prod_id,)).fetchone()[0]
    assert after_stock == before_stock - 2, "Inventory deduction failed"

    # 6. Verify CHECK constraint rejects negative stock
    neg_rejected = False
    try:
        cur.execute("UPDATE inventory SET stock_quantity = -1 WHERE product_id = ?", (prod_id,))
    except sqlite3.IntegrityError:
        neg_rejected = True
    assert neg_rejected, "CHECK constraint failed to block negative inventory"

    # 7. Verify FK constraint rejects orphan cart item
    fk_rejected = False
    try:
        cur.execute("INSERT INTO cart (user_id, product_id, quantity) VALUES (9999, 1, 1)")
    except sqlite3.IntegrityError:
        fk_rejected = True
    assert fk_rejected, "Foreign key constraint failed to block invalid user_id"

    conn.close()
    print(f"PASS: 10 tables verified, {total_products} active products + SVGs verified, order math reconciled, cart/checkout/stock constraints passed.")


if __name__ == "__main__":
    run_tests()
