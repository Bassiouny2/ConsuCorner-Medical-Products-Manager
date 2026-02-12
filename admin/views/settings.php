<div class="wrap">
  <h1>Plugin Settings</h1>

  <div class="cmp-container">
    <form method="post" action="options.php">
      <?php
      // We would register settings via register_setting() in a real implementation
      // keeping it simple for now
      ?>
      <div class="cmp-section">
        <div class="cmp-section-title">General Settings</div>

        <div class="cmp-form-group">
          <label class="cmp-label">Default Currency</label>
          <input type="text" name="cmp_default_currency" class="cmp-input" value="EGP" disabled>
          <p class="description">Currently fixed to EGP.</p>
        </div>

        <div class="cmp-form-group">
          <label class="cmp-label">SKU Generation</label>
          <label>
            <input type="checkbox" name="cmp_auto_sku" checked disabled> Auto-generate SKU if empty
          </label>
        </div>
      </div>

      <div class="cmp-section">
        <div class="cmp-section-title">n8n Integration</div>

        <div class="cmp-form-group">
          <label class="cmp-label">Global Webhook URL</label>
          <input type="url" name="cmp_n8n_webhook" class="cmp-input" placeholder="https://n8n.yourdomain.com/webhook/..." disabled>
          <p class="description">Configure individual webhooks in the database for now.</p>
        </div>
      </div>

      <button type="button" class="cmp-btn-primary" disabled>Save Settings</button>
    </form>
  </div>
</div>