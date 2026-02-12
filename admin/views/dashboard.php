<div class="wrap">
  <h1>ConsuCorner Medical Products Dashboard</h1>

  <div class="cmp-container">
    <div class="cmp-row">
      <div class="cmp-info-box">
        <div class="cmp-info-box-title">Total Products</div>
        <div class="cmp-info-box-text" style="font-size: 24px; font-weight: bold;">
          <?php
          global $wpdb;
          $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cmp_products");
          echo esc_html($count);
          ?>
        </div>
      </div>

      <div class="cmp-info-box" style="background: #d1ecf1; border-color: #17a2b8;">
        <div class="cmp-info-box-title" style="color: #0c5460;">Low Stock</div>
        <div class="cmp-info-box-text" style="font-size: 24px; font-weight: bold; color: #0c5460;">
          <?php
          $low_stock = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cmp_products WHERE stock_quantity < 10");
          echo esc_html($low_stock);
          ?>
        </div>
      </div>
    </div>

    <h2 style="margin-top: 40px;">Recent Products</h2>
    <table class="wp-list-table widefat fixed striped">
      <thead>
        <tr>
          <th>Product Name</th>
          <th>SKU</th>
          <th>Specialty</th>
          <th>Stock</th>
          <th>Price</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $recent_products = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}cmp_products ORDER BY created_at DESC LIMIT 5");
        if ($recent_products) {
          foreach ($recent_products as $product) {
            echo '<tr>';
            echo '<td>' . esc_html($product->product_name) . '</td>';
            echo '<td>' . esc_html($product->sku) . '</td>';
            echo '<td>' . esc_html(ucfirst($product->specialty)) . '</td>';
            echo '<td>' . esc_html($product->stock_quantity) . '</td>';
            echo '<td>' . esc_html($product->price) . ' ' . esc_html($product->currency) . '</td>';
            echo '</tr>';
          }
        } else {
          echo '<tr><td colspan="5">No products found.</td></tr>';
        }
        ?>
      </tbody>
    </table>
  </div>
</div>