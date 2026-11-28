-- Florence General Traders - database schema and starter data
-- Import in phpMyAdmin (or: mysql -u user -p dbname < schema.sql)
-- NOTE: product names/prices below are SAMPLE data. Replace with the client's real stock via Admin > Products.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS login_attempts, messages, quotes, order_items, orders, posts, hero_slides, products, categories, users;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(40)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  totp_secret   VARCHAR(64)  NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL,
  slug        VARCHAR(90)  NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  sort_order  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id       INT UNSIGNED NOT NULL,
  name              VARCHAR(150) NOT NULL,
  slug              VARCHAR(160) NOT NULL UNIQUE,
  description       TEXT NULL,
  unit              VARCHAR(30)  NOT NULL DEFAULT 'piece',
  price_retail      INT UNSIGNED NOT NULL,
  price_wholesale   INT UNSIGNED NOT NULL DEFAULT 0,
  wholesale_min_qty INT UNSIGNED NOT NULL DEFAULT 10,
  stock             INT UNSIGNED NOT NULL DEFAULT 0,
  image             VARCHAR(160) NULL,
  featured          TINYINT(1) NOT NULL DEFAULT 0,
  active            TINYINT(1) NOT NULL DEFAULT 1,
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cat (category_id),
  INDEX idx_active_feat (active, featured),
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference      VARCHAR(30)  NOT NULL UNIQUE,
  customer_name  VARCHAR(100) NOT NULL,
  phone          VARCHAR(30)  NOT NULL,
  email          VARCHAR(120) NULL,
  address        VARCHAR(255) NOT NULL,
  notes          VARCHAR(500) NULL,
  payment_method ENUM('cash_on_delivery','mobile_money_test') NOT NULL DEFAULT 'cash_on_delivery',
  total          INT UNSIGNED NOT NULL,
  status         ENUM('pending','confirmed','delivered','cancelled') NOT NULL DEFAULT 'pending',
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty        INT UNSIGNED NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  price_type ENUM('retail','wholesale') NOT NULL DEFAULT 'retail',
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  CONSTRAINT fk_oi_prod  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE quotes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_name VARCHAR(120) NOT NULL,
  contact_name  VARCHAR(100) NOT NULL,
  phone         VARCHAR(30)  NOT NULL,
  email         VARCHAR(120) NULL,
  items_needed  TEXT NOT NULL,
  frequency     ENUM('one_off','weekly','monthly') NOT NULL DEFAULT 'one_off',
  delivery_area VARCHAR(150) NULL,
  status        ENUM('new','quoted','won','closed') NOT NULL DEFAULT 'new',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(120) NULL,
  phone      VARCHAR(30)  NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE posts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(180) NOT NULL,
  slug       VARCHAR(190) NOT NULL UNIQUE,
  excerpt    VARCHAR(300) NOT NULL,
  body       MEDIUMTEXT NOT NULL,
  published  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE hero_slides (
  id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title                  VARCHAR(180) NOT NULL,
  description            TEXT NOT NULL,
  image_filename         VARCHAR(100) NOT NULL,
  image_alt              VARCHAR(180) NOT NULL DEFAULT '',
  button_text            VARCHAR(80) NOT NULL,
  button_link            VARCHAR(255) NOT NULL,
  secondary_button_text  VARCHAR(80) NOT NULL DEFAULT '',
  secondary_button_link  VARCHAR(255) NOT NULL DEFAULT '',
  display_order          INT NOT NULL DEFAULT 0,
  active                 TINYINT(1) NOT NULL DEFAULT 1,
  seed_key               VARCHAR(40) NULL UNIQUE,
  created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_hero_active_order (active, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip           VARCHAR(45) NOT NULL,
  username     VARCHAR(40) NULL,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO hero_slides (title, description, image_filename, image_alt, button_text, button_link, secondary_button_text, secondary_button_link, display_order, active, seed_key) VALUES
('Your Everyday Shopping Partner.',
 'Welcome to Florence General Traders. Discover quality foodstuffs, household essentials, personal care products and more, all conveniently available under one roof.',
 'retail-store.jpg', 'A bright, well-stocked general merchandise store aisle.', 'Explore Our Products', 'shop', 'Shop Now', 'shop', 1, 1, 'starter-1'),
('Everything You Need, All in One Place.',
 'From everyday household essentials to foodstuffs and personal care products, find the products you need at convenient retail prices.',
 'groceries.jpg', 'Fresh groceries and colorful produce arranged on store shelves.', 'Start Shopping', 'shop', '', '', 2, 1, 'starter-2'),
('Buy More. Save More. Grow Your Business.',
 'Affordable bulk purchasing solutions for retailers, schools, restaurants and other businesses. Enjoy competitive wholesale prices on selected products.',
 'wholesale-bulk.jpg', 'Bulk goods and packages organized across a large warehouse.', 'Explore Wholesale', 'wholesale', '', '', 3, 1, 'starter-3'),
('Quality Products. Friendly Service. Better Value.',
 'We are committed to making everyday shopping easier by providing essential products, reliable service and convenient shopping solutions.',
 'household-care.jpg', 'An amber bottle of personal care product on a neutral background.', 'Contact Us', 'contact', 'Shop Our Products', 'shop', 4, 1, 'starter-4');

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------
-- Starter data (SAMPLE - replace with real stock)
-- ------------------------------------------------------------------
INSERT INTO categories (name, slug, description, sort_order) VALUES
 ('Foodstuffs',      'foodstuffs',      'Rice, sugar, flour, cooking oil and other everyday staples', 1),
 ('Beverages',       'beverages',       'Tea, coffee, juices and bottled water', 2),
 ('Household',       'household',       'Soap, detergents, tissue and cleaning supplies', 3),
 ('Personal Care',   'personal-care',   'Toiletries and personal hygiene products', 4),
 ('Stationery',      'stationery',      'Books, pens and school or office supplies', 5);

INSERT INTO products (category_id, name, slug, description, unit, price_retail, price_wholesale, wholesale_min_qty, stock, featured) VALUES
 (1,'Rice (Long Grain)','rice-long-grain','Clean long grain rice, ideal for homes, schools and restaurants.','kg',4500,4000,50,500,1),
 (1,'Sugar','sugar','Refined white sugar.','kg',4800,4400,50,400,1),
 (1,'Maize Flour (Posho)','maize-flour-posho','Fine maize flour for posho.','kg',3200,2900,50,600,1),
 (1,'Cooking Oil 3L','cooking-oil-3l','Vegetable cooking oil, 3 litre jerrycan.','jerrycan',24000,22000,10,120,1),
 (1,'Beans','beans','Sorted dry beans.','kg',4200,3800,50,350,0),
 (1,'Salt 500g','salt-500g','Iodised table salt, 500g packet.','packet',1000,800,24,300,0),
 (2,'Tea Leaves 250g','tea-leaves-250g','Black tea leaves, 250g packet.','packet',3500,3100,24,200,0),
 (2,'Bottled Water 500ml (Carton)','bottled-water-500ml-carton','Carton of 24 x 500ml drinking water.','carton',14000,12500,10,80,0),
 (3,'Laundry Soap Bar','laundry-soap-bar','Multipurpose laundry soap bar.','bar',2500,2100,30,400,1),
 (3,'Washing Powder 1kg','washing-powder-1kg','Washing powder for clothes, 1kg.','packet',6500,5800,12,150,0),
 (3,'Toilet Paper (Pack of 10)','toilet-paper-pack-10','Soft toilet tissue, pack of 10 rolls.','pack',9000,8000,10,100,0),
 (4,'Toothpaste 100ml','toothpaste-100ml','Fluoride toothpaste, 100ml.','tube',3800,3300,24,180,0),
 (4,'Body Lotion 400ml','body-lotion-400ml','Moisturising body lotion, 400ml.','bottle',9500,8500,12,90,0),
 (5,'Exercise Book 96 Pages','exercise-book-96','Ruled exercise book, 96 pages.','piece',1200,900,50,800,1),
 (5,'Ballpoint Pens (Box of 50)','ballpoint-pens-box-50','Blue ballpoint pens, box of 50.','box',15000,13000,10,60,0);

INSERT INTO posts (title, slug, excerpt, body, published) VALUES
('Buying Wholesale General Goods in Fort Portal: A Practical Guide for Shops, Schools and Restaurants',
 'buying-wholesale-general-goods-in-fort-portal',
 'Thinking of buying wholesale general goods in Fort Portal? Learn how to compare prices, plan quantities, check quality and build a reliable supplier relationship.',
'If you run a shop, a school canteen, a restaurant or a guest house, buying wholesale general goods in Fort Portal can lower your costs and keep your shelves full. This guide explains how to choose a supplier, what to check before you buy, and how to plan your orders so that your money works harder.

## Why buy wholesale instead of retail?

The most obvious benefit is price. Wholesale suppliers sell at a lower unit price when you buy in bulk, which means a better margin when you resell, or a lower running cost when you buy for your own institution. A shopkeeper who buys sugar, rice and cooking oil by the sack or carton can often save a meaningful amount every month compared with topping up by the kilogram. Wholesale also means fewer trips: one planned order replaces many small purchases, saving transport money and time.

## Know your quantities before you order

Good wholesale buying starts with simple records. Write down how much of each item you sell or use in a week, then work out what you need for two to four weeks. Do not buy more than you can store safely or sell before the expiry date. Foodstuffs such as flour and cooking oil need a dry, clean store room away from direct sunlight, while soap and stationery are easier to keep for longer. If your demand is steady, ask your supplier about a weekly or monthly standing order so that stock arrives before you run out.

## Compare price per unit, not just the total

When you compare suppliers, always compare the price per kilogram, per litre or per piece. A larger pack can look cheaper until you divide it down. Ask whether the price includes delivery, and whether the price drops again when you cross a higher quantity. At Florence General Traders, for example, many products have a wholesale minimum quantity, and once you reach it the lower wholesale price applies automatically.

## Check quality every time

Cheap goods are not a bargain if they spoil. Before you pay, check the packaging for damage, look at expiry or manufacture dates, and inspect a sample bag of rice, beans or flour for stones, moisture and insects. A reliable supplier will not mind you checking. Keep a short note of any problem and raise it immediately so it can be replaced.

## Look for a supplier who is reachable and consistent

A wholesale supplier is a business partner. Choose one who answers the phone, gives clear prices, issues receipts, and keeps the products you need in stock. Local suppliers in Fort Portal can deliver quickly and understand the needs of nearby shops, schools and institutions. Ask for a written quotation for large orders so you can plan and avoid misunderstandings later.

## Ask about delivery and payment terms

Many buyers save more on transport than they realise. If you buy a large quantity, ask about delivery to your shop or institution, and agree on when and how you will pay. Cash, mobile money and bank payment are common options, and a regular customer may be able to agree on sensible terms after building trust.

## How to get a wholesale quotation

Making a request is simple. List the items and quantities you need, say how often you buy, and tell the supplier where to deliver. On our wholesale page you can fill in a short form with your business name, contact and the goods you need, and our team will respond with a quotation. If you would rather talk, call or send a WhatsApp message and we will help you plan an order that suits your budget.

Buying smart in bulk is one of the easiest ways to improve a small business. Start with your weekly needs, compare unit prices, check quality, and build a long-term relationship with a supplier you can trust.',
1);
