/*
  # Food Ordering Website Database Schema
  
  1. Database Tables
    - `users` - Customer and admin user accounts
    - `products` - Food items with details and pricing
    - `orders` - Customer orders with status tracking
    - `order_items` - Individual items within orders
    - `delivery_personnel` - Available delivery staff
    - `specials` - Daily specials for homepage
    
  2. Features
    - User authentication with encrypted passwords
    - Order tracking with status updates
    - Automatic delivery assignment
    - Admin content management
*/

CREATE DATABASE IF NOT EXISTS food_ordering;
USE food_ordering;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    available BOOLEAN DEFAULT true,
    featured BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Delivery personnel table
CREATE TABLE IF NOT EXISTS delivery_personnel (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    available_status BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('processing', 'delivering', 'done', 'cancelled') DEFAULT 'processing',
    payment_method ENUM('card', 'cash') NOT NULL,
    delivery_personnel_id INT NULL,
    delivery_address TEXT,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (delivery_personnel_id) REFERENCES delivery_personnel(id)
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Daily specials table
CREATE TABLE IF NOT EXISTS specials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES 
('Admin', 'admin@foodorder.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample delivery personnel
INSERT INTO delivery_personnel (name, phone, available_status) VALUES 
('John Doe', '+94771234567', true),
('Jane Smith', '+94771234568', true),
('Mike Johnson', '+94771234569', true);

-- Insert sample products
INSERT INTO products (name, description, price, image_url, available, featured) VALUES 
('Chicken Burger', 'Juicy grilled chicken burger with fresh lettuce and tomato', 850.00, 'https://images.pexels.com/photos/1639557/pexels-photo-1639557.jpeg', true, true),
('Pizza Margherita', 'Classic Italian pizza with fresh mozzarella and basil', 1200.00, 'https://images.pexels.com/photos/315755/pexels-photo-315755.jpeg', true, true),
('Beef Tacos', 'Three soft tacos filled with seasoned ground beef', 950.00, 'https://images.pexels.com/photos/4958792/pexels-photo-4958792.jpeg', true, false),
('Caesar Salad', 'Fresh romaine lettuce with parmesan and croutons', 650.00, 'https://images.pexels.com/photos/2097090/pexels-photo-2097090.jpeg', true, true),
('Grilled Salmon', 'Fresh Atlantic salmon with lemon and herbs', 1450.00, 'https://images.pexels.com/photos/1639562/pexels-photo-1639562.jpeg', true, false),
('Pasta Carbonara', 'Creamy pasta with bacon and parmesan cheese', 1100.00, 'https://images.pexels.com/photos/1279330/pexels-photo-1279330.jpeg', true, true),
('Chocolate Cake', 'Rich chocolate cake with chocolate frosting', 450.00, 'https://images.pexels.com/photos/291528/pexels-photo-291528.jpeg', true, false),
('Fresh Juice', 'Freshly squeezed orange juice', 280.00, 'https://images.pexels.com/photos/96974/pexels-photo-96974.jpeg', true, false);

-- Insert sample specials
INSERT INTO specials (title, description, image_url, active) VALUES 
('Today\'s Special: Grilled Fish Combo', 'Fresh grilled fish with rice, salad and soup - Only Rs. 1,299', 'https://images.pexels.com/photos/1640777/pexels-photo-1640777.jpeg', true),
('Weekend Special: BBQ Platter', 'Mixed BBQ platter for 2 people - Special price Rs. 2,499', 'https://images.pexels.com/photos/1639556/pexels-photo-1639556.jpeg', true);