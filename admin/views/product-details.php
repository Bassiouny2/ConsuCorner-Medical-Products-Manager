<?php

if (!current_user_can('manage_options')) {
  wp_die('Permission denied');
}

global $wpdb;
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
if (!$product_id) {
  wp_die('Missing product_id');
}

$table_products = $wpdb->prefix . 'cmp_products';
$table_meta = $wpdb->prefix . 'cmp_product_meta';

$product = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_products} WHERE id = %d", $product_id), ARRAY_A);
if (!$product) {
  wp_die('Product not found');
}

$meta_rows = $wpdb->get_results($wpdb->prepare("SELECT meta_key, meta_value FROM {$table_meta} WHERE product_id = %d ORDER BY meta_key ASC", $product_id), ARRAY_A);
$meta = array();
foreach ($meta_rows as $row) {
  $meta[$row['meta_key']] = $row['meta_value'];
}

function cmp_render_kv_table($items, $descriptions = array())
{
  if (empty($items)) {
    echo '<div class="cmp-help-text">No data.</div>';
    return;
  }
  echo '<table class="cmp-table">';
  echo '<thead><tr><th style="width: 260px;">Field</th><th>Value</th><th style="width: 360px;">Meaning</th></tr></thead>';
  echo '<tbody>';
  foreach ($items as $k => $v) {
    $value = is_scalar($v) ? (string) $v : wp_json_encode($v, JSON_PRETTY_PRINT);
    $value_len = is_string($value) ? strlen($value) : 0;
    $last_char = $value_len ? $value[$value_len - 1] : '';
    $is_json = is_string($value) && ($value_len > 0) && (($value[0] === '{' && $last_char === '}') || ($value[0] === '[' && $last_char === ']'));
    $meaning = isset($descriptions[$k]) ? (string) $descriptions[$k] : '';
    echo '<tr>';
    echo '<td><code>' . esc_html($k) . '</code></td>';
    echo '<td>';
    if ($is_json) {
      echo '<pre style="margin:0;white-space:pre-wrap;word-break:break-word;">' . esc_html($value) . '</pre>';
    } else {
      echo '<div style="white-space:pre-wrap;word-break:break-word;">' . esc_html($value) . '</div>';
    }
    echo '</td>';
    echo '<td><div class="cmp-help-text" style="margin:0; white-space:pre-wrap; word-break:break-word;">' . esc_html($meaning !== '' ? $meaning : '—') . '</div></td>';
    echo '</tr>';
  }
  echo '</tbody>';
  echo '</table>';
}

$table_field_config = $wpdb->prefix . 'cmp_field_config';
$field_rows = $wpdb->get_results("SELECT section, field_key, field_label, field_type FROM {$table_field_config} ORDER BY id ASC", ARRAY_A);
$field_map = array();
foreach ($field_rows as $row) {
  $k = isset($row['field_key']) ? (string) $row['field_key'] : '';
  if ($k === '') continue;
  $field_map[$k] = array(
    'label' => isset($row['field_label']) ? (string) $row['field_label'] : $k,
    'type' => isset($row['field_type']) ? (string) $row['field_type'] : '',
    'section' => isset($row['section']) ? (string) $row['section'] : '',
  );
}

$core = array(
  'id' => $product['id'],
  'product_name' => $product['product_name'],
  'basic_name' => $product['basic_name'],
  'manufacturer' => $product['manufacturer'],
  'brand' => $product['brand'],
  'variant_name' => $product['variant_name'],
  'sku' => $product['sku'],
  'specialty' => $product['specialty'],
  'category' => $product['category'],
  'tool_type' => $product['tool_type'],
  'sub_type' => $product['sub_type'],
  'country_origin' => $product['country_origin'],
  'certifications' => $product['certifications'],
  'stock_quantity' => $product['stock_quantity'],
  'price' => $product['price'],
  'currency' => $product['currency'],
  'moq' => $product['moq'],
  'status' => $product['status'],
  'created_at' => $product['created_at'],
  'updated_at' => $product['updated_at'],
);

$core_desc = array(
  'id' => 'Internal product ID in the Medical Products database.',
  'product_name' => 'The product name entered in the form.',
  'basic_name' => 'Generic/basic name for the product (used for search/grouping).',
  'manufacturer' => 'Manufacturer name entered in the form.',
  'brand' => 'Brand name entered in the form (optional).',
  'variant_name' => 'Variant name entered in the form (optional).',
  'sku' => 'SKU entered in the form (must be unique).',
  'specialty' => 'Medical specialty selected in Step 1.',
  'category' => 'Category selected in Step 1 (depends on specialty).',
  'tool_type' => 'Tool Type selected in Step 1.',
  'sub_type' => 'Sub-Type selected in Step 1.',
  'country_origin' => 'Country of origin entered in the form.',
  'certifications' => 'Certifications entered in the form (CE, FDA, ISO, etc.).',
  'stock_quantity' => 'Stock quantity entered in Step 3.',
  'price' => 'Price entered in Step 3.',
  'currency' => 'Currency for price (currently fixed default).',
  'moq' => 'Minimum Order Quantity entered in Step 3.',
  'status' => 'Internal product status in the Medical Products database.',
  'created_at' => 'Time when this product record was created.',
  'updated_at' => 'Last update time for this product record.',
);

$debug = array();
foreach ($meta as $k => $v) {
  if (substr($k, 0, 6) === 'debug_' || substr($k, 0, 13) === 'custom_image_') {
    $debug[$k] = $v;
  }
}

$custom = array();
foreach ($meta as $k => $v) {
  if (substr($k, 0, 7) === 'custom_') {
    $custom[$k] = $v;
  }
}

$standard_meta_desc = array(
  'packaging_unit' => 'Packaging unit selected in Step 3 (e.g., box, pack, piece).',
  'qty_per_package' => 'Quantity per package entered in Step 3.',
  'shipping_weight' => 'Shipping weight entered in Step 3.',
  'dimensions' => 'Dimensions entered in Step 3.',
  'shipping_notes' => 'Extra shipping notes entered in Step 3.',
  'bulk_discount' => 'Whether bulk discount is available (Yes/No).',
);

$custom_desc = array();
foreach ($custom as $k => $v) {
  if (substr($k, 0, 7) !== 'custom_') continue;
  $field_key = substr($k, 7);
  if ($field_key === '') continue;
  if (isset($field_map[$field_key])) {
    $label = $field_map[$field_key]['label'];
    $type = $field_map[$field_key]['type'];
    $section = $field_map[$field_key]['section'];
    $custom_desc[$k] = 'Custom field from Form Builder: ' . $label . ($type !== '' ? (' (' . $type . ')') : '') . ($section !== '' ? (' · ' . $section) : '');
  } else {
    $custom_desc[$k] = 'Custom field submitted from the form.';
  }
}

$debug_desc = array(
  'debug_submission_id' => 'Unique submission ID generated in the browser for tracking.',
  'debug_client_context' => 'Client/browser context (URL, referrer, user agent, timezone, screen, start time).',
  'debug_client_fingerprint' => 'Hashed browser fingerprint used to correlate repeated submissions.',
  'debug_event_log' => 'Timeline of client events (step views, changes, validations, submit result).',
  'debug_actor' => 'Who submitted (logged-in user identity and roles).',
  'debug_request_headers' => 'Captured request headers that help identify where it came from.',
  'debug_server_context' => 'Server request context (IP, host, uri, method, time).',
  'debug_request_snapshot' => 'Snapshot of submitted payload (core/meta/custom keys/images).',
);

?>

<div class="wrap">
  <h1 class="wp-heading-inline">Product Details</h1>
  <a href="<?php echo esc_url(admin_url('admin.php?page=cmp-products-list')); ?>" class="page-title-action">Back to All Products</a>

  <div class="cmp-container" style="margin-top: 16px;">
    <div class="cmp-section">
      <div class="cmp-section-title">Summary</div>
      <div class="cmp-row">
        <div class="cmp-form-group">
          <div class="cmp-help-text">Product</div>
          <div style="font-weight: 800; font-size: 18px; color:#0f172a;"><?php echo esc_html($product['product_name']); ?></div>
          <div class="cmp-help-text">ID: <?php echo intval($product['id']); ?><?php if (!empty($product['sku'])) : ?> · SKU: <?php echo esc_html($product['sku']); ?><?php endif; ?></div>
        </div>
        <div class="cmp-form-group">
          <div class="cmp-help-text">Created</div>
          <div style="font-weight: 700; color:#0f172a;"><?php echo esc_html($product['created_at']); ?></div>
          <div class="cmp-help-text">Updated: <?php echo esc_html($product['updated_at']); ?></div>
        </div>
      </div>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Core Fields</div>
      <?php cmp_render_kv_table($core, $core_desc); ?>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Standard Meta</div>
      <?php
      $standard_meta = $meta;
      foreach (array_keys($custom) as $k) unset($standard_meta[$k]);
      foreach (array_keys($debug) as $k) unset($standard_meta[$k]);
      $std_desc = array();
      foreach ($standard_meta as $k => $v) {
        $std_desc[$k] = isset($standard_meta_desc[$k]) ? $standard_meta_desc[$k] : 'Standard metadata stored for this product.';
      }
      cmp_render_kv_table($standard_meta, $std_desc);
      ?>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Custom Fields</div>
      <?php
      $custom_desc_all = array();
      foreach ($custom as $k => $v) {
        $custom_desc_all[$k] = isset($custom_desc[$k]) ? $custom_desc[$k] : 'Custom field submitted from the form.';
      }
      cmp_render_kv_table($custom, $custom_desc_all);
      ?>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Debug / Tracking</div>
      <?php
      if (empty($debug)) {
        echo '<div class="cmp-help-text">No debug data stored for this product yet.</div>';
      } else {
        $render_debug = array();
        $render_debug_desc = array();
        foreach ($debug as $k => $v) {
          if (substr($k, 0, 13) === 'custom_image_') {
            $id = intval($v);
            $url = $id ? wp_get_attachment_url($id) : '';
            $render_debug[$k] = $url ? ($id . ' · ' . $url) : $v;
            $field_key = substr($k, 13);
            if ($field_key !== '' && isset($field_map[$field_key])) {
              $label = $field_map[$field_key]['label'];
              $render_debug_desc[$k] = 'Uploaded image for custom field: ' . $label . ' · Stored as attachment ID and URL.';
            } else {
              $render_debug_desc[$k] = 'Uploaded image stored as attachment ID and URL.';
            }
          } else {
            $render_debug[$k] = $v;
            $render_debug_desc[$k] = isset($debug_desc[$k]) ? $debug_desc[$k] : 'Debug metadata stored for auditing and troubleshooting.';
          }
        }
        if (isset($render_debug['debug_actor'])) {
          $decoded = json_decode((string) $render_debug['debug_actor'], true);
          if (is_array($decoded)) {
            $render_debug['debug_actor'] = wp_json_encode($decoded, JSON_PRETTY_PRINT);
          }
        }
        if (isset($render_debug['debug_request_headers'])) {
          $decoded = json_decode((string) $render_debug['debug_request_headers'], true);
          if (is_array($decoded)) {
            $render_debug['debug_request_headers'] = wp_json_encode($decoded, JSON_PRETTY_PRINT);
          }
        }
        if (isset($render_debug['debug_server_context'])) {
          $decoded = json_decode((string) $render_debug['debug_server_context'], true);
          if (is_array($decoded)) {
            $render_debug['debug_server_context'] = wp_json_encode($decoded, JSON_PRETTY_PRINT);
          }
        }
        if (isset($render_debug['debug_request_snapshot'])) {
          $decoded = json_decode((string) $render_debug['debug_request_snapshot'], true);
          if (is_array($decoded)) {
            $render_debug['debug_request_snapshot'] = wp_json_encode($decoded, JSON_PRETTY_PRINT);
          }
        }
        cmp_render_kv_table($render_debug, $render_debug_desc);
      }
      ?>
    </div>
  </div>
</div>
