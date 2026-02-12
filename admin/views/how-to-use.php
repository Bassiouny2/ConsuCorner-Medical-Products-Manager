<?php

if (!current_user_can('manage_options')) {
  wp_die('Permission denied');
}

$links = array(
  'dashboard' => admin_url('admin.php?page=consucorner-medical-products'),
  'products' => admin_url('admin.php?page=cmp-products-list'),
  'add' => admin_url('admin.php?page=cmp-add-product'),
  'builder' => admin_url('admin.php?page=cmp-form-builder'),
  'settings' => admin_url('admin.php?page=cmp-settings'),
);
?>

<div class="wrap">
  <h1 class="wp-heading-inline">How to Use</h1>

  <div class="cmp-container" style="margin-top: 16px;">
    <div class="cmp-section">
      <div class="cmp-section-title">Quick Start</div>
      <div class="cmp-help-text" style="margin-top: 0;">
        Use these steps to configure the form, collect products, and review submissions with full audit data.
      </div>

      <div class="cmp-row" style="margin-top: 14px;">
        <div class="cmp-form-group">
          <div style="font-weight: 800; color:#0f172a;">1) Configure Custom Fields</div>
          <div class="cmp-help-text">Go to Form Builder and add fields by Step (Step 1/2/3).</div>
          <a class="cmp-btn-secondary" href="<?php echo esc_url($links['builder']); ?>">Open Form Builder</a>
        </div>
        <div class="cmp-form-group">
          <div style="font-weight: 800; color:#0f172a;">2) Submit a Product</div>
          <div class="cmp-help-text">Use Add New in the dashboard (or the frontend shortcode form).</div>
          <a class="cmp-btn-secondary" href="<?php echo esc_url($links['add']); ?>">Open Add New</a>
        </div>
        <div class="cmp-form-group">
          <div style="font-weight: 800; color:#0f172a;">3) Review Submissions</div>
          <div class="cmp-help-text">Open All Products, then click a product name to view full details.</div>
          <a class="cmp-btn-secondary" href="<?php echo esc_url($links['products']); ?>">Open All Products</a>
        </div>
      </div>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Dashboard Pages</div>
      <table class="cmp-table">
        <thead>
          <tr>
            <th style="width: 220px;">Page</th>
            <th>What it is</th>
            <th style="width: 220px;"></th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>Dashboard</strong></td>
            <td>High-level overview and quick access to tools.</td>
            <td style="text-align:right;"><a class="button button-small" href="<?php echo esc_url($links['dashboard']); ?>">Open</a></td>
          </tr>
          <tr>
            <td><strong>All Products</strong></td>
            <td>List of submitted products. Click any product to open Product Details.</td>
            <td style="text-align:right;"><a class="button button-small" href="<?php echo esc_url($links['products']); ?>">Open</a></td>
          </tr>
          <tr>
            <td><strong>Add New</strong></td>
            <td>Create a new product from the dashboard using the multi-step form.</td>
            <td style="text-align:right;"><a class="button button-small" href="<?php echo esc_url($links['add']); ?>">Open</a></td>
          </tr>
          <tr>
            <td><strong>Form Builder</strong></td>
            <td>Add/Edit/Enable/Disable custom fields per step. Supports select, radio, checkbox list, and image upload.</td>
            <td style="text-align:right;"><a class="button button-small" href="<?php echo esc_url($links['builder']); ?>">Open</a></td>
          </tr>
          <tr>
            <td><strong>Settings</strong></td>
            <td>Plugin configuration and integrations.</td>
            <td style="text-align:right;"><a class="button button-small" href="<?php echo esc_url($links['settings']); ?>">Open</a></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Frontend Usage</div>
      <table class="cmp-table">
        <thead>
          <tr>
            <th style="width: 260px;">Shortcode</th>
            <th>What it does</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><code>[cmp_product_form]</code></td>
            <td>Shows the multi-step product submission form on the frontend.</td>
          </tr>
          <tr>
            <td><code>[cmp_products_list]</code></td>
            <td>Shows a list/grid of products.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="cmp-section">
      <div class="cmp-section-title">Audit / Tracking (Critical)</div>
      <div class="cmp-help-text" style="margin-top: 0;">
        Each submission stores audit data so you can track who submitted, when, where it came from, and what happened in the form.
        Open a product → Product Details → Debug / Tracking.
      </div>

      <table class="cmp-table" style="margin-top: 12px;">
        <thead>
          <tr>
            <th style="width: 300px;">Stored Key</th>
            <th>Meaning</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><code>debug_actor</code></td>
            <td>Logged-in user identity (ID/login/email/roles) when available.</td>
          </tr>
          <tr>
            <td><code>debug_submission_id</code></td>
            <td>Client-side unique submission id for correlation.</td>
          </tr>
          <tr>
            <td><code>debug_client_context</code></td>
            <td>Client context (URL/referrer/user agent/timezone/screen).</td>
          </tr>
          <tr>
            <td><code>debug_client_fingerprint</code></td>
            <td>Hashed fingerprint to help correlate repeated submissions.</td>
          </tr>
          <tr>
            <td><code>debug_event_log</code></td>
            <td>Client event timeline (step views, field changes, validation, submit result).</td>
          </tr>
          <tr>
            <td><code>debug_server_context</code></td>
            <td>Server request context (IP/host/uri/method/time).</td>
          </tr>
          <tr>
            <td><code>debug_request_headers</code></td>
            <td>Request headers that help identify source (accept-language/origin/proxy headers).</td>
          </tr>
          <tr>
            <td><code>debug_request_snapshot</code></td>
            <td>Snapshot of submitted payload keys (core/meta/custom/image ids).</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

