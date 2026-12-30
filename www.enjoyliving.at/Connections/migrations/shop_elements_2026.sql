-- Shop CMS elements for EnjoyLiving.
-- Safe to run once. Pages can then be assembled from these layouts.

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Produktkarussell', 1, ',1,', 'includes/shop/shop_carousel.php', '', 0, 1, 0, 0, 0, 0, 0, 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_carousel.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Produktübersicht', 1, ',1,', 'includes/shop/shop_overview.php', '', 0, 2, 0, 0, 0, 0, 0, 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_overview.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Produktdetails', 1, ',1,', 'includes/shop/shop_details.php', '', 0, 1, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_details.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Warenkorb', 1, ',1,', 'includes/shop/shop_basket.php', '', 0, 0, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_basket.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Kasse', 1, ',1,', 'includes/shop/shop_checkout.php', '', 0, 0, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_checkout.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Bestellungen', 1, ',1,', 'includes/shop/shop_orders.php', '', 0, 0, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_orders.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'content in padding', 'Shop Retouren', 1, ',1,', 'includes/shop/shop_returns.php', '', 0, 0, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/shop/shop_returns.php');
