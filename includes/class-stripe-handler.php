<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Stripe_Handler {

    private $secret_key;
    private $publishable_key;
    private $webhook_secret;
    private $test_mode;

    public function __construct() {
        $settings = get_option('wpsfp_stripe_settings', array());

        $this->test_mode = !empty($settings['test_mode']);
        $this->secret_key = $settings['secret_key'] ?? '';
        $this->publishable_key = $settings['publishable_key'] ?? '';
        $this->webhook_secret = $settings['webhook_secret'] ?? '';

        if (!$this->is_configured()) {
            return;
        }

        // Include Stripe PHP library if available
        if (file_exists(WPSFP_PLUGIN_DIR . 'vendor/stripe/stripe-php/init.php')) {
            require_once WPSFP_PLUGIN_DIR . 'vendor/stripe/stripe-php/init.php';
        } else {
            // Use Stripe via API calls if library is not available
            add_action('admin_notices', array($this, 'stripe_library_notice'));
        }
    }

    public function is_configured() {
        return !empty($this->secret_key) && !empty($this->publishable_key);
    }

    public function create_payment_intent($amount, $currency, $form_id) {
        if (!$this->is_configured()) {
            throw new Exception(__('Stripe is not properly configured.', 'wp-smartforms-pro'));
        }

        $amount_cents = $this->convert_to_cents($amount, $currency);

        // Use Stripe library if available, otherwise use API
        if (class_exists('\Stripe\Stripe')) {
            return $this->create_payment_intent_with_library($amount_cents, $currency, $form_id);
        } else {
            return $this->create_payment_intent_with_api($amount_cents, $currency, $form_id);
        }
    }

    private function create_payment_intent_with_library($amount, $currency, $form_id) {
        \Stripe\Stripe::setApiKey($this->secret_key);

        $intent_data = array(
            'amount' => $amount,
            'currency' => strtolower($currency),
            'metadata' => array(
                'form_id' => $form_id,
                'plugin' => 'wp-smartforms-pro'
            ),
            'automatic_payment_methods' => array(
                'enabled' => true
            )
        );

        return \Stripe\PaymentIntent::create($intent_data);
    }

    private function create_payment_intent_with_api($amount, $currency, $form_id) {
        $url = 'https://api.stripe.com/v1/payment_intents';

        $data = array(
            'amount' => $amount,
            'currency' => strtolower($currency),
            'metadata[form_id]' => $form_id,
            'metadata[plugin]' => 'wp-smartforms-pro',
            'automatic_payment_methods[enabled]' => 'true'
        );

        $response = $this->make_stripe_request($url, $data);

        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }

        return $response;
    }

    public function retrieve_payment_intent($payment_intent_id) {
        if (!$this->is_configured()) {
            throw new Exception(__('Stripe is not properly configured.', 'wp-smartforms-pro'));
        }

        if (class_exists('\Stripe\Stripe')) {
            \Stripe\Stripe::setApiKey($this->secret_key);
            return \Stripe\PaymentIntent::retrieve($payment_intent_id);
        } else {
            $url = 'https://api.stripe.com/v1/payment_intents/' . $payment_intent_id;
            $response = $this->make_stripe_request($url, array(), 'GET');

            if (is_wp_error($response)) {
                throw new Exception($response->get_error_message());
            }

            return $response;
        }
    }

    public function handle_webhook($request) {
        if (!$this->is_configured()) {
            return new WP_Error('stripe_not_configured', __('Stripe is not configured.', 'wp-smartforms-pro'));
        }

        $payload = $request->get_body();
        $sig_header = $request->get_header('stripe-signature');

        if (empty($sig_header) || empty($this->webhook_secret)) {
            return new WP_Error('invalid_webhook', __('Invalid webhook signature.', 'wp-smartforms-pro'));
        }

        try {
            // Verify webhook signature
            if (class_exists('\Stripe\Webhook')) {
                \Stripe\Stripe::setApiKey($this->secret_key);
                $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $this->webhook_secret);
            } else {
                // Manual signature verification
                $event = $this->verify_webhook_signature($payload, $sig_header);
                if (!$event) {
                    return new WP_Error('invalid_signature', __('Webhook signature verification failed.', 'wp-smartforms-pro'));
                }
            }

            // Handle the event
            switch ($event['type']) {
                case 'payment_intent.succeeded':
                    $this->handle_payment_succeeded($event['data']['object']);
                    break;

                case 'payment_intent.payment_failed':
                    $this->handle_payment_failed($event['data']['object']);
                    break;

                case 'payment_intent.canceled':
                    $this->handle_payment_canceled($event['data']['object']);
                    break;

                default:
                    error_log('WP SmartForms Pro: Unhandled Stripe webhook event: ' . $event['type']);
                    break;
            }

            return rest_ensure_response(array('status' => 'success'));

        } catch (Exception $e) {
            error_log('WP SmartForms Pro Stripe Webhook Error: ' . $e->getMessage());
            return new WP_Error('webhook_error', $e->getMessage());
        }
    }

    private function handle_payment_succeeded($payment_intent) {
        $form_id = $payment_intent['metadata']['form_id'] ?? null;
        $payment_intent_id = $payment_intent['id'];
        $amount = $payment_intent['amount'];
        $currency = strtoupper($payment_intent['currency']);

        if (!$form_id) {
            error_log('WP SmartForms Pro: No form_id in payment intent metadata');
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
            'gateway' => 'stripe',
            'transaction_id' => $payment_intent_id,
            'payment_intent_id' => $payment_intent_id,
            'amount' => $this->convert_from_cents($amount, $currency),
            'currency' => $currency,
            'status' => 'completed',
            'gateway_response' => json_encode($payment_intent),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );

        $wpdb->insert($payments_table, $payment_data);

        // Send notification emails
        $this->send_payment_notification($submission, $payment_data);

        do_action('wpsfp_stripe_payment_succeeded', $submission, $payment_intent);
    }

    private function handle_payment_failed($payment_intent) {
        $form_id = $payment_intent['metadata']['form_id'] ?? null;
        $payment_intent_id = $payment_intent['id'];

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
                'gateway' => 'stripe',
                'payment_intent_id' => $payment_intent_id,
                'amount' => isset($payment_intent['amount']) ? $this->convert_from_cents($payment_intent['amount'], $payment_intent['currency']) : 0,
                'currency' => strtoupper($payment_intent['currency'] ?? 'USD'),
                'status' => 'failed',
                'gateway_response' => json_encode($payment_intent),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );

            $wpdb->insert($payments_table, $payment_data);
        }

        do_action('wpsfp_stripe_payment_failed', $submission, $payment_intent);
    }

    private function handle_payment_canceled($payment_intent) {
        $this->handle_payment_failed($payment_intent); // Same handling as failed
        do_action('wpsfp_stripe_payment_canceled', $payment_intent);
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
        $message .= "<li><strong>" . __('Gateway:', 'wp-smartforms-pro') . "</strong> Stripe</li>";
        $message .= "<li><strong>" . __('Status:', 'wp-smartforms-pro') . "</strong> " . ucfirst($payment_data['status']) . "</li>";
        $message .= "</ul>";

        $message .= "<hr>";
        $message .= "<p><strong>" . __('Form Data:', 'wp-smartforms-pro') . "</strong></p>";

        foreach ($data as $key => $value) {
            $message .= "<p><strong>" . esc_html(ucfirst(str_replace('_', ' ', $key))) . ":</strong> " . esc_html($value) . "</p>";
        }

        return $message;
    }

    private function make_stripe_request($url, $data, $method = 'POST') {
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key,
                'Content-Type' => 'application/x-www-form-urlencoded'
            ),
            'timeout' => 30
        );

        if ($method === 'POST' && !empty($data)) {
            $args['body'] = http_build_query($data);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);

        $decoded = json_decode($body, true);

        if ($code >= 400) {
            $error_message = $decoded['error']['message'] ?? __('Stripe API error', 'wp-smartforms-pro');
            return new WP_Error('stripe_api_error', $error_message);
        }

        return $decoded;
    }

    private function verify_webhook_signature($payload, $sig_header) {
        $elements = explode(',', $sig_header);
        $signature = null;
        $timestamp = null;

        foreach ($elements as $element) {
            $parts = explode('=', $element, 2);
            if (count($parts) === 2) {
                if ($parts[0] === 'v1') {
                    $signature = $parts[1];
                } elseif ($parts[0] === 't') {
                    $timestamp = $parts[1];
                }
            }
        }

        if (!$signature || !$timestamp) {
            return false;
        }

        // Check timestamp tolerance (5 minutes)
        if (abs(time() - $timestamp) > 300) {
            return false;
        }

        $signed_payload = $timestamp . '.' . $payload;
        $expected_signature = hash_hmac('sha256', $signed_payload, $this->webhook_secret);

        if (!hash_equals($expected_signature, $signature)) {
            return false;
        }

        return json_decode($payload, true);
    }

    private function convert_to_cents($amount, $currency) {
        // Zero-decimal currencies (amounts in smallest unit)
        $zero_decimal = array('BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF');

        if (in_array(strtoupper($currency), $zero_decimal)) {
            return intval($amount);
        }

        return intval($amount * 100);
    }

    private function convert_from_cents($amount, $currency) {
        // Zero-decimal currencies
        $zero_decimal = array('BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF');

        if (in_array(strtoupper($currency), $zero_decimal)) {
            return floatval($amount);
        }

        return floatval($amount / 100);
    }

    public function stripe_library_notice() {
        if (get_current_screen()->post_type !== 'wpsfp_form') {
            return;
        }

        echo '<div class="notice notice-warning">';
        echo '<p><strong>WP SmartForms Pro:</strong> ' . __('For optimal Stripe integration, consider installing the Stripe PHP library via Composer.', 'wp-smartforms-pro') . '</p>';
        echo '</div>';
    }
}