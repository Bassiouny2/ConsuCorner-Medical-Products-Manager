<div class="wrap">
  <h1 class="wp-heading-inline">Medical Products</h1>
  <a href="<?php echo admin_url('admin.php?page=cmp-add-product'); ?>" class="page-title-action">Add New</a>

  <div class="cmp-container">
    <form method="get">
      <input type="hidden" name="page" value="cmp-products-list" />
      <?php
      // Simple search implementation
      $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
      ?>
      <p class="search-box">
        <label class="screen-reader-text" for="post-search-input">Search Products:</label>
        <input type="search" id="post-search-input" name="s" value="<?php echo esc_attr($search); ?>">
        <input type="submit" id="search-submit" class="button" value="Search Products">
      </p>
    </form>

    <table class="cmp-table" style="margin-top: 20px;">
      <thead>
        <tr>
          <th>Product Name</th>
          <th>SKU</th>
          <th>Specialty</th>
          <th>Category</th>
          <th>Stock</th>
          <th>Price</th>
          <th>Date</th>
          <th style="width: 120px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php
        global $wpdb;
        $query = "SELECT * FROM {$wpdb->prefix}cmp_products";

        if (! empty($search)) {
          $query .= $wpdb->prepare(" WHERE product_name LIKE %s OR sku LIKE %s", '%' . $search . '%', '%' . $search . '%');
        }

        $query .= " ORDER BY created_at DESC";

        $products = $wpdb->get_results($query);

        if ($products) {
          foreach ($products as $product) {
            $details_url = admin_url('admin.php?page=cmp-product-details&product_id=' . intval($product->id));
            echo '<tr>';
            echo '<td><strong><a href="' . esc_url($details_url) . '">' . esc_html($product->product_name) . '</a></strong></td>';
            echo '<td>' . esc_html($product->sku) . '</td>';
            echo '<td>' . esc_html(ucfirst($product->specialty)) . '</td>';
            echo '<td>' . esc_html(ucfirst(str_replace('_', ' ', $product->category))) . '</td>';
            echo '<td>' . esc_html($product->stock_quantity) . '</td>';
            echo '<td>' . esc_html($product->price) . ' ' . esc_html($product->currency) . '</td>';
            echo '<td>' . esc_html($product->created_at) . '</td>';
            echo '<td style="text-align:right; white-space:nowrap;"><a class="button button-small" href="' . esc_url($details_url) . '">View</a></td>';
            echo '</tr>';
          }
        } else {
          echo '<tr><td colspan="8">No products found.</td></tr>';
        }
        ?>
      </tbody>
    </table>
  </div>
</div>
