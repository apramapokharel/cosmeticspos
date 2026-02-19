-- Create database
CREATE DATABASE IF NOT EXISTS cosmetic_pos;
USE cosmetic_pos;

-- Users table (plain text passwords for simplicity)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    stock INT DEFAULT 0,
    brand VARCHAR(50),
    icon VARCHAR(10),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Add vendors table
CREATE TABLE IF NOT EXISTS vendors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add discount fields to products and orders
ALTER TABLE products 
ADD COLUMN vendor_id INT NULL,
ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT 0,
ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0,
ADD FOREIGN KEY (vendor_id) REFERENCES vendors(id);

ALTER TABLE orders 
ADD COLUMN overall_discount_percent DECIMAL(5,2) DEFAULT 0,
ADD COLUMN overall_discount_amount DECIMAL(10,2) DEFAULT 0,
ADD COLUMN final_total DECIMAL(10,2) NOT NULL DEFAULT 0;

ALTER TABLE order_items 
ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT 0,
ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0,
ADD COLUMN discounted_price DECIMAL(10,2) NOT NULL,
ADD COLUMN final_total DECIMAL(10,2) NOT NULL;

-- Insert some sample vendors
INSERT INTO vendors (name) VALUES 
('Luxury Beauty'),
('Cover Plus'),
('Matte Finish'),
('Color Pop'),
('Shine On'),
('Lash Queen'),
('Rainbow Colors'),
('Precision Line'),
('Blush Bloom'),
('Summer Glow'),
('Clean Skin'),
('Pure Care'),
('Hydra Plus'),
('Nail Pro'),
('Pro Tools'),
('Blend Master'),
('Beauty View'),
('Eau de Parfum'),
('Silky Smooth');
-- Orders table
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    tax DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(20) NOT NULL,
    cash_received DECIMAL(10,2),
    change_amount DECIMAL(10,2),
    staff_id INT NOT NULL,
    customer_id INT NULL,
    customer_name VARCHAR(100) NULL,
    customer_email VARCHAR(100) NULL,
    customer_phone VARCHAR(20) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Insert SUPER USER (plain text password!)
INSERT INTO users (username, password, full_name, role) VALUES 
('admin', 'admin123', 'Cosmetic Shop Manager', 'admin'),
('aprama', 'aprama123', 'Aprama', 'staff'),
('staff2', 'staff123', 'Staff', 'staff');

-- Insert sample cosmetic products
INSERT INTO products (name, price, category, stock, brand, icon) VALUES
('Foundation - Natural Beige', 24.99, 'face', 25, 'Luxury Beauty', '💄'),
('Concealer - Medium', 18.50, 'face', 30, 'Cover Plus', '✨'),
('Setting Powder', 22.75, 'face', 20, 'Matte Finish', '🌸'),
('Lipstick - Red Velvet', 16.99, 'lips', 40, 'Color Pop', '👄'),
('Lip Gloss - Clear', 12.50, 'lips', 35, 'Shine On', '💋'),
('Mascara - Black', 14.25, 'eyes', 28, 'Lash Queen', '👁️'),
('Eyeshadow Palette', 32.99, 'eyes', 15, 'Rainbow Colors', '🎨'),
('Eyeliner - Liquid', 15.75, 'eyes', 22, 'Precision Line', '✏️'),
('Blush - Rose Pink', 19.99, 'cheeks', 18, 'Blush Bloom', '🌺'),
('Bronzer - Sun Kissed', 21.50, 'cheeks', 16, 'Summer Glow', '☀️'),
('Makeup Remover', 11.25, 'skincare', 50, 'Clean Skin', '🧴'),
('Facial Cleanser', 14.99, 'skincare', 45, 'Pure Care', '🧼'),
('Moisturizer SPF 30', 28.50, 'skincare', 30, 'Hydra Plus', '💧'),
('Nail Polish - Red', 8.99, 'nails', 60, 'Nail Pro', '💅'),
('Nail Polish - Nude', 8.99, 'nails', 55, 'Nail Pro', '💅'),
('Makeup Brushes Set', 34.99, 'tools', 12, 'Pro Tools', '🖌️'),
('Makeup Sponge', 6.50, 'tools', 40, 'Blend Master', '🧽'),
('Compact Mirror', 9.99, 'tools', 25, 'Beauty View', '🪞'),
('Perfume - Floral', 49.99, 'fragrance', 10, 'Eau de Parfum', '🌷'),
('Body Lotion', 16.75, 'body', 38, 'Silky Smooth', '🧴');
