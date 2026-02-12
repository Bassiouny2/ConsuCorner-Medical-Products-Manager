<?php

if (!current_user_can('manage_options')) {
  wp_die('Permission denied');
}

global $wpdb;
$table = $wpdb->prefix . 'cmp_field_config';

$notice = null;

if (isset($_GET['action'], $_GET['id'])) {
  $action = sanitize_text_field(wp_unslash($_GET['action']));
  $id = intval($_GET['id']);

  if ($action === 'delete' && check_admin_referer('cmp_form_builder_delete_' . $id)) {
    $ok = ConsuCorner_Medical_Products_Field_Config::delete_field($id);
    $notice = array('type' => $ok ? 'success' : 'error', 'message' => $ok ? 'Field deleted.' : 'Unable to delete field.');
  }

  if ($action === 'toggle' && check_admin_referer('cmp_form_builder_toggle_' . $id)) {
    $next = ConsuCorner_Medical_Products_Field_Config::toggle_field_active($id);
    $notice = array('type' => 'success', 'message' => $next ? 'Field enabled.' : 'Field disabled.');
  }
}

$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_row = null;
if ($edit_id) {
  $edit_row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $edit_id), ARRAY_A);
}

if (isset($_POST['cmp_form_builder_action']) && $_POST['cmp_form_builder_action'] === 'save_field') {
  check_admin_referer('cmp_form_builder_save', 'cmp_form_builder_nonce');

  $section = isset($_POST['section']) ? sanitize_text_field(wp_unslash($_POST['section'])) : '';
  $field_label = isset($_POST['field_label']) ? sanitize_text_field(wp_unslash($_POST['field_label'])) : '';
  $field_key = isset($_POST['field_key']) ? sanitize_key(wp_unslash($_POST['field_key'])) : '';
  $field_type = isset($_POST['field_type']) ? sanitize_text_field(wp_unslash($_POST['field_type'])) : 'text';
  $is_required = !empty($_POST['is_required']);
  $display_order = isset($_POST['display_order']) ? intval($_POST['display_order']) : 0;
  $is_active = isset($_POST['is_active']) ? (!empty($_POST['is_active']) ? 1 : 0) : 1;

  $placeholder = isset($_POST['placeholder']) ? sanitize_text_field(wp_unslash($_POST['placeholder'])) : '';
  $help = isset($_POST['help']) ? sanitize_textarea_field(wp_unslash($_POST['help'])) : '';
  $choices_raw = isset($_POST['choices']) ? wp_unslash($_POST['choices']) : '';
  $min = isset($_POST['min']) ? sanitize_text_field(wp_unslash($_POST['min'])) : '';
  $max = isset($_POST['max']) ? sanitize_text_field(wp_unslash($_POST['max'])) : '';
  $step = isset($_POST['step']) ? sanitize_text_field(wp_unslash($_POST['step'])) : '';

  $options = array();
  if ($placeholder !== '') $options['placeholder'] = $placeholder;
  if ($help !== '') $options['help'] = $help;

  $type_needs_choices = in_array($field_type, array('select', 'multiselect', 'radio'), true);
  if ($type_needs_choices) {
    $choices = array();
    $lines = preg_split("/\r\n|\n|\r/", (string) $choices_raw);
    foreach ($lines as $line) {
      $line = trim($line);
      if ($line === '') continue;
      if (strpos($line, '|') !== false) {
        $parts = array_map('trim', explode('|', $line, 2));
        $value = isset($parts[0]) ? $parts[0] : '';
        $label = isset($parts[1]) ? $parts[1] : $value;
        if ($value === '') continue;
        $choices[] = array('value' => $value, 'label' => $label);
      } else {
        $choices[] = array('value' => $line, 'label' => $line);
      }
    }
    $options['choices'] = $choices;
  }

  if ($field_type === 'number') {
    if ($min !== '') $options['min'] = $min;
    if ($max !== '') $options['max'] = $max;
    if ($step !== '') $options['step'] = $step;
  }

  $result = ConsuCorner_Medical_Products_Field_Config::upsert_field($section, $field_key, array(
    'field_label' => $field_label,
    'field_type' => $field_type,
    'is_required' => $is_required,
    'display_order' => $display_order,
    'field_options' => $options,
    'is_active' => $is_active,
  ));

  if (is_wp_error($result)) {
    $notice = array('type' => 'error', 'message' => $result->get_error_message());
  } else {
    $notice = array('type' => 'success', 'message' => 'Field saved.');
    $edit_id = 0;
    $edit_row = null;
  }
}

$sections = ConsuCorner_Medical_Products_Field_Config::get_sections();
$types = ConsuCorner_Medical_Products_Field_Config::get_supported_types();

$default_section = $edit_row && isset($edit_row['section']) ? $edit_row['section'] : 'step_2';
$default_type = $edit_row && isset($edit_row['field_type']) ? $edit_row['field_type'] : 'text';
$default_label = $edit_row && isset($edit_row['field_label']) ? $edit_row['field_label'] : '';
$default_key = $edit_row && isset($edit_row['field_key']) ? $edit_row['field_key'] : '';
$default_required = $edit_row && !empty($edit_row['is_required']);
$default_order = $edit_row && isset($edit_row['display_order']) ? intval($edit_row['display_order']) : 0;
$default_active = $edit_row ? (!empty($edit_row['is_active'])) : true;

$default_options = $edit_row ? ConsuCorner_Medical_Products_Field_Config::parse_field_options(isset($edit_row['field_options']) ? $edit_row['field_options'] : '') : array();
$default_placeholder = isset($default_options['placeholder']) ? (string) $default_options['placeholder'] : '';
$default_help = isset($default_options['help']) ? (string) $default_options['help'] : '';
$default_choices_lines = '';
if (isset($default_options['choices']) && is_array($default_options['choices'])) {
  $lines = array();
  foreach ($default_options['choices'] as $choice) {
    $value = is_array($choice) ? (isset($choice['value']) ? $choice['value'] : '') : $choice;
    $label = is_array($choice) ? (isset($choice['label']) ? $choice['label'] : $value) : $choice;
    if ($value === '') continue;
    $lines[] = $label !== $value ? ($value . '|' . $label) : $value;
  }
  $default_choices_lines = implode("\n", $lines);
}
$default_min = isset($default_options['min']) ? (string) $default_options['min'] : '';
$default_max = isset($default_options['max']) ? (string) $default_options['max'] : '';
$default_step = isset($default_options['step']) ? (string) $default_options['step'] : '';
?>

<div class="wrap">
  <h1>Form Builder</h1>

  <div class="cmp-container">
    <?php if ($notice) : ?>
      <div class="cmp-alert <?php echo $notice['type'] === 'success' ? 'cmp-alert--success' : 'cmp-alert--error'; ?>">
        <?php echo esc_html($notice['message']); ?>
      </div>
    <?php endif; ?>

    <div class="cmp-builder-layout">
      <div class="cmp-section">
        <div class="cmp-section-title"><?php echo $edit_id ? 'Edit Field' : 'Add Field'; ?></div>

        <form method="post">
          <?php wp_nonce_field('cmp_form_builder_save', 'cmp_form_builder_nonce'); ?>
          <input type="hidden" name="cmp_form_builder_action" value="save_field" />

          <div class="cmp-row">
            <div class="cmp-form-group">
              <label class="cmp-label">Step / Section <span class="cmp-required">*</span></label>
              <select class="cmp-select" name="section" required>
                <?php foreach ($sections as $section_key => $section_label) : ?>
                  <option value="<?php echo esc_attr($section_key); ?>" <?php selected($default_section, $section_key); ?>>
                    <?php echo esc_html($section_label); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="cmp-form-group">
              <label class="cmp-label">Field Type <span class="cmp-required">*</span></label>
              <select class="cmp-select" name="field_type" required data-cmp-field-type>
                <?php foreach ($types as $type_key => $type_label) : ?>
                  <option value="<?php echo esc_attr($type_key); ?>" <?php selected($default_type, $type_key); ?>>
                    <?php echo esc_html($type_label); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Field Label <span class="cmp-required">*</span></label>
            <input class="cmp-input" type="text" name="field_label" value="<?php echo esc_attr($default_label); ?>" required data-cmp-field-label />
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Field Key <span class="cmp-required">*</span></label>
            <input class="cmp-input" type="text" name="field_key" value="<?php echo esc_attr($default_key); ?>" required data-cmp-field-key />
            <div class="cmp-help-text">Example: license_number</div>
          </div>

          <div class="cmp-row">
            <div class="cmp-form-group">
              <label class="cmp-label">Placeholder</label>
              <input class="cmp-input" type="text" name="placeholder" value="<?php echo esc_attr($default_placeholder); ?>" />
            </div>

            <div class="cmp-form-group">
              <label class="cmp-label">Display Order</label>
              <input class="cmp-input" type="number" name="display_order" value="<?php echo esc_attr($default_order); ?>" />
            </div>
          </div>

          <div class="cmp-form-group">
            <label class="cmp-label">Help Text</label>
            <textarea class="cmp-textarea" name="help" rows="2"><?php echo esc_textarea($default_help); ?></textarea>
          </div>

          <div class="cmp-form-group" data-cmp-choice-wrapper>
            <label class="cmp-label">Choices</label>
            <textarea class="cmp-textarea" name="choices" rows="5" placeholder="One per line&#10;value|Label&#10;option2"><?php echo esc_textarea($default_choices_lines); ?></textarea>
            <div class="cmp-help-text">Used for Select, Multi-select, and Radio.</div>
          </div>

          <div class="cmp-row" data-cmp-number-wrapper>
            <div class="cmp-form-group">
              <label class="cmp-label">Min</label>
              <input class="cmp-input" type="text" name="min" value="<?php echo esc_attr($default_min); ?>" />
            </div>
            <div class="cmp-form-group">
              <label class="cmp-label">Max</label>
              <input class="cmp-input" type="text" name="max" value="<?php echo esc_attr($default_max); ?>" />
            </div>
          </div>

          <div class="cmp-form-group" data-cmp-number-wrapper>
            <label class="cmp-label">Step</label>
            <input class="cmp-input" type="text" name="step" value="<?php echo esc_attr($default_step); ?>" />
          </div>

          <div class="cmp-row">
            <div class="cmp-form-group">
              <label class="cmp-label">Required</label>
              <label class="cmp-choice-item" for="cmp_required_toggle">
                <input class="cmp-choice-control" type="checkbox" id="cmp_required_toggle" name="is_required" value="1" <?php checked($default_required); ?> />
                <span class="cmp-choice-label">Yes</span>
              </label>
            </div>

            <div class="cmp-form-group">
              <label class="cmp-label">Active</label>
              <label class="cmp-choice-item" for="cmp_active_toggle">
                <input class="cmp-choice-control" type="checkbox" id="cmp_active_toggle" name="is_active" value="1" <?php checked($default_active); ?> />
                <span class="cmp-choice-label">Enabled</span>
              </label>
            </div>
          </div>

          <div class="cmp-form-actions">
            <button type="submit" class="cmp-btn-primary"><?php echo $edit_id ? 'Update Field' : 'Add Field'; ?></button>
            <?php if ($edit_id) : ?>
              <a class="cmp-btn-secondary" href="<?php echo esc_url(admin_url('admin.php?page=cmp-form-builder')); ?>">Cancel</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <div class="cmp-section">
        <div class="cmp-section-title">Current Fields</div>

        <?php foreach ($sections as $section_key => $section_label) : ?>
          <?php $rows = ConsuCorner_Medical_Products_Field_Config::get_all_fields($section_key); ?>
          <div style="margin-top: 14px; margin-bottom: 10px; font-weight: 700; color: #0f172a;">
            <?php echo esc_html($section_label); ?>
          </div>

          <?php if (empty($rows)) : ?>
            <div class="cmp-help-text">No custom fields added yet.</div>
          <?php else : ?>
            <table class="cmp-table">
              <thead>
                <tr>
                  <th>Label</th>
                  <th>Key</th>
                  <th>Type</th>
                  <th>Required</th>
                  <th>Order</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row) : ?>
                  <tr>
                    <td><?php echo esc_html($row['field_label']); ?></td>
                    <td><code><?php echo esc_html($row['field_key']); ?></code></td>
                    <td><?php echo esc_html($row['field_type']); ?></td>
                    <td><?php echo !empty($row['is_required']) ? 'Yes' : 'No'; ?></td>
                    <td><?php echo intval($row['display_order']); ?></td>
                    <td><?php echo !empty($row['is_active']) ? 'Enabled' : 'Disabled'; ?></td>
                    <td style="text-align:right; white-space: nowrap;">
                      <a href="<?php echo esc_url(admin_url('admin.php?page=cmp-form-builder&edit=' . intval($row['id']))); ?>">Edit</a>
                      <?php
                      $toggle_url = wp_nonce_url(admin_url('admin.php?page=cmp-form-builder&action=toggle&id=' . intval($row['id'])), 'cmp_form_builder_toggle_' . intval($row['id']));
                      $delete_url = wp_nonce_url(admin_url('admin.php?page=cmp-form-builder&action=delete&id=' . intval($row['id'])), 'cmp_form_builder_delete_' . intval($row['id']));
                      ?>
                      | <a href="<?php echo esc_url($toggle_url); ?>"><?php echo !empty($row['is_active']) ? 'Disable' : 'Enable'; ?></a>
                      | <a href="<?php echo esc_url($delete_url); ?>" onclick="return confirm('Delete this field?');">Delete</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
