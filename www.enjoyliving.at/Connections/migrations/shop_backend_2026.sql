-- Shop-neutral backend tables. Every shop row is keyed by shop_id.
-- Safe to re-run: CREATE TABLE IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS shops (
  id INT NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  site_id INT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'EUR',
  stripe_mode VARCHAR(20) NOT NULL DEFAULT 'test',
  stripe_publishable_key VARCHAR(255) NULL,
  stripe_account_id VARCHAR(80) NULL,
  shipping_at DECIMAL(10,2) NOT NULL DEFAULT 4.30,
  shipping_de DECIMAL(10,2) NOT NULL DEFAULT 11.30,
  free_shipping_at DECIMAL(10,2) NOT NULL DEFAULT 50.00,
  free_shipping_de DECIMAL(10,2) NOT NULL DEFAULT 100.00,
  created DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_categories (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  slug VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  parent_id INT NULL,
  sort INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY shop_slug (shop_id, slug),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_products (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  slug VARCHAR(160) NOT NULL,
  sku VARCHAR(80) NOT NULL,
  name VARCHAR(255) NOT NULL,
  category_id INT NULL,
  category_slug VARCHAR(80) NOT NULL DEFAULT '',
  subcategory VARCHAR(80) NOT NULL DEFAULT '',
  categories_json TEXT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  old_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_text VARCHAR(255) NOT NULL DEFAULT '',
  short_text TEXT NULL,
  description TEXT NULL,
  details_json TEXT NULL,
  promo TINYINT NOT NULL DEFAULT 0,
  featured TINYINT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY shop_slug (shop_id, slug),
  KEY shop_sku (shop_id, sku),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_product_images (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  product_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY product_id (product_id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_stock (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  reserved INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY shop_product (shop_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_price_campaigns (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  name VARCHAR(160) NOT NULL,
  product_id INT NULL,
  category_id INT NULL,
  sale_price DECIMAL(10,2) NULL,
  percent_off DECIMAL(6,2) NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  active TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_vouchers (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  code VARCHAR(40) NOT NULL,
  amount DECIMAL(10,2) NULL,
  percent_off DECIMAL(6,2) NULL,
  min_basket DECIMAL(10,2) NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  usage_limit INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY shop_code (shop_id, code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_volume_discounts (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  name VARCHAR(160) NOT NULL,
  product_id INT NULL,
  category_id INT NULL,
  min_qty INT NOT NULL DEFAULT 2,
  amount DECIMAL(10,2) NULL,
  percent_off DECIMAL(6,2) NULL,
  active TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_ads (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  placement VARCHAR(40) NOT NULL,
  title VARCHAR(160) NOT NULL DEFAULT '',
  body_text TEXT NULL,
  image_path VARCHAR(255) NULL,
  link_url VARCHAR(255) NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  active TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY shop_place (shop_id, placement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_newsletter_registrations (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  email VARCHAR(190) NOT NULL,
  name VARCHAR(160) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'subscribed',
  confirmation_token VARCHAR(64) NOT NULL,
  created DATETIME NOT NULL,
  updated DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY shop_email (shop_id, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_customers (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  firstname VARCHAR(80) NOT NULL DEFAULT '',
  lastname VARCHAR(80) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  created DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY shop_email (shop_id, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_baskets (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  customer_id INT NULL,
  session_key VARCHAR(80) NOT NULL,
  voucher_code VARCHAR(40) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  updated DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY shop_session (shop_id, session_key),
  KEY shop_status (shop_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_basket_items (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  basket_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY basket_product (basket_id, product_id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_orders (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  customer_id INT NULL,
  basket_id INT NULL,
  public_number VARCHAR(40) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending_payment',
  payment_method VARCHAR(40) NOT NULL DEFAULT '',
  shipping_method VARCHAR(40) NOT NULL DEFAULT 'DPD',
  voucher_code VARCHAR(40) NOT NULL DEFAULT '',
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  volume_discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  voucher_discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'EUR',
  invoice_no VARCHAR(40) NOT NULL DEFAULT '',
  invoice_date DATE NULL,
  delivery_workflow_id INT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  created DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY shop_number (shop_id, public_number),
  KEY shop_status (shop_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_order_items (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  order_id INT NOT NULL,
  product_id INT NULL,
  slug VARCHAR(160) NOT NULL,
  sku VARCHAR(80) NOT NULL DEFAULT '',
  name VARCHAR(255) NOT NULL,
  qty INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  line_total DECIMAL(10,2) NOT NULL,
  image_path VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY order_id (order_id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_order_addresses (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  order_id INT NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'shipping',
  name VARCHAR(160) NOT NULL DEFAULT '',
  street VARCHAR(190) NOT NULL DEFAULT '',
  zip VARCHAR(20) NOT NULL DEFAULT '',
  city VARCHAR(80) NOT NULL DEFAULT '',
  country VARCHAR(40) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY order_id (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_payments (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  order_id INT NOT NULL,
  provider VARCHAR(20) NOT NULL DEFAULT 'stripe',
  stripe_payment_intent_id VARCHAR(80) NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'EUR',
  status VARCHAR(30) NOT NULL DEFAULT 'test_pending',
  created DATETIME NOT NULL,
  updated DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY order_id (order_id),
  KEY intent (stripe_payment_intent_id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_shipments (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  order_id INT NOT NULL,
  carrier VARCHAR(40) NOT NULL DEFAULT 'DPD',
  tracking_number VARCHAR(80) NOT NULL DEFAULT '',
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created DATETIME NOT NULL,
  updated DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY order_id (order_id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_shipment_events (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  shipment_id INT NOT NULL,
  status VARCHAR(40) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  created DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY shipment_id (shipment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_returns (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  order_id INT NOT NULL,
  public_number VARCHAR(40) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'requested',
  reason TEXT NULL,
  return_workflow_id INT NULL,
  created DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY order_id (order_id),
  KEY shop_id (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_return_items (
  id INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  return_id INT NOT NULL,
  order_item_id INT NULL,
  slug VARCHAR(160) NOT NULL,
  name VARCHAR(255) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY return_id (return_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
