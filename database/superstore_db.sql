CREATE DATABASE IF NOT EXISTS superstore_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE superstore_db;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mobile VARCHAR(20),
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
  address TEXT,
  city VARCHAR(100),
  state VARCHAR(100),
  pincode VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT,
  image VARCHAR(255),
  status ENUM('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED,
  name VARCHAR(180) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  brand VARCHAR(100),
  description TEXT,
  specifications TEXT,
  price DECIMAL(10,2) NOT NULL,
  original_price DECIMAL(10,2),
  discount DECIMAL(5,2) DEFAULT 0,
  rating DECIMAL(2,1) DEFAULT 0,
  stock INT UNSIGNED DEFAULT 0,
  status ENUM('active','inactive') DEFAULT 'active',
  featured TINYINT(1) DEFAULT 0,
  trending TINYINT(1) DEFAULT 0,
  is_new TINYINT(1) DEFAULT 0,
  image VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED,
  session_id VARCHAR(128),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlists (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED,
  session_id VARCHAR(128),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wishlist_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  UNIQUE KEY (wishlist_id, product_id),
  FOREIGN KEY (wishlist_id) REFERENCES wishlists(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  full_name VARCHAR(100),
  mobile VARCHAR(20),
  house VARCHAR(200),
  street TEXT,
  city VARCHAR(100),
  state VARCHAR(100),
  pincode VARCHAR(20),
  is_default TINYINT(1) DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(30) NOT NULL UNIQUE,
  user_id INT UNSIGNED,
  customer_name VARCHAR(100),
  email VARCHAR(150),
  mobile VARCHAR(20),
  shipping_address TEXT,
  subtotal DECIMAL(10,2),
  discount DECIMAL(10,2) DEFAULT 0,
  delivery_charge DECIMAL(10,2) DEFAULT 0,
  total_amount DECIMAL(10,2),
  payment_method VARCHAR(50),
  payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  order_status ENUM('pending','confirmed','processing','shipped','out_for_delivery','delivered','cancelled','returned') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED,
  product_name VARCHAR(180),
  price DECIMAL(10,2),
  quantity INT UNSIGNED,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  method VARCHAR(50),
  transaction_id VARCHAR(150),
  amount DECIMAL(10,2),
  status ENUM('pending','success','failed','refunded') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  discount_percent DECIMAL(5,2) NOT NULL,
  minimum_amount DECIMAL(10,2) DEFAULT 0,
  maximum_discount DECIMAL(10,2),
  expiry_date DATE,
  status ENUM('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED,
  customer_name VARCHAR(100),
  rating TINYINT UNSIGNED NOT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  email VARCHAR(150),
  mobile VARCHAR(20),
  subject VARCHAR(180),
  message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT
) ENGINE=InnoDB;

CREATE TABLE admin_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED,
  action VARCHAR(100) NOT NULL,
  details TEXT,
  ip_address VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO users (full_name,email,mobile,password,role) VALUES
('SUPERSTORE Admin','admin@superstore.com','9999999999','$2y$12$0vIq9Vcr5x5wB9O.Ha5PMe9bcJJdw/bxdjhXhDMB0spRyjboM152e','admin');

INSERT INTO categories (name,slug,description,status) VALUES
('Electronics','electronics','Latest electronic essentials','active'),
('Mobiles','mobiles','Smartphones for every need','active'),
('Laptops','laptops','Powerful laptops and notebooks','active'),
('Men''s Clothing','mens-clothing','Modern styles for men','active'),
('Women''s Clothing','womens-clothing','Latest fashion for women','active'),
('Shoes','shoes','Comfortable shoes and sneakers','active'),
('Watches','watches','Smart and classic watches','active'),
('Home Appliances','home-appliances','Appliances for modern living','active'),
('Beauty Products','beauty-products','Beauty and personal care','active'),
('Sports Products','sports-products','Gear for every sport','active');

INSERT INTO products (category_id,name,slug,brand,description,specifications,price,original_price,discount,rating,stock,status,featured,trending,is_new,image) VALUES
(2,'Nova X1 5G Smartphone','nova-x1-5g','Nova','6.7-inch AMOLED, fast charging and 5G connectivity.','128GB Storage | 8GB RAM | 5000mAh',24999,29999,17,4.7,40,'active',1,1,1,'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=800'),
(3,'UltraBook Pro 14','ultrabook-pro-14','Apex','Ultra-light professional laptop with a vivid display.','16GB RAM | 512GB SSD | 14 inch',64990,72990,11,4.8,18,'active',1,1,0,'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=800'),
(8,'Smart Cool Air Fryer','smart-cool-air-fryer','Homewise','Healthy cooking with digital controls and rapid air.','5L Capacity | Digital Timer',6999,8999,22,4.6,30,'active',1,0,1,'https://images.unsplash.com/photo-1585515320310-259814833e62?w=800'),
(6,'Street Runner Shoes','street-runner-shoes','Velocity','Lightweight everyday sneakers with cushioned sole.','Breathable mesh | Rubber sole',2899,3999,28,4.5,55,'active',0,1,1,'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800'),
(7,'Chrono S1 Smartwatch','chrono-s1-smartwatch','Chrono','Track activity, calls and notifications all day.','AMOLED | GPS | 7-day battery',3999,5499,27,4.4,35,'active',1,1,0,'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=800'),
(4,'Classic Cotton Shirt','classic-cotton-shirt','UrbanFit','Premium breathable cotton shirt for daily wear.','100% Cotton | Regular fit',1499,1999,25,4.3,70,'active',0,0,1,'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800'),
(5,'Floral Summer Dress','floral-summer-dress','Elara','Elegant floral dress with a comfortable silhouette.','Soft rayon | Knee length',2199,2999,27,4.6,42,'active',1,0,1,'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=800'),
(9,'Glow Beauty Kit','glow-beauty-kit','Lumina','Everyday skincare essentials in one premium kit.','Cleanser | Serum | Moisturizer',1799,2499,28,4.5,60,'active',0,1,0,'https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=800');

INSERT INTO coupons (code,discount_percent,minimum_amount,maximum_discount,expiry_date,status) VALUES
('SUPER10',10,500,1000,'2027-12-31','active');

INSERT INTO settings (setting_key,setting_value) VALUES
('website_name','SUPERSTORE'),
('contact_email','support@superstore.com'),
('contact_phone','+91 99999 99999'),
('shipping_charge','99'),
('return_policy','Easy 7-day return policy'),
('privacy_policy','We respect and protect customer privacy.');
