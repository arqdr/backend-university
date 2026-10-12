SET NAMES utf8mb4;
GRANT SELECT, INSERT, UPDATE, DELETE ON appDB.* TO 'user'@'%';
USE appDB;
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    CONSTRAINT chk_product_price CHECK (price >= 0),
    CONSTRAINT fk_product_category FOREIGN KEY (category_id)
        REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO categories (name) VALUES ('Напитки'), ('Продукты')
ON DUPLICATE KEY UPDATE name=VALUES(name);
INSERT INTO products (name, price, category_id)
SELECT 'Кофе', 350.00, id FROM categories WHERE name='Напитки'
AND NOT EXISTS (SELECT 1 FROM products WHERE name='Кофе');
INSERT INTO products (name, price, category_id)
SELECT 'Хлеб', 60.00, id FROM categories WHERE name='Продукты'
AND NOT EXISTS (SELECT 1 FROM products WHERE name='Хлеб');
