<?php

/**
 * Database Management Class
 */

class ConsuCorner_Medical_Products_Database
{

  /**
   * Create database tables
   */
  public static function create_tables()
  {
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();

    $sql = array();

    // Table 1: wp_cmp_products
    $table_products = $wpdb->prefix . 'cmp_products';
    $sql[] = "CREATE TABLE $table_products (
			id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			post_id BIGINT(20) UNSIGNED NULL,
			product_name VARCHAR(500) NOT NULL,
			basic_name VARCHAR(255) NOT NULL,
			manufacturer VARCHAR(255) NOT NULL,
			brand VARCHAR(255),
			variant_name VARCHAR(255),
			sku VARCHAR(100) UNIQUE,
			specialty VARCHAR(100) NOT NULL,
			category VARCHAR(100),
			tool_type VARCHAR(100),
			sub_type VARCHAR(100),
			country_origin VARCHAR(100),
			certifications TEXT,
			stock_quantity INT DEFAULT 0,
			price DECIMAL(10,2),
			currency VARCHAR(10) DEFAULT 'EGP',
			moq INT DEFAULT 1,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			status VARCHAR(20) DEFAULT 'draft',
			INDEX idx_specialty (specialty),
			INDEX idx_sku (sku),
			INDEX idx_status (status)
		) $charset_collate;";

    // Table 2: wp_cmp_product_meta
    $table_meta = $wpdb->prefix . 'cmp_product_meta';
    $sql[] = "CREATE TABLE $table_meta (
			meta_id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			product_id BIGINT(20) UNSIGNED NOT NULL,
			meta_key VARCHAR(255) NOT NULL,
			meta_value LONGTEXT,
			INDEX idx_product_id (product_id),
			INDEX idx_meta_key (meta_key),
			FOREIGN KEY (product_id) REFERENCES $table_products(id) ON DELETE CASCADE
		) $charset_collate;";

    // Table 3: wp_cmp_field_config
    $table_field_config = $wpdb->prefix . 'cmp_field_config';
    $sql[] = "CREATE TABLE $table_field_config (
			id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			section VARCHAR(100) NOT NULL,
			field_key VARCHAR(255) NOT NULL,
			field_label VARCHAR(255) NOT NULL,
			field_type VARCHAR(50) NOT NULL,
			field_options TEXT,
			is_required BOOLEAN DEFAULT FALSE,
			display_order INT DEFAULT 0,
			conditions TEXT,
			is_active BOOLEAN DEFAULT TRUE,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			UNIQUE KEY unique_field (section, field_key)
		) $charset_collate;";

    // Table 4: wp_cmp_webhooks
    $table_webhooks = $wpdb->prefix . 'cmp_webhooks';
    $sql[] = "CREATE TABLE $table_webhooks (
			id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			webhook_name VARCHAR(255) NOT NULL,
			webhook_url TEXT NOT NULL,
			trigger_event VARCHAR(100) NOT NULL,
			is_active BOOLEAN DEFAULT TRUE,
			auth_type VARCHAR(50) DEFAULT 'none',
			auth_credentials TEXT,
			retry_count INT DEFAULT 3,
			timeout INT DEFAULT 30,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			last_triggered DATETIME,
			INDEX idx_trigger (trigger_event)
		) $charset_collate;";

    // Table 5: wp_cmp_webhook_logs
    $table_webhook_logs = $wpdb->prefix . 'cmp_webhook_logs';
    $sql[] = "CREATE TABLE $table_webhook_logs (
			id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			webhook_id BIGINT(20) UNSIGNED NOT NULL,
			product_id BIGINT(20) UNSIGNED,
			request_data LONGTEXT,
			response_code INT,
			response_body LONGTEXT,
			status VARCHAR(50),
			triggered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			INDEX idx_webhook_id (webhook_id),
			INDEX idx_product_id (product_id),
			FOREIGN KEY (webhook_id) REFERENCES $table_webhooks(id) ON DELETE CASCADE
		) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    foreach ($sql as $query) {
      dbDelta($query);
    }
  }
}
