CREATE DATABASE IF NOT EXISTS shopandgo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopandgo;
CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE products (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL,
 description TEXT NOT NULL, category VARCHAR(80) NOT NULL,
 price DECIMAL(10,2) NOT NULL, stock INT NOT NULL DEFAULT 0,
 emoji VARCHAR(12) NOT NULL DEFAULT '📦', active TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE orders (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL,
 total DECIMAL(10,2) NOT NULL, status VARCHAR(40) NOT NULL DEFAULT 'En préparation',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE order_items (
 id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL,
 product_id INT NOT NULL, product_name VARCHAR(160) NOT NULL,
 quantity INT NOT NULL, unit_price DECIMAL(10,2) NOT NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id),
 FOREIGN KEY(product_id) REFERENCES products(id)
);
INSERT INTO products(name,description,category,price,stock,emoji) VALUES
('Casque audio Nova','Un son immersif et un confort longue durée.','High-tech',59.90,18,'🎧'),
('Montre connectée Pulse','Suivez votre activité et vos notifications.','High-tech',89.00,12,'⌚'),
('Sac urbain Atlas','Un sac pratique pour tous les jours.','Accessoires',39.50,25,'🎒'),
('Lampe design Halo','Une lumière douce pour votre espace.','Maison',29.90,20,'💡'),
('Baskets Street','Un style confortable au quotidien.','Mode',64.90,14,'👟'),
('Gourde isotherme','Gardez vos boissons à température.','Accessoires',19.90,30,'🥤');
