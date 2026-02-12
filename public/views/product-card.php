<div class="cmp-product-card" style="border: 1px solid #ddd; padding: 15px; margin: 10px; border-radius: 8px; width: 300px; display: inline-block; vertical-align: top;">
  <h3 style="margin-top: 0;"><?php echo esc_html($product->product_name); ?></h3>
  <p><strong>SKU:</strong> <?php echo esc_html($product->sku); ?></p>
  <p><strong>Specialty:</strong> <?php echo esc_html(ucfirst($product->specialty)); ?></p>
  <p><strong>Stock:</strong> <?php echo esc_html($product->stock_quantity); ?></p>
  <p class="price" style="font-size: 1.2em; color: #3498db; font-weight: bold;">
    <?php echo esc_html($product->price) . ' ' . esc_html($product->currency); ?>
  </p>
</div>