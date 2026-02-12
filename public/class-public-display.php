<?php

/**
 * The public-facing functionality of the plugin.
 */

class ConsuCorner_Medical_Products_Public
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

    // Initialize Shortcodes
    require_once plugin_dir_path(__FILE__) . 'class-shortcodes.php';
    $shortcodes = new ConsuCorner_Medical_Products_Shortcodes($plugin_name, $version);
    add_shortcode('cmp_product_form', array($shortcodes, 'render_product_form'));
    add_shortcode('cmp_products_list', array($shortcodes, 'render_products_list'));
  }

  /**
   * Register the stylesheets for the public-facing side of the site.
   */
  public function enqueue_styles()
  {
    wp_enqueue_style($this->plugin_name . '-admin', plugin_dir_url(dirname(__FILE__)) . 'admin/css/admin-styles.css', array(), $this->version, 'all');
    wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/public-styles.css', array($this->plugin_name . '-admin'), $this->version, 'all');
  }

  /**
   * Register the JavaScript for the public-facing side of the site.
   */
  public function enqueue_scripts()
  {
    wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/public-scripts.js', array('jquery'), $this->version, false);

    // Load classification data
    $classification_data = file_get_contents(plugin_dir_path(dirname(__FILE__)) . 'includes/data/classification-data.json');

    wp_localize_script($this->plugin_name, 'cmp_vars', array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('cmp_nonce'),
      'classificationData' => json_decode($classification_data)
    ));
  }
}
