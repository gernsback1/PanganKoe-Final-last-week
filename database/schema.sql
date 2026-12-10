-- PanganKoe database baseline
-- Target: MySQL 8.0.16+ (CHECK constraints are enforced from 8.0.16).
-- Apply to an empty database. Persist only provider-issued payment tokens; never store card/bank credentials.

CREATE DATABASE IF NOT EXISTS pangankoe_web
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE pangankoe_web;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NULL,
  photo_url VARCHAR(2048) NULL,
  account_status ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE auth_identities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(32) NOT NULL,
  provider_user_id VARCHAR(191) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_auth_provider_identity (provider, provider_user_id),
  KEY idx_auth_identities_user (user_id),
  CONSTRAINT fk_auth_identities_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_consents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  consent_type VARCHAR(64) NOT NULL,
  policy_version VARCHAR(32) NOT NULL,
  granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_user_consents_user_type (user_id, consent_type, granted_at),
  CONSTRAINT fk_user_consents_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE family_members (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  birth_date DATE NULL,
  gender ENUM('female', 'male', 'other', 'unspecified') NOT NULL DEFAULT 'unspecified',
  height_cm DECIMAL(5,2) NULL,
  weight_kg DECIMAL(5,2) NULL,
  activity_level ENUM('sedentary', 'light', 'moderate', 'very_active') NOT NULL DEFAULT 'sedentary',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_family_members_user (user_id),
  CONSTRAINT chk_family_height CHECK (height_cm IS NULL OR height_cm BETWEEN 30 AND 250),
  CONSTRAINT chk_family_weight CHECK (weight_kg IS NULL OR weight_kg BETWEEN 2 AND 400),
  CONSTRAINT fk_family_members_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_preferences (
  user_id BIGINT UNSIGNED NOT NULL,
  weekly_budget_idr INT UNSIGNED NOT NULL DEFAULT 300000,
  default_latitude DECIMAL(10,7) NULL,
  default_longitude DECIMAL(10,7) NULL,
  default_location_label VARCHAR(191) NULL,
  timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Jakarta',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT chk_weekly_budget CHECK (weekly_budget_idr BETWEEN 300000 AND 2000000),
  CONSTRAINT chk_default_latitude CHECK (default_latitude IS NULL OR default_latitude BETWEEN -90 AND 90),
  CONSTRAINT chk_default_longitude CHECK (default_longitude IS NULL OR default_longitude BETWEEN -180 AND 180),
  CONSTRAINT fk_user_preferences_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_diet_preferences (
  user_id BIGINT UNSIGNED NOT NULL,
  diet_code ENUM('halal', 'vegetarian', 'vegan', 'low_sodium', 'low_sugar', 'low_calorie') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, diet_code),
  CONSTRAINT fk_diet_preferences_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_allergens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  allergen_name VARCHAR(120) NOT NULL,
  normalized_name VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_allergen (user_id, normalized_name),
  CONSTRAINT fk_user_allergens_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  recipient_name VARCHAR(120) NOT NULL,
  recipient_phone VARCHAR(32) NOT NULL,
  label VARCHAR(64) NULL,
  address_line VARCHAR(500) NOT NULL,
  city VARCHAR(120) NOT NULL,
  province VARCHAR(120) NOT NULL,
  postal_code VARCHAR(16) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  delivery_notes VARCHAR(500) NULL,
  is_default BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_addresses_user (user_id),
  CONSTRAINT chk_address_latitude CHECK (latitude IS NULL OR latitude BETWEEN -90 AND 90),
  CONSTRAINT chk_address_longitude CHECK (longitude IS NULL OR longitude BETWEEN -180 AND 180),
  CONSTRAINT fk_addresses_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payment_methods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(64) NOT NULL,
  method_type ENUM('qris', 'bank_transfer', 'virtual_account', 'cash_on_delivery', 'wallet', 'card') NOT NULL,
  provider_token VARCHAR(255) NULL,
  display_label VARCHAR(120) NULL,
  masked_account VARCHAR(64) NULL,
  is_default BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_payment_methods_user (user_id),
  CONSTRAINT fk_payment_methods_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recipes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(191) NOT NULL,
  description TEXT NULL,
  instructions JSON NOT NULL,
  servings SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  prep_minutes SMALLINT UNSIGNED NULL,
  cook_minutes SMALLINT UNSIGNED NULL,
  estimated_cost_idr INT UNSIGNED NOT NULL DEFAULT 0,
  is_premium BOOLEAN NOT NULL DEFAULT FALSE,
  is_published BOOLEAN NOT NULL DEFAULT FALSE,
  created_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_recipes_title (title),
  KEY idx_recipes_published (is_published, is_premium),
  CONSTRAINT chk_recipe_servings CHECK (servings > 0),
  CONSTRAINT chk_recipe_estimated_cost CHECK (estimated_cost_idr >= 0),
  CONSTRAINT fk_recipes_creator
    FOREIGN KEY (created_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ingredients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  normalized_name VARCHAR(150) NOT NULL,
  default_unit VARCHAR(32) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ingredients_normalized_name (normalized_name)
) ENGINE=InnoDB;

CREATE TABLE recipe_ingredients (
  recipe_id BIGINT UNSIGNED NOT NULL,
  ingredient_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(10,3) NOT NULL,
  unit VARCHAR(32) NOT NULL,
  optional BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (recipe_id, ingredient_id),
  CONSTRAINT chk_recipe_ingredient_quantity CHECK (quantity >= 0),
  CONSTRAINT fk_recipe_ingredients_recipe
    FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE,
  CONSTRAINT fk_recipe_ingredients_ingredient
    FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE recipe_nutrition (
  recipe_id BIGINT UNSIGNED NOT NULL,
  calories_kcal DECIMAL(9,2) NOT NULL DEFAULT 0,
  protein_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  carbohydrates_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  fat_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  sugar_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  fiber_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  sodium_mg DECIMAL(9,2) NOT NULL DEFAULT 0,
  calcium_mg DECIMAL(9,2) NOT NULL DEFAULT 0,
  source_name VARCHAR(120) NULL,
  per_serving BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (recipe_id),
  CONSTRAINT chk_recipe_nutrition_values CHECK (
    calories_kcal >= 0 AND protein_g >= 0 AND carbohydrates_g >= 0
    AND fat_g >= 0 AND sugar_g >= 0 AND fiber_g >= 0
    AND sodium_mg >= 0 AND calcium_mg >= 0
  ),
  CONSTRAINT fk_recipe_nutrition_recipe
    FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recipe_tags (
  recipe_id BIGINT UNSIGNED NOT NULL,
  tag VARCHAR(64) NOT NULL,
  PRIMARY KEY (recipe_id, tag),
  CONSTRAINT fk_recipe_tags_recipe
    FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE meal_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  week_start DATE NOT NULL,
  status ENUM('draft', 'active', 'archived') NOT NULL DEFAULT 'draft',
  generation_source ENUM('ai', 'manual', 'fallback') NOT NULL DEFAULT 'manual',
  budget_snapshot_idr INT UNSIGNED NOT NULL,
  generation_model VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_meal_plans_user_week (user_id, week_start),
  CONSTRAINT chk_meal_plan_budget CHECK (budget_snapshot_idr BETWEEN 300000 AND 2000000),
  CONSTRAINT fk_meal_plans_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE meal_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  meal_plan_id BIGINT UNSIGNED NOT NULL,
  recipe_id BIGINT UNSIGNED NULL,
  meal_date DATE NOT NULL,
  slot ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
  slot_number SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  title_snapshot VARCHAR(191) NOT NULL,
  servings DECIMAL(6,2) NOT NULL DEFAULT 1,
  calories_kcal DECIMAL(9,2) NOT NULL DEFAULT 0,
  protein_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  sugar_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  fiber_g DECIMAL(9,2) NOT NULL DEFAULT 0,
  estimated_cost_idr INT UNSIGNED NOT NULL DEFAULT 0,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_meal_plan_date_slot_number (meal_plan_id, meal_date, slot, slot_number),
  KEY idx_meal_entries_date_completed (meal_date, completed_at),
  CONSTRAINT chk_meal_entry_servings CHECK (servings > 0 AND slot_number > 0),
  CONSTRAINT chk_meal_entry_nutrition CHECK (
    calories_kcal >= 0 AND protein_g >= 0 AND sugar_g >= 0 AND fiber_g >= 0
  ),
  CONSTRAINT fk_meal_entries_plan
    FOREIGN KEY (meal_plan_id) REFERENCES meal_plans (id) ON DELETE CASCADE,
  CONSTRAINT fk_meal_entries_recipe
    FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE meal_entry_consumptions (
  meal_entry_id BIGINT UNSIGNED NOT NULL,
  family_member_id BIGINT UNSIGNED NOT NULL,
  servings_consumed DECIMAL(6,2) NOT NULL DEFAULT 1,
  completed_at DATETIME NULL,
  PRIMARY KEY (meal_entry_id, family_member_id),
  CONSTRAINT chk_consumed_servings CHECK (servings_consumed > 0),
  CONSTRAINT fk_meal_consumptions_entry
    FOREIGN KEY (meal_entry_id) REFERENCES meal_entries (id) ON DELETE CASCADE,
  CONSTRAINT fk_meal_consumptions_member
    FOREIGN KEY (family_member_id) REFERENCES family_members (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shopping_lists (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  meal_plan_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL DEFAULT 'Daftar Belanja',
  status ENUM('active', 'archived') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_shopping_lists_user_status (user_id, status),
  CONSTRAINT fk_shopping_lists_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_shopping_lists_plan
    FOREIGN KEY (meal_plan_id) REFERENCES meal_plans (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE shopping_list_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  shopping_list_id BIGINT UNSIGNED NOT NULL,
  ingredient_id BIGINT UNSIGNED NULL,
  item_name VARCHAR(150) NOT NULL,
  quantity DECIMAL(10,3) NOT NULL DEFAULT 1,
  unit VARCHAR(32) NOT NULL DEFAULT 'pcs',
  is_checked BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_shopping_items_list_checked (shopping_list_id, is_checked),
  CONSTRAINT chk_shopping_item_quantity CHECK (quantity > 0),
  CONSTRAINT fk_shopping_items_list
    FOREIGN KEY (shopping_list_id) REFERENCES shopping_lists (id) ON DELETE CASCADE,
  CONSTRAINT fk_shopping_items_ingredient
    FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE partners (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(191) NOT NULL,
  partner_type ENUM('grocery', 'food_stall', 'restaurant') NOT NULL,
  description TEXT NULL,
  phone VARCHAR(32) NULL,
  address_line VARCHAR(500) NOT NULL,
  city VARCHAR(120) NOT NULL,
  province VARCHAR(120) NOT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  delivery_fee_idr INT UNSIGNED NOT NULL DEFAULT 0,
  opening_hours JSON NULL,
  status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_partners_location (city, province, status),
  CONSTRAINT chk_partner_latitude CHECK (latitude IS NULL OR latitude BETWEEN -90 AND 90),
  CONSTRAINT chk_partner_longitude CHECK (longitude IS NULL OR longitude BETWEEN -180 AND 180)
) ENGINE=InnoDB;

CREATE TABLE favorite_partners (
  user_id BIGINT UNSIGNED NOT NULL,
  partner_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, partner_id),
  CONSTRAINT fk_favorite_partners_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_favorite_partners_partner
    FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  partner_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(191) NOT NULL,
  description TEXT NULL,
  price_idr INT UNSIGNED NOT NULL,
  unit VARCHAR(32) NOT NULL,
  stock_quantity DECIMAL(10,3) NOT NULL DEFAULT 0,
  status ENUM('active', 'inactive', 'out_of_stock') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_partner_status (partner_id, status),
  KEY idx_products_name (name),
  UNIQUE KEY uq_products_id_partner (id, partner_id),
  CONSTRAINT chk_product_stock CHECK (stock_quantity >= 0),
  CONSTRAINT fk_products_partner
    FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE product_tags (
  product_id BIGINT UNSIGNED NOT NULL,
  tag VARCHAR(64) NOT NULL,
  PRIMARY KEY (product_id, tag),
  CONSTRAINT fk_product_tags_product
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  partner_id BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_carts_user (user_id),
  UNIQUE KEY uq_carts_id_partner (id, partner_id),
  CONSTRAINT fk_carts_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_carts_partner
    FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  partner_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(10,3) NOT NULL,
  added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_product (cart_id, product_id),
  CONSTRAINT chk_cart_item_quantity CHECK (quantity > 0),
  CONSTRAINT fk_cart_items_cart
    FOREIGN KEY (cart_id) REFERENCES carts (id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product
    FOREIGN KEY (product_id, partner_id) REFERENCES products (id, partner_id) ON DELETE RESTRICT,
  CONSTRAINT fk_cart_items_cart_partner
    FOREIGN KEY (cart_id, partner_id) REFERENCES carts (id, partner_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  partner_id BIGINT UNSIGNED NOT NULL,
  address_id BIGINT UNSIGNED NULL,
  payment_method_id BIGINT UNSIGNED NULL,
  status ENUM('pending_payment', 'received', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded')
    NOT NULL DEFAULT 'pending_payment',
  payment_type ENUM('qris', 'bank_transfer', 'virtual_account', 'cash_on_delivery', 'wallet', 'card') NOT NULL,
  subtotal_idr INT UNSIGNED NOT NULL,
  delivery_fee_idr INT UNSIGNED NOT NULL DEFAULT 0,
  discount_idr INT UNSIGNED NOT NULL DEFAULT 0,
  total_idr INT UNSIGNED NOT NULL,
  recipient_name_snapshot VARCHAR(120) NOT NULL,
  recipient_phone_snapshot VARCHAR(32) NOT NULL,
  address_snapshot JSON NOT NULL,
  placed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_user_date (user_id, placed_at),
  KEY idx_orders_partner_status (partner_id, status),
  UNIQUE KEY uq_orders_id_user_partner (id, user_id, partner_id),
  CONSTRAINT chk_order_totals CHECK (
    total_idr + discount_idr = subtotal_idr + delivery_fee_idr
    AND discount_idr <= subtotal_idr + delivery_fee_idr
  ),
  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_partner
    FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_address
    FOREIGN KEY (address_id) REFERENCES addresses (id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_payment_method
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  product_name_snapshot VARCHAR(191) NOT NULL,
  unit_snapshot VARCHAR(32) NOT NULL,
  quantity DECIMAL(10,3) NOT NULL,
  unit_price_idr INT UNSIGNED NOT NULL,
  line_total_idr INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  CONSTRAINT chk_order_item_quantity CHECK (quantity > 0),
  CONSTRAINT chk_order_item_total CHECK (line_total_idr = ROUND(quantity * unit_price_idr)),
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending_payment', 'received', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded') NOT NULL,
  note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_order_status_history_order_date (order_id, created_at),
  CONSTRAINT fk_order_status_history_order
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payment_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(64) NOT NULL,
  provider_reference VARCHAR(191) NULL,
  amount_idr INT UNSIGNED NOT NULL,
  status ENUM('pending', 'succeeded', 'failed', 'expired', 'refunded') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payment_provider_reference (provider, provider_reference),
  KEY idx_payment_transactions_order (order_id, created_at),
  CONSTRAINT fk_payment_transactions_order
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE partner_reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  partner_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_partner_review_order (order_id),
  KEY idx_partner_reviews_partner_date (partner_id, created_at),
  CONSTRAINT chk_partner_review_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_partner_reviews_order
    FOREIGN KEY (order_id, user_id, partner_id)
    REFERENCES orders (id, user_id, partner_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE chat_conversations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(191) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_chat_conversations_user_date (user_id, updated_at),
  CONSTRAINT fk_chat_conversations_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE chat_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id BIGINT UNSIGNED NOT NULL,
  role ENUM('user', 'assistant', 'system') NOT NULL,
  message_text MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_chat_messages_conversation_date (conversation_id, created_at),
  CONSTRAINT fk_chat_messages_conversation
    FOREIGN KEY (conversation_id) REFERENCES chat_conversations (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE daily_chat_usage (
  user_id BIGINT UNSIGNED NOT NULL,
  usage_date DATE NOT NULL,
  user_message_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, usage_date),
  CONSTRAINT fk_daily_chat_usage_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  notification_type VARCHAR(64) NOT NULL,
  title VARCHAR(191) NOT NULL,
  message VARCHAR(1000) NOT NULL,
  payload JSON NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user_unread (user_id, read_at, created_at),
  CONSTRAINT fk_notifications_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscription_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(32) NOT NULL,
  name VARCHAR(100) NOT NULL,
  price_idr INT UNSIGNED NOT NULL,
  billing_interval ENUM('month', 'year') NOT NULL,
  chat_daily_limit SMALLINT UNSIGNED NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subscription_plans_code_interval (code, billing_interval)
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(64) NOT NULL,
  provider_subscription_id VARCHAR(191) NULL,
  status ENUM('pending', 'active', 'past_due', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',
  started_at DATETIME NULL,
  current_period_start DATETIME NULL,
  current_period_end DATETIME NULL,
  cancelled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subscription_provider_id (provider, provider_subscription_id),
  KEY idx_subscriptions_user_status (user_id, status, current_period_end),
  CONSTRAINT fk_subscriptions_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_subscriptions_plan
    FOREIGN KEY (plan_id) REFERENCES subscription_plans (id) ON DELETE RESTRICT
) ENGINE=InnoDB;
