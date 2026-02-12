<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 */

class ConsuCorner_Medical_Products
{

  /**
   * The loader that's responsible for maintaining and registering all hooks that power
   * the plugin.
   */
  protected $loader;

  /**
   * The unique identifier of this plugin.
   */
  protected $plugin_name;

  /**
   * The current version of the plugin.
   */
  protected $version;

  /**
   * Define the core functionality of the plugin.
   */
  public function __construct()
  {
    if (defined('CMP_VERSION')) {
      $this->version = CMP_VERSION;
    } else {
      $this->version = '1.0.0';
    }
    $this->plugin_name = 'consucorner-medical-products';

    $this->load_dependencies();
    $this->set_locale();
    $this->define_admin_hooks();
    $this->define_public_hooks();
  }

  /**
   * Load the required dependencies for this plugin.
   */
  private function load_dependencies()
  {

    /**
     * The class responsible for orchestrating the actions and filters of the
     * core plugin.
     */
    require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-loader.php';
    require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-field-config.php';

    /**
     * The class responsible for defining all actions that occur in the admin area.
     */
    require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-admin-menu.php';
    require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-product-manager.php';

    /**
     * The class responsible for defining all actions that occur in the public-facing
     * side of the site.
     */
    require_once plugin_dir_path(dirname(__FILE__)) . 'public/class-public-display.php';

    $this->loader = new ConsuCorner_Medical_Products_Loader();
  }

  /**
   * Define the locale for this plugin for internationalization.
   */
  private function set_locale()
  {

    $this->loader->add_action('plugins_loaded', $this, 'load_plugin_textdomain');
  }

  /**
   * Load the plugin text domain for translation.
   */
  public function load_plugin_textdomain()
  {

    load_plugin_textdomain(
      'consucorner-medical-products',
      false,
      dirname(dirname(plugin_basename(__FILE__))) . '/languages/'
    );
  }

  /**
   * Register all of the hooks related to the admin area functionality
   * of the plugin.
   */
  private function define_admin_hooks()
  {

    $plugin_admin = new ConsuCorner_Medical_Products_Admin($this->get_plugin_name(), $this->get_version());
    $product_manager = new ConsuCorner_Medical_Products_Manager();

    $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
    $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
    $this->loader->add_action('admin_menu', $plugin_admin, 'add_plugin_admin_menu');

    // AJAX hooks for product management
    $this->loader->add_action('wp_ajax_cmp_save_product', $product_manager, 'save_product');
    $this->loader->add_action('wp_ajax_cmp_get_classification', $product_manager, 'get_classification_data');
    $this->loader->add_action('wp_ajax_cmp_validate_product_step', $product_manager, 'validate_product_step');
    $this->loader->add_action('wp_ajax_nopriv_cmp_validate_product_step', $product_manager, 'validate_product_step');
  }

  /**
   * Register all of the hooks related to the public-facing functionality
   * of the plugin.
   */
  private function define_public_hooks()
  {

    $plugin_public = new ConsuCorner_Medical_Products_Public($this->get_plugin_name(), $this->get_version());

    $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
    $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
  }

  /**
   * Run the loader to execute all of the hooks with WordPress.
   */
  public function run()
  {
    $this->loader->run();
  }

  /**
   * The name of the plugin used to uniquely identify it within the context of
   * WordPress and to define internationalization functionality.
   */
  public function get_plugin_name()
  {
    return $this->plugin_name;
  }

  /**
   * The reference to the class that orchestrates the hooks with the plugin.
   */
  public function get_loader()
  {
    return $this->loader;
  }

  /**
   * Retrieve the version number of the plugin.
   */
  public function get_version()
  {
    return $this->version;
  }
}
