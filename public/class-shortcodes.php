<?php

class ConsuCorner_Medical_Products_Shortcodes
{

  private $plugin_name;
  private $version;

  public function __construct($plugin_name, $version)
  {
    $this->plugin_name = $plugin_name;
    $this->version = $version;
  }

  public function render_product_form($atts)
  {
    $atts = shortcode_atts(array(
      'redirect_url' => '',
      'user_role' => '',
    ), $atts, 'cmp_product_form');

    // Check user role if specified
    if (! empty($atts['user_role'])) {
      if (! is_user_logged_in()) {
        return '<p>Please log in to view this form.</p>';
      }
      $user = wp_get_current_user();
      if (! in_array($atts['user_role'], (array) $user->roles) && ! current_user_can('administrator')) {
        return '<p>You do not have permission to view this form.</p>';
      }
    }

    ob_start();
    include plugin_dir_path(__FILE__) . 'views/form.php';
    return ob_get_clean();
  }

  public function render_products_list($atts)
  {
    $atts = shortcode_atts(array(
      'limit' => 10,
    ), $atts, 'cmp_products_list');

    global $wpdb;
    $products = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cmp_products ORDER BY created_at DESC LIMIT %d", $atts['limit']));

    ob_start();
    if ($products) {
      echo '<div class="cmp-products-grid">';
      foreach ($products as $product) {
        include plugin_dir_path(__FILE__) . 'views/product-card.php';
      }
      echo '</div>';
    } else {
      echo '<p>No products found.</p>';
    }
    return ob_get_clean();
  }
}
