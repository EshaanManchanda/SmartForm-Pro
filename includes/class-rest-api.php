<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_REST_API {

    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {
        register_rest_route('wpsfp/v1', '/submit', array(
            'methods' => 'POST',
            'callback' => array($this, 'submit_form'),
            'permission_callback' => '__return_true',
            'args' => array(
                'form_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                ),
                'form_data' => array(
                    'required' => true,
                    'type' => 'object'
                )
            )
        ));

        register_rest_route('wpsfp/v1', '/payment-intent', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_payment_intent'),
            'permission_callback' => '__return_true',
            'args' => array(
                'form_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                ),
                'amount' => array(
                    'required' => true,
                    'type' => 'number'
                ),
                'currency' => array(
                    'required' => false,
                    'type' => 'string',
                    'default' => 'USD'
                ),
                'gateway' => array(
                    'required' => true,
                    'type' => 'string',
                    'enum' => array('stripe', 'razorpay')
                )
            )
        ));

        register_rest_route('wpsfp/v1', '/stripe/webhook', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_stripe_webhook'),
            'permission_callback' => '__return_true'
        ));

        register_rest_route('wpsfp/v1', '/razorpay/webhook', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_razorpay_webhook'),
            'permission_callback' => '__return_true'
        ));

        register_rest_route('wpsfp/v1', '/forms/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_form'),
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                )
            )
        ));

        register_rest_route('wpsfp/v1', '/submissions', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_submissions'),
                'permission_callback' => array($this, 'check_admin_permissions')
            ),
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'delete_submissions'),
                'permission_callback' => array($this, 'check_admin_permissions')
            )
        ));
    }

    public function submit_form($request) {
        $form_id = $request->get_param('form_id');
        $form_data = $request->get_param('form_data');

        // Verify form exists
        $form = get_post($form_id);
        if (!$form || $form->post_type !== 'wpsfp_form') {
            return new WP_Error('invalid_form', __('Form not found.', 'wp-smartforms-pro'), array('status' => 404));
        }

        // Get form configuration
        $form_config = get_post_meta($form_id, '_wpsfp_form_config', true);
        $form_settings = get_post_meta($form_id, '_wpsfp_form_settings', true);

        if (empty($form_config)) {
            return new WP_Error('form_error', __('Form configuration not found.', 'wp-smartforms-pro'), array('status' => 400));
        }

        $config = json_decode($form_config, true);
        if (!$config) {
            return new WP_Error('form_error', __('Invalid form configuration.', 'wp-smartforms-pro'), array('status' => 400));
        }

        // Validate form data
        $validation_result = $this->validate_form_data($form_data, $config);
        if (is_wp_error($validation_result)) {
            return $validation_result;
        }

        // Sanitize form data
        $sanitized_data = $this->sanitize_form_data($form_data, $config);

        // Save submission to database
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';

        $submission_data = array(
            'form_id' => $form_id,
            'user_id' => get_current_user_id() ?: null,
            'data' => json_encode($sanitized_data),
            'status' => 'pending',
            'payment_status' => !empty($form_settings['enable_payment']) ? 'pending' : 'none',
            'payment_amount' => !empty($form_settings['enable_payment']) ? floatval($form_settings['payment_amount']) : null,
            'payment_currency' => $form_settings['payment_currency'] ?? 'USD',
            'user_ip' => $this->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        );

        $result = $wpdb->insert($submissions_table, $submission_data);

        if ($result === false) {
            return new WP_Error('database_error', __('Failed to save submission.', 'wp-smartforms-pro'), array('status' => 500));
        }

        $submission_id = $wpdb->insert_id;

        // Send email notification if enabled
        if (!empty($form_settings['enable_email_notifications'])) {
            $this->send_email_notification($submission_id, $form, $sanitized_data, $form_settings);
        }

        $response = array(
            'success' => true,
            'submission_id' => $submission_id,
            'message' => $config['settings']['success_message'] ?? __('Thank you for your submission!', 'wp-smartforms-pro')
        );

        // If payment is required, return payment details
        if (!empty($form_settings['enable_payment'])) {
            $response['requires_payment'] = true;
            $response['payment_amount'] = floatval($form_settings['payment_amount']);
            $response['payment_currency'] = $form_settings['payment_currency'] ?? 'USD';
        }

        // Handle redirect
        if (!empty($form_settings['redirect_url'])) {
            $response['redirect_url'] = $form_settings['redirect_url'];
        }

        return rest_ensure_response($response);
    }

    public function create_payment_intent($request) {
        $form_id = $request->get_param('form_id');
        $amount = $request->get_param('amount');
        $currency = $request->get_param('currency');
        $gateway = $request->get_param('gateway');

        // Verify form exists and has payment enabled
        $form = get_post($form_id);
        if (!$form || $form->post_type !== 'wpsfp_form') {
            return new WP_Error('invalid_form', __('Form not found.', 'wp-smartforms-pro'), array('status' => 404));
        }

        $form_settings = get_post_meta($form_id, '_wpsfp_form_settings', true);
        if (empty($form_settings['enable_payment'])) {
            return new WP_Error('payment_disabled', __('Payment is not enabled for this form.', 'wp-smartforms-pro'), array('status' => 400));
        }

        try {
            if ($gateway === 'stripe') {
                $stripe_handler = new WPSFP_Stripe_Handler();
                $payment_intent = $stripe_handler->create_payment_intent($amount, $currency, $form_id);

                return rest_ensure_response(array(
                    'success' => true,
                    'client_secret' => $payment_intent->client_secret,
                    'gateway' => 'stripe'
                ));
            } elseif ($gateway === 'razorpay') {
                $razorpay_handler = new WPSFP_Razorpay_Handler();
                $order = $razorpay_handler->create_order($amount, $currency, $form_id);

                return rest_ensure_response(array(
                    'success' => true,
                    'order_id' => $order['id'],
                    'gateway' => 'razorpay'
                ));
            }
        } catch (Exception $e) {
            return new WP_Error('payment_error', $e->getMessage(), array('status' => 500));
        }

        return new WP_Error('invalid_gateway', __('Invalid payment gateway.', 'wp-smartforms-pro'), array('status' => 400));
    }

    public function handle_stripe_webhook($request) {
        $stripe_handler = new WPSFP_Stripe_Handler();
        return $stripe_handler->handle_webhook($request);
    }

    public function handle_razorpay_webhook($request) {
        $razorpay_handler = new WPSFP_Razorpay_Handler();
        return $razorpay_handler->handle_webhook($request);
    }

    public function get_form($request) {
        $form_id = $request->get_param('id');

        $form = get_post($form_id);
        if (!$form || $form->post_type !== 'wpsfp_form' || $form->post_status !== 'publish') {
            return new WP_Error('form_not_found', __('Form not found.', 'wp-smartforms-pro'), array('status' => 404));
        }

        $form_config = get_post_meta($form_id, '_wpsfp_form_config', true);
        $form_settings = get_post_meta($form_id, '_wpsfp_form_settings', true);

        return rest_ensure_response(array(
            'id' => $form->ID,
            'title' => $form->post_title,
            'config' => json_decode($form_config, true),
            'settings' => $form_settings
        ));
    }

    public function get_submissions($request) {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';

        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 20;
        $form_id = $request->get_param('form_id');
        $status = $request->get_param('status');

        $where_clauses = array();
        $where_values = array();

        if ($form_id) {
            $where_clauses[] = 'form_id = %d';
            $where_values[] = $form_id;
        }

        if ($status) {
            $where_clauses[] = 'status = %s';
            $where_values[] = $status;
        }

        $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
        $offset = ($page - 1) * $per_page;

        $query = "SELECT * FROM $submissions_table $where_sql ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $where_values[] = $per_page;
        $where_values[] = $offset;

        $submissions = $wpdb->get_results($wpdb->prepare($query, $where_values));

        $total_query = "SELECT COUNT(*) FROM $submissions_table $where_sql";
        $total = $wpdb->get_var($wpdb->prepare($total_query, array_slice($where_values, 0, -2)));

        return rest_ensure_response(array(
            'submissions' => $submissions,
            'total' => intval($total),
            'pages' => ceil($total / $per_page)
        ));
    }

    public function delete_submissions($request) {
        $ids = $request->get_param('ids');
        if (!is_array($ids)) {
            return new WP_Error('invalid_data', __('Invalid submission IDs.', 'wp-smartforms-pro'), array('status' => 400));
        }

        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        // Delete related payments first
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $payments_table WHERE submission_id IN ($placeholders)",
            $ids
        ));

        // Delete submissions
        $result = $wpdb->query($wpdb->prepare(
            "DELETE FROM $submissions_table WHERE id IN ($placeholders)",
            $ids
        ));

        return rest_ensure_response(array(
            'success' => $result !== false,
            'deleted' => $wpdb->rows_affected
        ));
    }

    public function check_admin_permissions() {
        return current_user_can('manage_options');
    }

    private function validate_form_data($form_data, $config) {
        if (!isset($config['fields']) || !is_array($config['fields'])) {
            return new WP_Error('validation_error', __('Invalid form configuration.', 'wp-smartforms-pro'));
        }

        $errors = array();

        foreach ($config['fields'] as $field) {
            $field_name = $field['name'] ?? '';
            $field_type = $field['type'] ?? '';
            $field_required = !empty($field['required']);
            $field_value = $form_data[$field_name] ?? '';

            if ($field_required && empty($field_value)) {
                $errors[] = sprintf(__('%s is required.', 'wp-smartforms-pro'), $field['label'] ?? $field_name);
                continue;
            }

            if (!empty($field_value)) {
                switch ($field_type) {
                    case 'email':
                        if (!is_email($field_value)) {
                            $errors[] = sprintf(__('%s must be a valid email address.', 'wp-smartforms-pro'), $field['label'] ?? $field_name);
                        }
                        break;
                    case 'number':
                        if (!is_numeric($field_value)) {
                            $errors[] = sprintf(__('%s must be a number.', 'wp-smartforms-pro'), $field['label'] ?? $field_name);
                        }
                        break;
                    case 'file':
                        // File validation would be handled separately
                        break;
                }
            }
        }

        if (!empty($errors)) {
            return new WP_Error('validation_error', implode(' ', $errors));
        }

        return true;
    }

    private function sanitize_form_data($form_data, $config) {
        $sanitized = array();

        foreach ($config['fields'] as $field) {
            $field_name = $field['name'] ?? '';
            $field_type = $field['type'] ?? 'text';
            $field_value = $form_data[$field_name] ?? '';

            if (empty($field_value)) {
                continue;
            }

            switch ($field_type) {
                case 'email':
                    $sanitized[$field_name] = sanitize_email($field_value);
                    break;
                case 'number':
                    $sanitized[$field_name] = floatval($field_value);
                    break;
                case 'textarea':
                    $sanitized[$field_name] = sanitize_textarea_field($field_value);
                    break;
                default:
                    $sanitized[$field_name] = sanitize_text_field($field_value);
                    break;
            }
        }

        return $sanitized;
    }

    private function send_email_notification($submission_id, $form, $data, $settings) {
        $email_settings = get_option('wpsfp_email_settings', array());

        $to = $settings['admin_email'] ?? get_option('admin_email');
        $subject = $settings['email_subject'] ?? sprintf(__('New submission for %s', 'wp-smartforms-pro'), $form->post_title);
        $from_name = $email_settings['from_name'] ?? get_bloginfo('name');
        $from_email = $email_settings['from_email'] ?? get_option('admin_email');

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            "From: $from_name <$from_email>"
        );

        $message = $this->build_email_message($form, $data, $submission_id);

        wp_mail($to, $subject, $message, $headers);
    }

    private function build_email_message($form, $data, $submission_id) {
        $message = "<h2>" . sprintf(__('New submission for %s', 'wp-smartforms-pro'), $form->post_title) . "</h2>";
        $message .= "<p><strong>" . __('Submission ID:', 'wp-smartforms-pro') . "</strong> $submission_id</p>";
        $message .= "<p><strong>" . __('Submitted on:', 'wp-smartforms-pro') . "</strong> " . current_time('F j, Y g:i a') . "</p>";
        $message .= "<hr>";

        foreach ($data as $key => $value) {
            $message .= "<p><strong>" . esc_html(ucfirst(str_replace('_', ' ', $key))) . ":</strong> " . esc_html($value) . "</p>";
        }

        return $message;
    }

    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');

        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '';
    }
}