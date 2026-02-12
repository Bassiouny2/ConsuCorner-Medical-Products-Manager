<?php

/**
 * n8n Integration Handler
 */

class ConsuCorner_Medical_Products_N8N
{

  /**
   * Trigger a webhook event
   *
   * @param string $event_name The name of the event (e.g., 'product_created')
   * @param array $payload The data to send
   */
  public function trigger_webhook($event_name, $payload)
  {
    global $wpdb;
    $table_webhooks = $wpdb->prefix . 'cmp_webhooks';
    $table_logs = $wpdb->prefix . 'cmp_webhook_logs';

    // Get active webhooks for this event
    $webhooks = $wpdb->get_results($wpdb->prepare(
      "SELECT * FROM $table_webhooks WHERE trigger_event = %s AND is_active = 1",
      $event_name
    ));

    if (! $webhooks) {
      return;
    }

    foreach ($webhooks as $webhook) {
      $this->send_request($webhook, $payload);
    }
  }

  /**
   * Send the actual HTTP request
   */
  private function send_request($webhook, $payload)
  {
    global $wpdb;
    $table_logs = $wpdb->prefix . 'cmp_webhook_logs';

    $args = array(
      'body'        => json_encode($payload),
      'headers'     => array('Content-Type' => 'application/json'),
      'timeout'     => $webhook->timeout,
      'blocking'    => true,
      'data_format' => 'body',
    );

    // Add Authentication
    if ($webhook->auth_type === 'basic') {
      $creds = json_decode($webhook->auth_credentials, true);
      $args['headers']['Authorization'] = 'Basic ' . base64_encode($creds['username'] . ':' . $creds['password']);
    } elseif ($webhook->auth_type === 'bearer') {
      $token = $webhook->auth_credentials;
      $args['headers']['Authorization'] = 'Bearer ' . $token;
    } elseif ($webhook->auth_type === 'api_key') {
      $creds = json_decode($webhook->auth_credentials, true);
      $args['headers'][$creds['key_name']] = $creds['key_value'];
    }

    $response = wp_remote_post($webhook->webhook_url, $args);

    $response_code = wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);
    $status = is_wp_error($response) ? 'failed' : ($response_code >= 200 && $response_code < 300 ? 'success' : 'failed');

    // Log the attempt
    $wpdb->insert(
      $table_logs,
      array(
        'webhook_id' => $webhook->id,
        'request_data' => json_encode($payload),
        'response_code' => $response_code,
        'response_body' => is_wp_error($response) ? $response->get_error_message() : $response_body,
        'status' => $status
      ),
      array('%d', '%s', '%d', '%s', '%s')
    );

    // Update last triggered
    if ($status === 'success') {
      $wpdb->update(
        $wpdb->prefix . 'cmp_webhooks',
        array('last_triggered' => current_time('mysql')),
        array('id' => $webhook->id),
        array('%s'),
        array('%d')
      );
    }
  }
}
