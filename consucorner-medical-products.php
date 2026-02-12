<?php
/**
 * Plugin Name: ConsuCorner Medical Products Manager
 * Plugin URI:  https://consucorner.com/
 * Description: A robust WordPress plugin for managing medical products with hierarchical classification, dynamic form fields, and n8n webhook integration.
 * Version:     1.0.0
 * Author:      ConsuCorner Dev Team
 * Author URI:  https://consucorner.com/
 * Text Domain: consucorner-medical-products
 * Domain Path: /languages
 * License:     GPL-2.0+
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Current plugin version.
 */
define( 'CMP_VERSION', '1.0.0' );

/**
 * Plugin Root File
 */
define( 'CMP_PLUGIN_FILE', __FILE__ );

/**
 * Plugin Root Directory
 */
define( 'CMP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin URL
 */
define( 'CMP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function activate_consucorner_medical_products() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-activator.php';
	ConsuCorner_Medical_Products_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_consucorner_medical_products() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-deactivator.php';
	ConsuCorner_Medical_Products_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_consucorner_medical_products' );
register_deactivation_hook( __FILE__, 'deactivate_consucorner_medical_products' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-consucorner-medical-products.php';

/**
 * Begins execution of the plugin.
 */
function run_consucorner_medical_products() {

	$plugin = new ConsuCorner_Medical_Products();
	$plugin->run();

}
run_consucorner_medical_products();