<?php

/**
 * The admin-specific functionality of the plugin.
 */

class ConsuCorner_Medical_Products_Admin
{

  /**
   * The ID of this plugin.
   */
  private $plugin_name;

  /**
   * The version of this plugin.
   */
  private $version;

  /**
   * Initialize the class and set its properties.
   */
  public function __construct($plugin_name, $version)
  {

    $this->plugin_name = $plugin_name;
    $this->version = $version;
  }

  /**
   * Register the stylesheets for the admin area.
   */
  public function enqueue_styles($hook = '')
  {
    wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/admin-styles.css', array(), $this->version, 'all');
  }

  /**
   * Register the JavaScript for the admin area.
   */
  public function enqueue_scripts($hook = '')
  {
    wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/admin-scripts.js', array('jquery'), $this->version, false);

    // Load classification data
    $classification_data = file_get_contents(plugin_dir_path(dirname(__FILE__)) . 'includes/data/classification-data.json');

    // Pass PHP data to JS
    wp_localize_script($this->plugin_name, 'cmp_vars', array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('cmp_nonce'),
      'classificationData' => json_decode($classification_data)
    ));

    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
    if ($page === 'cmp-form-builder') {
      wp_enqueue_script($this->plugin_name . '-form-builder', plugin_dir_url(__FILE__) . 'js/form-builder.js', array('jquery'), $this->version, false);
      wp_localize_script($this->plugin_name . '-form-builder', 'cmp_form_builder_vars', array(
        'nonce' => wp_create_nonce('cmp_form_builder_nonce')
      ));
    }
  }

  /**
   * Add the top-level menu and sub-menus
   */
  public function add_plugin_admin_menu()
  {
    // Main Menu
    add_menu_page(
      'ConsuCorner Medical Products',
      'Medical Products',
      'manage_options',
      'consucorner-medical-products',
      array($this, 'display_dashboard_page'),
      'dashicons-plus-alt',
      25
    );

    // Dashboard (same as main menu)
    add_submenu_page(
      'consucorner-medical-products',
      'Dashboard',
      'Dashboard',
      'manage_options',
      'consucorner-medical-products',
      array($this, 'display_dashboard_page')
    );

    // All Products
    add_submenu_page(
      'consucorner-medical-products',
      'All Products',
      'All Products',
      'manage_options',
      'cmp-products-list',
      array($this, 'display_products_list_page')
    );

    // Add New
    add_submenu_page(
      'consucorner-medical-products',
      'Add New Product',
      'Add New',
      'manage_options',
      'cmp-add-product',
      array($this, 'display_add_product_page')
    );

    // Settings
    add_submenu_page(
      'consucorner-medical-products',
      'Settings',
      'Settings',
      'manage_options',
      'cmp-settings',
      array($this, 'display_settings_page')
    );

    add_submenu_page(
      'consucorner-medical-products',
      'How to Use',
      'How to Use',
      'manage_options',
      'cmp-how-to-use',
      array($this, 'display_how_to_use_page')
    );

    add_submenu_page(
      'consucorner-medical-products',
      'Form Builder',
      'Form Builder',
      'manage_options',
      'cmp-form-builder',
      array($this, 'display_form_builder_page')
    );

    add_submenu_page(
      null,
      'Product Details',
      'Product Details',
      'manage_options',
      'cmp-product-details',
      array($this, 'display_product_details_page')
    );
  }

  public function display_dashboard_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/dashboard.php';
  }

  public function display_products_list_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/products-list.php';
  }

  public function display_add_product_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/add-product.php';
  }

  public function display_settings_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/settings.php';
  }

  public function display_form_builder_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/form-builder.php';
  }

  public function display_how_to_use_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/how-to-use.php';
  }

  public function display_product_details_page()
  {
    require_once plugin_dir_path(__FILE__) . 'views/product-details.php';
  }
}
