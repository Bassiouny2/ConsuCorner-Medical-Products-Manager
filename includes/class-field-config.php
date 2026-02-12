<?php

class ConsuCorner_Medical_Products_Field_Config
{
  public static function get_sections()
  {
    return array(
      'step_1' => 'Step 1 (Classification)',
      'step_2' => 'Step 2 (Product Details)',
      'step_3' => 'Step 3 (Commercial)',
    );
  }

  public static function get_supported_types()
  {
    return array(
      'text' => 'Text',
      'textarea' => 'Textarea',
      'number' => 'Number',
      'email' => 'Email',
      'url' => 'URL',
      'date' => 'Date',
      'select' => 'Select (Dropdown)',
      'multiselect' => 'Multi-select (Checkbox list)',
      'radio' => 'Radio (Single choice)',
      'checkbox' => 'Checkbox (Yes/No)',
      'image' => 'Image Upload',
    );
  }

  public static function get_fields($section)
  {
    global $wpdb;
    $table = $wpdb->prefix . 'cmp_field_config';
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM {$table} WHERE section = %s AND is_active = 1 ORDER BY display_order ASC, id ASC",
        $section
      ),
      ARRAY_A
    );

    return is_array($rows) ? $rows : array();
  }

  public static function get_all_fields($section)
  {
    global $wpdb;
    $table = $wpdb->prefix . 'cmp_field_config';
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM {$table} WHERE section = %s ORDER BY display_order ASC, id ASC",
        $section
      ),
      ARRAY_A
    );

    return is_array($rows) ? $rows : array();
  }

  public static function upsert_field($section, $field_key, $payload)
  {
    global $wpdb;
    $table = $wpdb->prefix . 'cmp_field_config';

    $field_key = sanitize_key($field_key);
    if ($field_key === '') {
      return new WP_Error('invalid_field_key', 'Invalid field key');
    }

    $data = array(
      'section' => sanitize_text_field($section),
      'field_key' => $field_key,
      'field_label' => isset($payload['field_label']) ? sanitize_text_field($payload['field_label']) : '',
      'field_type' => isset($payload['field_type']) ? sanitize_text_field($payload['field_type']) : 'text',
      'field_options' => isset($payload['field_options']) ? wp_json_encode($payload['field_options']) : null,
      'is_required' => !empty($payload['is_required']) ? 1 : 0,
      'display_order' => isset($payload['display_order']) ? intval($payload['display_order']) : 0,
      'conditions' => isset($payload['conditions']) ? wp_json_encode($payload['conditions']) : null,
      'is_active' => isset($payload['is_active']) ? (empty($payload['is_active']) ? 0 : 1) : 1,
    );

    if ($data['field_label'] === '') {
      return new WP_Error('missing_label', 'Field label is required');
    }

    $existing_id = $wpdb->get_var(
      $wpdb->prepare(
        "SELECT id FROM {$table} WHERE section = %s AND field_key = %s LIMIT 1",
        $data['section'],
        $data['field_key']
      )
    );

    if ($existing_id) {
      $result = $wpdb->update(
        $table,
        $data,
        array('id' => intval($existing_id)),
        array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d'),
        array('%d')
      );
      return $result !== false ? intval($existing_id) : new WP_Error('db_update_failed', $wpdb->last_error);
    }

    $result = $wpdb->insert(
      $table,
      $data,
      array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d')
    );

    return $result ? intval($wpdb->insert_id) : new WP_Error('db_insert_failed', $wpdb->last_error);
  }

  public static function delete_field($id)
  {
    global $wpdb;
    $table = $wpdb->prefix . 'cmp_field_config';
    return $wpdb->delete($table, array('id' => intval($id)), array('%d')) !== false;
  }

  public static function toggle_field_active($id)
  {
    global $wpdb;
    $table = $wpdb->prefix . 'cmp_field_config';
    $current = $wpdb->get_var($wpdb->prepare("SELECT is_active FROM {$table} WHERE id = %d", intval($id)));
    $next = intval($current) === 1 ? 0 : 1;
    $wpdb->update($table, array('is_active' => $next), array('id' => intval($id)), array('%d'), array('%d'));
    return $next;
  }

  public static function parse_field_options($raw_options)
  {
    $decoded = json_decode((string) $raw_options, true);
    return is_array($decoded) ? $decoded : array();
  }

  public static function render_fields($section)
  {
    if (!class_exists('ConsuCorner_Medical_Products_Field_Config')) {
      return;
    }

    $fields = self::get_fields($section);
    if (empty($fields)) {
      return;
    }

    foreach ($fields as $field) {
      $field_key = isset($field['field_key']) ? $field['field_key'] : '';
      if ($field_key === '') continue;

      $label = isset($field['field_label']) ? $field['field_label'] : $field_key;
      $type = isset($field['field_type']) ? $field['field_type'] : 'text';
      $is_required = !empty($field['is_required']);
      $options = self::parse_field_options(isset($field['field_options']) ? $field['field_options'] : '');

      $name = 'cmp_custom[' . esc_attr($field_key) . ']';
      $id = 'cmp_custom_' . esc_attr($field_key);
      $placeholder = isset($options['placeholder']) ? (string) $options['placeholder'] : '';
      $help = isset($options['help']) ? (string) $options['help'] : '';
      $choices = isset($options['choices']) && is_array($options['choices']) ? $options['choices'] : array();

      echo '<div class="cmp-form-group">';
      echo '<label class="cmp-label" for="' . $id . '">' . esc_html($label);
      if ($is_required) {
        echo ' <span class="cmp-required">*</span>';
      }
      echo '</label>';

      if ($type === 'textarea') {
        echo '<textarea id="' . $id . '" name="' . $name . '" rows="3" class="cmp-textarea"' . ($is_required ? ' required' : '') . ($placeholder !== '' ? ' placeholder="' . esc_attr($placeholder) . '"' : '') . '></textarea>';
      } elseif ($type === 'select' || $type === 'multiselect') {
        if ($type === 'select') {
          echo '<select id="' . $id . '" name="' . $name . '" class="cmp-select"' . ($is_required ? ' required' : '') . '>';
          echo '<option value="">-- Select --</option>';
          foreach ($choices as $choice) {
            $value = is_array($choice) ? (isset($choice['value']) ? $choice['value'] : '') : $choice;
            $text = is_array($choice) ? (isset($choice['label']) ? $choice['label'] : $value) : $choice;
            if ($value === '') continue;
            echo '<option value="' . esc_attr($value) . '">' . esc_html($text) . '</option>';
          }
          echo '</select>';
        } else {
          $group_name = $name . '[]';
          echo '<div class="cmp-choice-list"' . ($is_required ? ' data-cmp-required-group="' . esc_attr($group_name) . '"' : '') . '>';
          foreach ($choices as $index => $choice) {
            $value = is_array($choice) ? (isset($choice['value']) ? $choice['value'] : '') : $choice;
            $text = is_array($choice) ? (isset($choice['label']) ? $choice['label'] : $value) : $choice;
            if ($value === '') continue;
            $cb_id = $id . '_' . intval($index);
            echo '<label class="cmp-choice-item" for="' . esc_attr($cb_id) . '">';
            echo '<input class="cmp-choice-control" type="checkbox" id="' . esc_attr($cb_id) . '" name="' . esc_attr($group_name) . '" value="' . esc_attr($value) . '" />';
            echo '<span class="cmp-choice-label">' . esc_html($text) . '</span>';
            echo '</label>';
          }
          echo '</div>';
        }
      } elseif ($type === 'radio') {
        echo '<div class="cmp-choice-list" role="radiogroup"' . ($is_required ? ' aria-required="true"' : '') . '>';
        foreach ($choices as $index => $choice) {
          $value = is_array($choice) ? (isset($choice['value']) ? $choice['value'] : '') : $choice;
          $text = is_array($choice) ? (isset($choice['label']) ? $choice['label'] : $value) : $choice;
          if ($value === '') continue;
          $radio_id = $id . '_' . intval($index);
          echo '<label class="cmp-choice-item" for="' . esc_attr($radio_id) . '">';
          $required_attr = ($is_required && intval($index) === 0) ? ' required' : '';
          echo '<input class="cmp-choice-control" type="radio" id="' . esc_attr($radio_id) . '" name="' . $name . '" value="' . esc_attr($value) . '"' . $required_attr . ' />';
          echo '<span class="cmp-choice-label">' . esc_html($text) . '</span>';
          echo '</label>';
        }
        echo '</div>';
      } elseif ($type === 'checkbox') {
        echo '<label class="cmp-choice-item" for="' . $id . '">';
        echo '<input class="cmp-choice-control" type="checkbox" id="' . $id . '" name="' . $name . '" value="1"' . ($is_required ? ' required' : '') . ' />';
        echo '<span class="cmp-choice-label">' . esc_html($placeholder !== '' ? $placeholder : 'Yes') . '</span>';
        echo '</label>';
      } elseif ($type === 'image') {
        $required_attr = $is_required ? ' required' : '';
        echo '<input type="file" id="' . $id . '" name="cmp_custom_files[' . esc_attr($field_key) . ']" class="cmp-input" accept="image/*"' . $required_attr . ' />';
      } else {
        $html_type = in_array($type, array('text', 'number', 'email', 'url', 'date'), true) ? $type : 'text';
        $extra = '';
        if ($html_type === 'number') {
          if (isset($options['min']) && $options['min'] !== '') $extra .= ' min="' . esc_attr($options['min']) . '"';
          if (isset($options['max']) && $options['max'] !== '') $extra .= ' max="' . esc_attr($options['max']) . '"';
          if (isset($options['step']) && $options['step'] !== '') $extra .= ' step="' . esc_attr($options['step']) . '"';
        }
        echo '<input type="' . esc_attr($html_type) . '" id="' . $id . '" name="' . $name . '" class="cmp-input"' . ($is_required ? ' required' : '') . ($placeholder !== '' ? ' placeholder="' . esc_attr($placeholder) . '"' : '') . $extra . ' />';
      }

      if ($help !== '') {
        echo '<div class="cmp-help-text">' . esc_html($help) . '</div>';
      }
      echo '</div>';
    }
  }
}
