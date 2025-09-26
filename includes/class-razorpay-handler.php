<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Razorpay_Handler {

    private $key_id;
    private $key_secret;
    private $webhook_secret;
    private $test_mode;

    public function __construct() {
        $settings = get_option('wpsfp_razorpay_settings', array());

        $this->test_mode = !empty($settings['test_mode']);
        $this->key_id = $settings['key_id'] ?? '';
        $this->key_secret = $settings['key_secret'] ?? '';
        $this->webhook_secret = $settings['webhook_secret'] ?? '';

        if (!$this->is_configured()) {
            return;
        }

        // Include Razorpay PHP library if available
        if (file_exists(WPSFP_PLUGIN_DIR . 'vendor/razorpay/razorpay/src/Api.php')) {
            require_once WPSFP_PLUGIN_DIR . 'vendor/razorpay/razorpay/src/Api.php';
        } else {
            // Use Razorpay via API calls if library is not available
            add_action('admin_notices', array($this, 'razorpay_library_notice'));
        }
    }

    public function is_configured() {
        return !empty($this->key_id) && !empty($this->key_secret);
    }

    public function create_order($amount, $currency, $form_id) {
        if (!$this->is_configured()) {
            throw new Exception(__('Razorpay is not properly configured.', 'wp-smartforms-pro'));
        }

        $amount_paise = $this->convert_to_paise($amount, $currency);

        // Use Razorpay library if available, otherwise use API
        if (class_exists('Razorpay\Api\Api')) {
            return $this->create_order_with_library($amount_paise, $currency, $form_id);
        } else {
            return $this->create_order_with_api($amount_paise, $currency, $form_id);
        }
    }

    private function create_order_with_library($amount, $currency, $form_id) {
        $api = new \Razorpay\Api\Api($this->key_id, $this->key_secret);

        $order_data = array(
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'receipt' => 'wpsfp_' . $form_id . '_' . time(),
            'notes' => array(
                'form_id' => $form_id,
                'plugin' => 'wp-smartforms-pro'
            )
        );

        return $api->order->create($order_data);
    }

    private function create_order_with_api($amount, $currency, $form_id) {
        $url = 'https://api.razorpay.com/v1/orders';

        $data = array(
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'receipt' => 'wpsfp_' . $form_id . '_' . time(),
            'notes' => array(
                'form_id' => $form_id,
                'plugin' => 'wp-smartforms-pro'
            )
        );

        $response = $this->make_razorpay_request($url, $data);

        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }

        return $response;
    }

    public function verify_payment($payment_id, $order_id, $signature) {
        if (!$this->is_configured()) {
            throw new Exception(__('Razorpay is not properly configured.', 'wp-smartforms-pro'));
        }

        $generated_signature = hash_hmac('sha256', $order_id . '|' . $payment_id, $this->key_secret);

        return hash_equals($generated_signature, $signature);
    }

    public function retrieve_payment($payment_id) {
        if (!$this->is_configured()) {
            throw new Exception(__('Razorpay is not properly configured.', 'wp-smartforms-pro'));
        }

        if (class_exists('Razorpay\Api\Api')) {
            $api = new \Razorpay\Api\Api($this->key_id, $this->key_secret);
            return $api->payment->fetch($payment_id);
        } else {
            $url = 'https://api.razorpay.com/v1/payments/' . $payment_id;
            $response = $this->make_razorpay_request($url, array(), 'GET');

            if (is_wp_error($response)) {
                throw new Exception($response->get_error_message());
            }

            return $response;
        }
    }

    public function handle_webhook($request) {
        if (!$this->is_configured()) {
            return new WP_Error('razorpay_not_configured', __('Razorpay is not configured.', 'wp-smartforms-pro'));
        }

        $payload = $request->get_body();
        $signature = $request->get_header('x-razorpay-signature');

        if (empty($signature) || empty($this->webhook_secret)) {
            return new WP_Error('invalid_webhook', __('Invalid webhook signature.', 'wp-smartforms-pro'));
        }

        // Verify webhook signature
        if (!$this->verify_webhook_signature($payload, $signature)) {
            return new WP_Error('invalid_signature', __('Webhook signature verification failed.', 'wp-smartforms-pro'));
        }

        try {
            $event = json_decode($payload, true);

            if (!$event || !isset($event['event'])) {
                return new WP_Error('invalid_payload', __('Invalid webhook payload.', 'wp-smartforms-pro'));
            }

            // Handle the event
            switch ($event['event']) {
                case 'payment.captured':
                    $this->handle_payment_captured($event['payload']['payment']['entity']);
                    break;

                case 'payment.failed':
                    $this->handle_payment_failed($event['payload']['payment']['entity']);
                    break;

                case 'order.paid':
                    $this->handle_order_paid($event['payload']['order']['entity']);
                    break;

                default:
                    error_log('WP SmartForms Pro: Unhandled Razorpay webhook event: ' . $event['event']);
                    break;
            }

            return rest_ensure_response(array('status' => 'success'));

        } catch (Exception $e) {
            error_log('WP SmartForms Pro Razorpay Webhook Error: ' . $e->getMessage());
            return new WP_Error('webhook_error', $e->getMessage());
        }
    }

    private function handle_payment_captured($payment) {
        $order_id = $payment['order_id'] ?? null;
        $payment_id = $payment['id'];
        $amount = $payment['amount'];
        $currency = strtoupper($payment['currency']);

        if (!$order_id) {
            error_log('WP SmartForms Pro: No order_id in payment data');
            return;
        }

        // Get form_id from order notes
        $form_id = $this->get_form_id_from_order($order_id);
        if (!$form_id) {
            error_log('WP SmartForms Pro: No form_id found for order: ' . $order_id);
            return;
        }

        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        // Find the submission by form_id and pending payment status
        $submission = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $submissions_table
             WHERE form_id = %d
             AND payment_status = 'pending'
             ORDER BY created_at DESC
             LIMIT 1",
            $form_id
        ));

        if (!$submission) {
            error_log('WP SmartForms Pro: No pending submission found for form_id: ' . $form_id);
            return;
        }

        // Update submission status
        $wpdb->update(
            $submissions_table,
            array(
                'status' => 'completed',
                'payment_status' => 'completed',
                'updated_at' => current_time('mysql')
            ),
            array('id' => $submission->id),
            array('%s', '%s', '%s'),
            array('%d')
        );

        // Create payment record
        $payment_data = array(
            'submission_id' => $submission->id,
            'gateway' => 'razorpay',
            'transaction_id' => $payment_id,
            'payment_intent_id' => $order_id,
            'amount' => $this->convert_from_paise($amount, $currency),
            'currency' => $currency,
            'status' => 'completed',
            'gateway_response' => json_encode($payment),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );

        $wpdb->insert($payments_table, $payment_data);

        // Send notification emails
        $this->send_payment_notification($submission, $payment_data);

        do_action('wpsfp_razorpay_payment_captured', $submission, $payment);
    }

    private function handle_payment_failed($payment) {
        $order_id = $payment['order_id'] ?? null;
        $payment_id = $payment['id'];

        if (!$order_id) {
            return;
        }

        // Get form_id from order notes
        $form_id = $this->get_form_id_from_order($order_id);
        if (!$form_id) {
            return;
        }

        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        // Find the submission
        $submission = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $submissions_table
             WHERE form_id = %d
             AND payment_status = 'pending'
             ORDER BY created_at DESC
             LIMIT 1",
            $form_id
        ));

        if ($submission) {
            // Update submission status
            $wpdb->update(
                $submissions_table,
                array(
                    'status' => 'failed',
                    'payment_status' => 'failed',
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $submission->id),
                array('%s', '%s', '%s'),
                array('%d')
            );

            // Create payment record
            $payment_data = array(
                'submission_id' => $submission->id,
                'gateway' => 'razorpay',
                'transaction_id' => $payment_id,
                'payment_intent_id' => $order_id,
                'amount' => isset($payment['amount']) ? $this->convert_from_paise($payment['amount'], $payment['currency']) : 0,
                'currency' => strtoupper($payment['currency'] ?? 'INR'),
                'status' => 'failed',
                'gateway_response' => json_encode($payment),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );

            $wpdb->insert($payments_table, $payment_data);
        }

        do_action('wpsfp_razorpay_payment_failed', $submission, $payment);
    }

    private function handle_order_paid($order) {
        // Similar to payment captured but for order-level events
        $order_id = $order['id'];
        $form_id = $this->get_form_id_from_order_data($order);

        if ($form_id) {
            do_action('wpsfp_razorpay_order_paid', $order, $form_id);
        }
    }

    private function get_form_id_from_order($order_id) {
        try {
            if (class_exists('Razorpay\Api\Api')) {
                $api = new \Razorpay\Api\Api($this->key_id, $this->key_secret);
                $order = $api->order->fetch($order_id);
                return $order['notes']['form_id'] ?? null;
            } else {
                $url = 'https://api.razorpay.com/v1/orders/' . $order_id;
                $response = $this->make_razorpay_request($url, array(), 'GET');

                if (!is_wp_error($response)) {
                    return $response['notes']['form_id'] ?? null;
                }
            }
        } catch (Exception $e) {
            error_log('WP SmartForms Pro: Error fetching Razorpay order: ' . $e->getMessage());
        }

        return null;
    }

    private function get_form_id_from_order_data($order) {
        return $order['notes']['form_id'] ?? null;
    }

    private function send_payment_notification($submission, $payment_data) {
        $form = get_post($submission->form_id);
        if (!$form) return;

        $form_settings = get_post_meta($submission->form_id, '_wpsfp_form_settings', true);
        $email_settings = get_option('wpsfp_email_settings', array());

        $to = $form_settings['admin_email'] ?? get_option('admin_email');
        $subject = sprintf(__('Payment Received - %s', 'wp-smartforms-pro'), $form->post_title);
        $from_name = $email_settings['from_name'] ?? get_bloginfo('name');
        $from_email = $email_settings['from_email'] ?? get_option('admin_email');

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            "From: $from_name <$from_email>"
        );

        $message = $this->build_payment_email($form, $submission, $payment_data);

        wp_mail($to, $subject, $message, $headers);
    }

    private function build_payment_email($form, $submission, $payment_data) {
        $data = json_decode($submission->data, true);

        $message = "<h2>" . sprintf(__('Payment Received - %s', 'wp-smartforms-pro'), $form->post_title) . "</h2>";
        $message .= "<p><strong>" . __('Payment Details:', 'wp-smartforms-pro') . "</strong></p>";
        $message .= "<ul>";
        $message .= "<li><strong>" . __('Amount:', 'wp-smartforms-pro') . "</strong> " . $payment_data['currency'] . " " . number_format($payment_data['amount'], 2) . "</li>";
        $message .= "<li><strong>" . __('Transaction ID:', 'wp-smartforms-pro') . "</strong> " . $payment_data['transaction_id'] . "</li>";
        $message .= "<li><strong>" . __('Gateway:', 'wp-smartforms-pro') . "</strong> Razorpay</li>";
        $message .= "<li><strong>" . __('Status:', 'wp-smartforms-pro') . "</strong> " . ucfirst($payment_data['status']) . "</li>";
        $message .= "</ul>";

        $message .= "<hr>";
        $message .= "<p><strong>" . __('Form Data:', 'wp-smartforms-pro') . "</strong></p>";

        foreach ($data as $key => $value) {
            $message .= "<p><strong>" . esc_html(ucfirst(str_replace('_', ' ', $key))) . ":</strong> " . esc_html($value) . "</p>";
        }

        return $message;
    }

    private function make_razorpay_request($url, $data, $method = 'POST') {
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($this->key_id . ':' . $this->key_secret),
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );

        if ($method === 'POST' && !empty($data)) {
            $args['body'] = json_encode($data);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);

        $decoded = json_decode($body, true);

        if ($code >= 400) {
            $error_message = $decoded['error']['description'] ?? __('Razorpay API error', 'wp-smartforms-pro');
            return new WP_Error('razorpay_api_error', $error_message);
        }

        return $decoded;
    }

    private function verify_webhook_signature($payload, $signature) {
        if (empty($this->webhook_secret)) {
            return false;
        }

        $expected_signature = hash_hmac('sha256', $payload, $this->webhook_secret);

        return hash_equals($expected_signature, $signature);
    }

    private function convert_to_paise($amount, $currency) {
        // Most currencies use paise/cents (divide by 100)
        // But some currencies like JPY don't have sub-units
        $no_decimal = array('JPY', 'KRW', 'VND', 'CLP', 'PYG', 'UGX', 'RWF', 'GNF', 'BIF', 'XAF', 'XOF', 'XPF', 'KMF', 'DJF', 'MGA');

        if (in_array(strtoupper($currency), $no_decimal)) {
            return intval($amount);
        }

        return intval($amount * 100);
    }

    private function convert_from_paise($amount, $currency) {
        // Convert back from smallest currency unit
        $no_decimal = array('JPY', 'KRW', 'VND', 'CLP', 'PYG', 'UGX', 'RWF', 'GNF', 'BIF', 'XAF', 'XOF', 'XPF', 'KMF', 'DJF', 'MGA');

        if (in_array(strtoupper($currency), $no_decimal)) {
            return floatval($amount);
        }

        return floatval($amount / 100);
    }

    public function razorpay_library_notice() {
        if (get_current_screen()->post_type !== 'wpsfp_form') {
            return;
        }

        echo '<div class="notice notice-warning">';
        echo '<p><strong>WP SmartForms Pro:</strong> ' . __('For optimal Razorpay integration, consider installing the Razorpay PHP library via Composer.', 'wp-smartforms-pro') . '</p>';
        echo '</div>';
    }

    public function handle_manual_payment_verification($payment_id, $order_id, $signature, $form_id) {
        // Manual verification for frontend payments
        if (!$this->verify_payment($payment_id, $order_id, $signature)) {
            throw new Exception(__('Payment verification failed.', 'wp-smartforms-pro'));
        }

        // Get payment details from Razorpay
        $payment = $this->retrieve_payment($payment_id);

        if ($payment['status'] !== 'captured') {
            throw new Exception(__('Payment is not captured.', 'wp-smartforms-pro'));
        }

        // Process the payment manually (similar to webhook handling)
        $this->handle_payment_captured($payment);

        return true;
    }
}