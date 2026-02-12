<?php

/**
 * The product management functionality of the plugin.
 */

class ConsuCorner_Medical_Products_Manager
{

  /**
   * Save product via AJAX
   */
  public function save_product()
  {
    check_ajax_referer('cmp_nonce', 'nonce');

    if (! current_user_can('manage_options')) { // Should be adjusted based on capabilities
      wp_send_json_error('Permission denied');
    }

    global $wpdb;

    $field_errors = array();
    $this->validate_custom_fields('step_1', $field_errors);
    $this->validate_custom_fields('step_2', $field_errors);
    $this->validate_custom_fields('step_3', $field_errors);
    if (!empty($field_errors)) {
      wp_send_json_error(array(
        'message' => 'Please fix the highlighted fields before continuing.',
        'field_errors' => $field_errors
      ));
    }

    // Sanitization
    $specialty = sanitize_text_field($_POST['specialty']);
    $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
    $tooltype = isset($_POST['tooltype']) ? sanitize_text_field($_POST['tooltype']) : '';
    $subtype = isset($_POST['subtype']) ? sanitize_text_field($_POST['subtype']) : '';

    $basic_name = sanitize_text_field($_POST['basic_name']);
    $manufacturer = sanitize_text_field($_POST['manufacturer']);
    $brand = sanitize_text_field($_POST['brand']);
    $variant_name = sanitize_text_field($_POST['variant_name']);
    $sku = isset($_POST['sku']) ? sanitize_text_field(wp_unslash($_POST['sku'])) : '';
    $country_origin = sanitize_text_field($_POST['country_origin']);
    $certifications = sanitize_text_field($_POST['certifications']);

    $stock_quantity = intval($_POST['stock_quantity']);
    $price = floatval($_POST['price']);
    $moq = intval($_POST['moq']);
    $packaging_unit = sanitize_text_field($_POST['packaging_unit']);
    $qty_per_package = intval($_POST['qty_per_package']);
    $shipping_weight = floatval($_POST['shipping_weight']);
    $dimensions = sanitize_text_field($_POST['dimensions']);
    $shipping_notes = sanitize_textarea_field($_POST['shipping_notes']);
    $bulk_discount = sanitize_text_field($_POST['bulk_discount']);

    // Construct Product Name
    $product_name = $basic_name;
    if (! empty($variant_name)) {
      $product_name .= ' - ' . $variant_name;
    }

    if ($sku !== '' && $this->sku_exists_anywhere($sku)) {
      wp_send_json_error(array(
        'message' => 'SKU already exists. Please use a unique SKU.',
        'field_errors' => array(
          'sku' => 'SKU already exists. Please use a unique SKU.'
        )
      ));
    }

    // Insert/Update wp_cmp_products
    $table_products = $wpdb->prefix . 'cmp_products';

    $data = array(
      'product_name' => $product_name,
      'basic_name' => $basic_name,
      'manufacturer' => $manufacturer,
      'brand' => $brand,
      'variant_name' => $variant_name,
      'sku' => $sku,
      'specialty' => $specialty,
      'category' => $category,
      'tool_type' => $tooltype,
      'sub_type' => $subtype,
      'country_origin' => $country_origin,
      'certifications' => $certifications,
      'stock_quantity' => $stock_quantity,
      'price' => $price,
      'moq' => $moq,
      'status' => 'published' // Default to published for now
    );

    $format = array(
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%s',
      '%d',
      '%f',
      '%d',
      '%s'
    );

    $result = $wpdb->insert($table_products, $data, $format);

    if ($result === false) {
      wp_send_json_error('Database error: ' . $wpdb->last_error);
    }

    $product_id = $wpdb->insert_id;

    // Save Meta
    $meta_data = array(
      'packaging_unit' => $packaging_unit,
      'qty_per_package' => $qty_per_package,
      'shipping_weight' => $shipping_weight,
      'dimensions' => $dimensions,
      'shipping_notes' => $shipping_notes,
      'bulk_discount' => $bulk_discount
    );

    foreach ($meta_data as $key => $value) {
      $this->update_product_meta($product_id, $key, $value);
    }

    $custom_fields = isset($_POST['cmp_custom']) ? (array) wp_unslash($_POST['cmp_custom']) : array();
    foreach ($custom_fields as $key => $value) {
      $key = sanitize_key($key);
      if ($key === '') continue;

      if (is_array($value)) {
        $clean = array_map('sanitize_text_field', $value);
        $this->update_product_meta($product_id, 'custom_' . $key, wp_json_encode($clean));
      } else {
        $this->update_product_meta($product_id, 'custom_' . $key, sanitize_text_field($value));
      }
    }

    $uploaded_images = $this->handle_custom_image_uploads();
    foreach ($uploaded_images as $key => $attachment_id) {
      $this->update_product_meta($product_id, 'custom_image_' . sanitize_key($key), strval(intval($attachment_id)));
    }

    $submission_id = isset($_POST['cmp_submission_id']) ? sanitize_text_field(wp_unslash($_POST['cmp_submission_id'])) : '';
    $client_context = isset($_POST['cmp_client_context']) ? sanitize_text_field(wp_unslash($_POST['cmp_client_context'])) : '';
    $client_fingerprint = isset($_POST['cmp_client_fingerprint']) ? sanitize_text_field(wp_unslash($_POST['cmp_client_fingerprint'])) : '';
    $event_log = isset($_POST['cmp_event_log']) ? sanitize_text_field(wp_unslash($_POST['cmp_event_log'])) : '';

    if ($submission_id !== '') {
      $this->update_product_meta($product_id, 'debug_submission_id', $submission_id);
    }
    if ($client_context !== '') {
      $this->update_product_meta($product_id, 'debug_client_context', $client_context);
    }
    if ($client_fingerprint !== '') {
      $this->update_product_meta($product_id, 'debug_client_fingerprint', $client_fingerprint);
    }
    if ($event_log !== '') {
      $this->update_product_meta($product_id, 'debug_event_log', $event_log);
    }

    $user = wp_get_current_user();
    $actor = array(
      'is_logged_in' => is_user_logged_in(),
      'user_id' => $user && $user->ID ? intval($user->ID) : 0,
      'user_login' => $user && $user->ID ? (string) $user->user_login : '',
      'user_email' => $user && $user->ID ? (string) $user->user_email : '',
      'display_name' => $user && $user->ID ? (string) $user->display_name : '',
      'roles' => $user && $user->ID ? (array) $user->roles : array(),
    );
    $this->update_product_meta($product_id, 'debug_actor', wp_json_encode($actor));

    $headers = array(
      'accept_language' => isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_ACCEPT_LANGUAGE'])) : '',
      'accept' => isset($_SERVER['HTTP_ACCEPT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_ACCEPT'])) : '',
      'origin' => isset($_SERVER['HTTP_ORIGIN']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_ORIGIN'])) : '',
      'x_forwarded_for' => isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])) : '',
      'x_real_ip' => isset($_SERVER['HTTP_X_REAL_IP']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_REAL_IP'])) : '',
      'cf_connecting_ip' => isset($_SERVER['HTTP_CF_CONNECTING_IP']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP'])) : '',
    );
    $this->update_product_meta($product_id, 'debug_request_headers', wp_json_encode($headers));

    $server_context = array(
      'user_id' => get_current_user_id(),
      'remote_addr' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '',
      'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
      'referer' => isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '',
      'request_uri' => isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '',
      'request_method' => isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '',
      'host' => isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '',
      'time' => current_time('mysql'),
      'time_gmt' => current_time('mysql', true),
    );
    $this->update_product_meta($product_id, 'debug_server_context', wp_json_encode($server_context));

    $snapshot = array(
      'product' => $data,
      'meta' => $meta_data,
      'custom_keys' => array_keys($custom_fields),
      'custom_images' => $uploaded_images,
      'submission_id' => $submission_id,
    );
    $this->update_product_meta($product_id, 'debug_request_snapshot', wp_json_encode($snapshot));

    // Trigger Webhook
    require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-n8n-integration.php';
    $n8n = new ConsuCorner_Medical_Products_N8N();

    $payload = array(
      'event' => 'product_created',
      'product_id' => $product_id,
      'data' => array_merge($data, $meta_data)
    );

    $n8n->trigger_webhook('product_created', $payload);

    wp_send_json_success(array('product_id' => $product_id));
  }

  public function validate_product_step()
  {
    check_ajax_referer('cmp_nonce', 'nonce');

    $step = isset($_POST['step']) ? intval($_POST['step']) : 0;
    $errors = array();

    if ($step === 1) {
      $specialty = isset($_POST['specialty']) ? sanitize_text_field(wp_unslash($_POST['specialty'])) : '';
      $category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
      $tooltype = isset($_POST['tooltype']) ? sanitize_text_field(wp_unslash($_POST['tooltype'])) : '';
      $subtype = isset($_POST['subtype']) ? sanitize_text_field(wp_unslash($_POST['subtype'])) : '';

      if ($specialty === '') {
        $errors['specialty'] = 'Please select a medical specialty.';
      }

      if ($specialty !== '' && $specialty !== 'or_consumables' && $category === '') {
        $errors['category'] = 'Please select a category.';
      }

      if ($specialty !== '' && $tooltype === '') {
        $errors['tooltype'] = 'Please select a tool type.';
      }

      if ($specialty !== '' && $subtype === '') {
        $errors['subtype'] = 'Please select a sub-type.';
      }
    }

    if ($step === 2) {
      $sku = isset($_POST['sku']) ? sanitize_text_field(wp_unslash($_POST['sku'])) : '';
      if ($sku !== '' && $this->sku_exists_anywhere($sku)) {
        $errors['sku'] = 'SKU already exists. Please use a unique SKU.';
      }
    }

    if ($step === 3) {
      $stock_quantity = isset($_POST['stock_quantity']) ? intval($_POST['stock_quantity']) : 0;
      $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
      $moq = isset($_POST['moq']) ? intval($_POST['moq']) : 0;
      $packaging_unit = isset($_POST['packaging_unit']) ? sanitize_text_field(wp_unslash($_POST['packaging_unit'])) : '';

      if ($stock_quantity < 0) {
        $errors['stock_quantity'] = 'Stock quantity must be 0 or more.';
      }

      if ($price < 0) {
        $errors['price'] = 'Price must be 0 or more.';
      }

      if ($moq < 1) {
        $errors['moq'] = 'MOQ must be 1 or more.';
      }

      if ($packaging_unit === '') {
        $errors['packaging_unit'] = 'Please select a packaging unit.';
      }
    }

    if ($step === 1) {
      $this->validate_custom_fields('step_1', $errors);
    } elseif ($step === 2) {
      $this->validate_custom_fields('step_2', $errors);
    } elseif ($step === 3) {
      $this->validate_custom_fields('step_3', $errors);
    }

    if (! empty($errors)) {
      wp_send_json_error(array(
        'message' => 'Please fix the highlighted fields before continuing.',
        'field_errors' => $errors
      ));
    }

    wp_send_json_success(array('ok' => true));
  }

  private function sku_exists_anywhere($sku)
  {
    return $this->sku_exists_in_cmp($sku) || $this->sku_exists_in_woocommerce($sku);
  }

  private function sku_exists_in_cmp($sku)
  {
    global $wpdb;
    $table_products = $wpdb->prefix . 'cmp_products';
    $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table_products} WHERE sku = %s", $sku));
    return intval($count) > 0;
  }

  private function sku_exists_in_woocommerce($sku)
  {
    if (function_exists('wc_get_product_id_by_sku')) {
      $product_id = wc_get_product_id_by_sku($sku);
      return ! empty($product_id);
    }

    global $wpdb;
    $product_id = $wpdb->get_var(
      $wpdb->prepare(
        "SELECT p.ID
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
         WHERE pm.meta_key = '_sku'
           AND pm.meta_value = %s
           AND p.post_type IN ('product', 'product_variation')
           AND p.post_status NOT IN ('trash', 'auto-draft')
         LIMIT 1",
        $sku
      )
    );

    return ! empty($product_id);
  }

  private function validate_custom_fields($section, &$errors)
  {
    if (!class_exists('ConsuCorner_Medical_Products_Field_Config')) {
      return;
    }

    $fields = ConsuCorner_Medical_Products_Field_Config::get_fields($section);
    if (empty($fields)) {
      return;
    }

    $posted = isset($_POST['cmp_custom']) ? (array) wp_unslash($_POST['cmp_custom']) : array();

    foreach ($fields as $field) {
      $key = isset($field['field_key']) ? sanitize_key($field['field_key']) : '';
      if ($key === '') continue;

      $type = isset($field['field_type']) ? sanitize_text_field($field['field_type']) : 'text';
      $is_required = !empty($field['is_required']);
      $options = ConsuCorner_Medical_Products_Field_Config::parse_field_options(isset($field['field_options']) ? $field['field_options'] : '');
      $choices = isset($options['choices']) && is_array($options['choices']) ? $options['choices'] : array();
      $allowed_values = array();
      foreach ($choices as $choice) {
        $val = is_array($choice) ? (isset($choice['value']) ? $choice['value'] : '') : $choice;
        if ($val !== '') $allowed_values[] = (string) $val;
      }

      $name_key = 'cmp_custom[' . $key . ']' . ($type === 'multiselect' ? '[]' : '');
      $value = array_key_exists($key, $posted) ? $posted[$key] : null;

      if ($type === 'multiselect') {
        $value = is_array($value) ? $value : array();
      } elseif (is_array($value)) {
        $value = '';
      } else {
        $value = is_null($value) ? '' : (string) $value;
      }

      if ($is_required) {
        if ($type === 'checkbox') {
          if ($value !== '1') {
            $errors[$name_key] = 'This field is required.';
            continue;
          }
        } elseif ($type === 'image') {
          $files = isset($_FILES['cmp_custom_files']) ? $_FILES['cmp_custom_files'] : null;
          $file_error = is_array($files) && isset($files['error'][$key]) ? intval($files['error'][$key]) : UPLOAD_ERR_NO_FILE;
          if ($file_error === UPLOAD_ERR_NO_FILE) {
            $errors['cmp_custom_files[' . $key . ']'] = 'Please upload an image.';
            continue;
          }
        } elseif ($type === 'multiselect') {
          if (empty($value)) {
            $errors[$name_key] = 'Please select at least one option.';
            continue;
          }
        } else {
          if (trim($value) === '') {
            $errors[$name_key] = 'This field is required.';
            continue;
          }
        }
      }

      if ($type === 'email' && $value !== '' && !is_email($value)) {
        $errors[$name_key] = 'Please enter a valid email address.';
        continue;
      }

      if ($type === 'url' && $value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
        $errors[$name_key] = 'Please enter a valid URL.';
        continue;
      }

      if ($type === 'number' && $value !== '' && !is_numeric($value)) {
        $errors[$name_key] = 'Please enter a valid number.';
        continue;
      }

      if ($type === 'date' && $value !== '' && strtotime($value) === false) {
        $errors[$name_key] = 'Please enter a valid date.';
        continue;
      }

      if (($type === 'select' || $type === 'radio') && $value !== '' && !empty($allowed_values) && !in_array((string) $value, $allowed_values, true)) {
        $errors[$name_key] = 'Please select a valid option.';
        continue;
      }

      if ($type === 'multiselect' && !empty($value) && !empty($allowed_values)) {
        foreach ($value as $selected) {
          if (!in_array((string) $selected, $allowed_values, true)) {
            $errors[$name_key] = 'Please select valid options.';
            break;
          }
        }
      }

      if ($type === 'number' && $value !== '' && is_numeric($value)) {
        if (isset($options['min']) && $options['min'] !== '' && floatval($value) < floatval($options['min'])) {
          $errors[$name_key] = 'Value is too small.';
          continue;
        }
        if (isset($options['max']) && $options['max'] !== '' && floatval($value) > floatval($options['max'])) {
          $errors[$name_key] = 'Value is too large.';
          continue;
        }
      }

      if ($type === 'image') {
        $files = isset($_FILES['cmp_custom_files']) ? $_FILES['cmp_custom_files'] : null;
        $file_error = is_array($files) && isset($files['error'][$key]) ? intval($files['error'][$key]) : UPLOAD_ERR_NO_FILE;
        if ($file_error === UPLOAD_ERR_OK) {
          $tmp_name = isset($files['tmp_name'][$key]) ? $files['tmp_name'][$key] : '';
          $file_name = isset($files['name'][$key]) ? $files['name'][$key] : '';
          if ($tmp_name === '' || $file_name === '') {
            $errors['cmp_custom_files[' . $key . ']'] = 'Please upload a valid image.';
            continue;
          }
          $check = wp_check_filetype_and_ext($tmp_name, $file_name);
          $mime = isset($check['type']) ? $check['type'] : '';
          if ($mime === '' || strpos($mime, 'image/') !== 0) {
            $errors['cmp_custom_files[' . $key . ']'] = 'Please upload an image file.';
            continue;
          }
        }
      }
    }
  }

  private function handle_custom_image_uploads()
  {
    if (!isset($_FILES['cmp_custom_files']) || !is_array($_FILES['cmp_custom_files'])) {
      return array();
    }

    $files = $_FILES['cmp_custom_files'];
    if (!isset($files['name']) || !is_array($files['name'])) {
      return array();
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $uploaded = array();

    foreach ($files['name'] as $key => $name) {
      $key = sanitize_key($key);
      if ($key === '') continue;

      $error = isset($files['error'][$key]) ? intval($files['error'][$key]) : UPLOAD_ERR_NO_FILE;
      if ($error !== UPLOAD_ERR_OK) continue;

      $file_array = array(
        'name' => $files['name'][$key],
        'type' => $files['type'][$key],
        'tmp_name' => $files['tmp_name'][$key],
        'error' => $files['error'][$key],
        'size' => $files['size'][$key],
      );

      if (isset($file_array['size']) && intval($file_array['size']) > 5 * 1024 * 1024) {
        continue;
      }

      $check = wp_check_filetype_and_ext($file_array['tmp_name'], $file_array['name']);
      $mime = isset($check['type']) ? $check['type'] : '';
      if ($mime === '' || strpos($mime, 'image/') !== 0) {
        continue;
      }

      $upload = wp_handle_upload($file_array, array('test_form' => false));
      if (!is_array($upload) || isset($upload['error'])) {
        continue;
      }

      $attachment = array(
        'post_mime_type' => $upload['type'],
        'post_title' => sanitize_file_name($upload['file']),
        'post_content' => '',
        'post_status' => 'inherit',
      );

      $attach_id = wp_insert_attachment($attachment, $upload['file']);
      if (is_wp_error($attach_id) || !$attach_id) {
        continue;
      }

      $metadata = wp_generate_attachment_metadata($attach_id, $upload['file']);
      if (is_array($metadata)) {
        wp_update_attachment_metadata($attach_id, $metadata);
      }

      $uploaded[$key] = intval($attach_id);
    }

    return $uploaded;
  }

  /**
   * Helper to update product meta
   */
  private function update_product_meta($product_id, $key, $value)
  {
    global $wpdb;
    $table_meta = $wpdb->prefix . 'cmp_product_meta';

    $wpdb->insert(
      $table_meta,
      array(
        'product_id' => $product_id,
        'meta_key' => $key,
        'meta_value' => $value
      ),
      array('%d', '%s', '%s')
    );
  }

  /**
   * Get classification data (if needed via AJAX)
   */
  public function get_classification_data()
  {
    // Since we pass it via wp_localize_script, this might not be needed immediately,
    // but good to have for future async loading.
    $json_path = plugin_dir_path(dirname(__FILE__)) . 'includes/data/classification-data.json';
    if (file_exists($json_path)) {
      $data = file_get_contents($json_path);
      wp_send_json_success(json_decode($data));
    } else {
      wp_send_json_error('Data file not found');
    }
  }
}
