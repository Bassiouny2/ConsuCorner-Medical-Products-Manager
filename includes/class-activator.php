<?php

/**
 * Fired during plugin activation
 */

class ConsuCorner_Medical_Products_Activator
{

  /**
   * Short Description. (use period)
   *
   * Long Description.
   *
   * @since    1.0.0
   */
  public static function activate()
  {
    require_once plugin_dir_path(__FILE__) . 'class-database.php';
    ConsuCorner_Medical_Products_Database::create_tables();
  }
}
