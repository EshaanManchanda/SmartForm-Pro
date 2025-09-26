<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Payment_Handler {

    public function __construct() {
        add_action('wp_ajax_wpsfp_verify_razorpay_payment', array($this, 'verify_razorpay_payment'));
        add_action('wp_ajax_nopriv_wpsfp_verify_razorpay_payment', array($this, 'verify_razorpay_payment'));
    }

    public function verify_razorpay_payment() {
        check_ajax_referer('wpsfp_frontend_nonce', 'nonce');

        $payment_id = sanitize_text_field($_POST['razorpay_payment_id'] ?? '');
        $order_id = sanitize_text_field($_POST['razorpay_order_id'] ?? '');
        $signature = sanitize_text_field($_POST['razorpay_signature'] ?? '');
        $form_id = intval($_POST['form_id'] ?? 0);

        if (!$payment_id || !$order_id || !$signature || !$form_id) {
            wp_send_json_error(__('Missing payment verification data.', 'wp-smartforms-pro'));
        }

        try {
            $razorpay_handler = new WPSFP_Razorpay_Handler();
            $result = $razorpay_handler->handle_manual_payment_verification($payment_id, $order_id, $signature, $form_id);

            if ($result) {
                wp_send_json_success(__('Payment verified successfully.', 'wp-smartforms-pro'));
            } else {
                wp_send_json_error(__('Payment verification failed.', 'wp-smartforms-pro'));
            }

        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    public static function get_enabled_gateways() {
        $gateways = array();

        $stripe_settings = get_option('wpsfp_stripe_settings', array());
        if (!empty($stripe_settings['enabled']) && !empty($stripe_settings['publishable_key'])) {
            $gateways['stripe'] = array(
                'name' => 'Stripe',
                'description' => 'Pay with credit card, Apple Pay, Google Pay',
                'test_mode' => !empty($stripe_settings['test_mode'])
            );
        }

        $razorpay_settings = get_option('wpsfp_razorpay_settings', array());
        if (!empty($razorpay_settings['enabled']) && !empty($razorpay_settings['key_id'])) {
            $gateways['razorpay'] = array(
                'name' => 'Razorpay',
                'description' => 'Pay with UPI, cards, wallets, net banking',
                'test_mode' => !empty($razorpay_settings['test_mode'])
            );
        }

        return $gateways;
    }

    public static function get_payment_statistics() {
        global $wpdb;
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        $stats = array();

        // Total payments
        $stats['total_payments'] = intval($wpdb->get_var("SELECT COUNT(*) FROM $payments_table"));

        // Successful payments
        $stats['successful_payments'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM $payments_table WHERE status = 'completed'"
        ));

        // Failed payments
        $stats['failed_payments'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM $payments_table WHERE status = 'failed'"
        ));

        // Total revenue
        $stats['total_revenue'] = floatval($wpdb->get_var(
            "SELECT SUM(amount) FROM $payments_table WHERE status = 'completed'"
        ));

        // Revenue by gateway
        $gateway_revenue = $wpdb->get_results(
            "SELECT gateway, SUM(amount) as revenue FROM $payments_table
             WHERE status = 'completed'
             GROUP BY gateway"
        );

        $stats['revenue_by_gateway'] = array();
        foreach ($gateway_revenue as $row) {
            $stats['revenue_by_gateway'][$row->gateway] = floatval($row->revenue);
        }

        // Recent payments (last 30 days)
        $thirty_days_ago = date('Y-m-d H:i:s', strtotime('-30 days'));
        $stats['recent_payments'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $payments_table WHERE created_at >= %s",
            $thirty_days_ago
        )));

        $stats['recent_revenue'] = floatval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(amount) FROM $payments_table
             WHERE status = 'completed' AND created_at >= %s",
            $thirty_days_ago
        )));

        return $stats;
    }

    public static function get_payment_by_submission($submission_id) {
        global $wpdb;
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $payments_table WHERE submission_id = %d ORDER BY created_at DESC LIMIT 1",
            $submission_id
        ));
    }

    public static function get_payments_by_form($form_id, $limit = 50, $offset = 0) {
        global $wpdb;
        $payments_table = $wpdb->prefix . 'wpsfp_payments';
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';

        return $wpdb->get_results($wpdb->prepare(
            "SELECT p.*, s.form_id
             FROM $payments_table p
             INNER JOIN $submissions_table s ON p.submission_id = s.id
             WHERE s.form_id = %d
             ORDER BY p.created_at DESC
             LIMIT %d OFFSET %d",
            $form_id, $limit, $offset
        ));
    }

    public static function refund_payment($payment_id, $amount = null, $reason = '') {
        global $wpdb;
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        $payment = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $payments_table WHERE id = %d",
            $payment_id
        ));

        if (!$payment) {
            throw new Exception(__('Payment not found.', 'wp-smartforms-pro'));
        }

        if ($payment->status !== 'completed') {
            throw new Exception(__('Only completed payments can be refunded.', 'wp-smartforms-pro'));
        }

        $refund_amount = $amount ?? $payment->amount;

        try {
            if ($payment->gateway === 'stripe') {
                $stripe_handler = new WPSFP_Stripe_Handler();
                // Note: This would require implementing refund functionality in Stripe handler
                throw new Exception(__('Stripe refunds not implemented yet.', 'wp-smartforms-pro'));
            } elseif ($payment->gateway === 'razorpay') {
                $razorpay_handler = new WPSFP_Razorpay_Handler();
                // Note: This would require implementing refund functionality in Razorpay handler
                throw new Exception(__('Razorpay refunds not implemented yet.', 'wp-smartforms-pro'));
            } else {
                throw new Exception(__('Unknown payment gateway.', 'wp-smartforms-pro'));
            }

        } catch (Exception $e) {
            error_log('WP SmartForms Pro Refund Error: ' . $e->getMessage());
            throw $e;
        }
    }

    public static function format_currency($amount, $currency = 'USD') {
        $symbols = array(
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            'JPY' => '¥',
            'CAD' => 'C$',
            'AUD' => 'A$',
        );

        $symbol = $symbols[$currency] ?? $currency . ' ';
        return $symbol . number_format($amount, 2);
    }

    public static function get_currency_symbol($currency) {
        $symbols = array(
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            'JPY' => '¥',
            'CAD' => 'C$',
            'AUD' => 'A$',
        );

        return $symbols[$currency] ?? $currency;
    }
}