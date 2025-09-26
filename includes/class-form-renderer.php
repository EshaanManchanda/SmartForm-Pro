<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Form_Renderer {

    public function __construct() {
        add_shortcode('wpsfp_form', array($this, 'render_form_shortcode'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('init', array($this, 'register_gutenberg_block'));
        add_action('wp_ajax_wpsfp_submit_form', array($this, 'handle_ajax_submission'));
        add_action('wp_ajax_nopriv_wpsfp_submit_form', array($this, 'handle_ajax_submission'));
    }

    public function enqueue_frontend_scripts() {
        wp_enqueue_style(
            'wpsfp-frontend-style',
            WPSFP_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            WPSFP_VERSION
        );

        wp_enqueue_script(
            'wpsfp-frontend-script',
            WPSFP_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            WPSFP_VERSION,
            true
        );

        wp_localize_script('wpsfp-frontend-script', 'wpsfp_frontend', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('wpsfp/v1/'),
            'nonce' => wp_create_nonce('wpsfp_frontend_nonce'),
            'strings' => array(
                'processing' => __('Processing...', 'wp-smartforms-pro'),
                'success' => __('Thank you for your submission!', 'wp-smartforms-pro'),
                'error' => __('An error occurred. Please try again.', 'wp-smartforms-pro'),
                'payment_processing' => __('Processing payment...', 'wp-smartforms-pro'),
                'payment_success' => __('Payment successful!', 'wp-smartforms-pro'),
                'payment_failed' => __('Payment failed. Please try again.', 'wp-smartforms-pro'),
            )
        ));

        // Load Stripe.js conditionally
        $stripe_settings = get_option('wpsfp_stripe_settings', array());
        if (!empty($stripe_settings['enabled']) && !empty($stripe_settings['publishable_key'])) {
            wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', array(), null, true);
        }

        // Load Razorpay.js conditionally
        $razorpay_settings = get_option('wpsfp_razorpay_settings', array());
        if (!empty($razorpay_settings['enabled']) && !empty($razorpay_settings['key_id'])) {
            wp_enqueue_script('razorpay-js', 'https://checkout.razorpay.com/v1/checkout.js', array(), null, true);
        }
    }

    public function render_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
            'class' => ''
        ), $atts, 'wpsfp_form');

        $form_id = intval($atts['id']);
        if (!$form_id) {
            return '<p>' . __('Form ID is required.', 'wp-smartforms-pro') . '</p>';
        }

        return $this->render_form($form_id, $atts['class']);
    }

    public function render_form($form_id, $extra_classes = '') {
        $form = get_post($form_id);

        if (!$form || $form->post_type !== 'wpsfp_form' || $form->post_status !== 'publish') {
            return '<p>' . __('Form not found or not published.', 'wp-smartforms-pro') . '</p>';
        }

        $form_config = get_post_meta($form_id, '_wpsfp_form_config', true);
        $form_settings = get_post_meta($form_id, '_wpsfp_form_settings', true);

        if (empty($form_config)) {
            return '<p>' . __('Form configuration not found.', 'wp-smartforms-pro') . '</p>';
        }

        $config = json_decode($form_config, true);
        if (!$config || empty($config['fields'])) {
            return '<p>' . __('No form fields configured.', 'wp-smartforms-pro') . '</p>';
        }

        // Increment form views
        $this->increment_form_views($form_id);

        ob_start();
        $this->render_form_html($form_id, $config, $form_settings, $extra_classes);
        return ob_get_clean();
    }

    private function render_form_html($form_id, $config, $settings, $extra_classes) {
        $form_classes = 'wpsfp-form ' . $extra_classes;
        $enable_payment = !empty($settings['enable_payment']);

        ?>
        <form class="<?php echo esc_attr($form_classes); ?>"
              data-form-id="<?php echo esc_attr($form_id); ?>"
              data-enable-payment="<?php echo $enable_payment ? 'true' : 'false'; ?>"
              data-payment-amount="<?php echo esc_attr($settings['payment_amount'] ?? ''); ?>"
              data-payment-currency="<?php echo esc_attr($settings['payment_currency'] ?? 'USD'); ?>">

            <?php wp_nonce_field('wpsfp_form_' . $form_id, 'wpsfp_nonce'); ?>

            <div class="wpsfp-form-fields">
                <?php foreach ($config['fields'] as $field): ?>
                    <div class="wpsfp-form-field wpsfp-field-<?php echo esc_attr($field['type']); ?>"
                         data-field-type="<?php echo esc_attr($field['type']); ?>">
                        <?php $this->render_field($field); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($enable_payment): ?>
                <div class="wpsfp-payment-section" style="display: none;">
                    <h3><?php _e('Payment Information', 'wp-smartforms-pro'); ?></h3>

                    <?php if ($this->is_stripe_enabled()): ?>
                        <div class="wpsfp-payment-method" data-gateway="stripe">
                            <label>
                                <input type="radio" name="payment_gateway" value="stripe" checked>
                                <?php _e('Pay with Stripe', 'wp-smartforms-pro'); ?>
                            </label>
                            <div class="wpsfp-stripe-elements" style="margin-top: 10px;">
                                <!-- Stripe Elements will be mounted here -->
                                <div id="wpsfp-stripe-card-element"></div>
                                <div id="wpsfp-stripe-card-errors" role="alert"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($this->is_razorpay_enabled()): ?>
                        <div class="wpsfp-payment-method" data-gateway="razorpay">
                            <label>
                                <input type="radio" name="payment_gateway" value="razorpay" <?php echo !$this->is_stripe_enabled() ? 'checked' : ''; ?>>
                                <?php _e('Pay with Razorpay', 'wp-smartforms-pro'); ?>
                            </label>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="wpsfp-form-actions">
                <button type="submit" class="wpsfp-submit-btn">
                    <?php echo esc_html($config['settings']['submit_button_text'] ?? __('Submit', 'wp-smartforms-pro')); ?>
                </button>
            </div>

            <div class="wpsfp-form-messages">
                <!-- Success/error messages will be displayed here -->
            </div>
        </form>

        <?php if ($enable_payment): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof WPSFP_Payment !== 'undefined') {
                        WPSFP_Payment.init({
                            formId: <?php echo $form_id; ?>,
                            stripeEnabled: <?php echo $this->is_stripe_enabled() ? 'true' : 'false'; ?>,
                            razorpayEnabled: <?php echo $this->is_razorpay_enabled() ? 'true' : 'false'; ?>,
                            stripeKey: '<?php echo esc_js($this->get_stripe_publishable_key()); ?>',
                            razorpayKey: '<?php echo esc_js($this->get_razorpay_key_id()); ?>'
                        });
                    }
                });
            </script>
        <?php endif; ?>
        <?php
    }

    private function render_field($field) {
        $field_name = esc_attr($field['name']);
        $field_id = esc_attr($field['id']);
        $field_label = esc_html($field['label']);
        $field_required = !empty($field['required']);
        $required_attr = $field_required ? 'required' : '';
        $required_mark = $field_required ? '<span class="wpsfp-required">*</span>' : '';

        ?>
        <label for="<?php echo $field_id; ?>" class="wpsfp-field-label">
            <?php echo $field_label . $required_mark; ?>
        </label>

        <?php
        switch ($field['type']) {
            case 'text':
            case 'email':
            case 'number':
                $this->render_input_field($field);
                break;
            case 'textarea':
                $this->render_textarea_field($field);
                break;
            case 'select':
                $this->render_select_field($field);
                break;
            case 'radio':
                $this->render_radio_field($field);
                break;
            case 'checkbox':
                $this->render_checkbox_field($field);
                break;
            case 'file':
                $this->render_file_field($field);
                break;
            case 'payment':
                $this->render_payment_field($field);
                break;
            default:
                $this->render_input_field($field);
                break;
        }

        if (!empty($field['description'])) {
            echo '<p class="wpsfp-field-description">' . esc_html($field['description']) . '</p>';
        }
    }

    private function render_input_field($field) {
        $type = esc_attr($field['type']);
        $name = esc_attr($field['name']);
        $id = esc_attr($field['id']);
        $placeholder = esc_attr($field['placeholder'] ?? '');
        $required = !empty($field['required']) ? 'required' : '';
        $class = esc_attr($field['css_class'] ?? '');

        $extra_attrs = '';
        if ($type === 'number') {
            if (!empty($field['min'])) $extra_attrs .= ' min="' . esc_attr($field['min']) . '"';
            if (!empty($field['max'])) $extra_attrs .= ' max="' . esc_attr($field['max']) . '"';
            if (!empty($field['step'])) $extra_attrs .= ' step="' . esc_attr($field['step']) . '"';
        }

        echo '<input type="' . $type . '" name="' . $name . '" id="' . $id . '" placeholder="' . $placeholder . '" class="wpsfp-input ' . $class . '" ' . $required . $extra_attrs . '>';
    }

    private function render_textarea_field($field) {
        $name = esc_attr($field['name']);
        $id = esc_attr($field['id']);
        $placeholder = esc_attr($field['placeholder'] ?? '');
        $required = !empty($field['required']) ? 'required' : '';
        $class = esc_attr($field['css_class'] ?? '');
        $default_value = esc_textarea($field['default_value'] ?? '');

        echo '<textarea name="' . $name . '" id="' . $id . '" placeholder="' . $placeholder . '" class="wpsfp-textarea ' . $class . '" ' . $required . '>' . $default_value . '</textarea>';
    }

    private function render_select_field($field) {
        $name = esc_attr($field['name']);
        $id = esc_attr($field['id']);
        $required = !empty($field['required']) ? 'required' : '';
        $class = esc_attr($field['css_class'] ?? '');

        echo '<select name="' . $name . '" id="' . $id . '" class="wpsfp-select ' . $class . '" ' . $required . '>';
        echo '<option value="">' . __('Choose an option', 'wp-smartforms-pro') . '</option>';

        if (!empty($field['options'])) {
            foreach ($field['options'] as $option) {
                $value = esc_attr($option['value']);
                $label = esc_html($option['label']);
                echo '<option value="' . $value . '">' . $label . '</option>';
            }
        }

        echo '</select>';
    }

    private function render_radio_field($field) {
        $name = esc_attr($field['name']);
        $required = !empty($field['required']) ? 'required' : '';
        $class = esc_attr($field['css_class'] ?? '');

        if (!empty($field['options'])) {
            echo '<div class="wpsfp-radio-group ' . $class . '">';
            foreach ($field['options'] as $index => $option) {
                $value = esc_attr($option['value']);
                $label = esc_html($option['label']);
                $option_id = $field['id'] . '_' . $index;

                echo '<label class="wpsfp-radio-option">';
                echo '<input type="radio" name="' . $name . '" id="' . $option_id . '" value="' . $value . '" ' . $required . '>';
                echo '<span>' . $label . '</span>';
                echo '</label>';
            }
            echo '</div>';
        }
    }

    private function render_checkbox_field($field) {
        $name = esc_attr($field['name']) . '[]';
        $required = !empty($field['required']) ? 'required' : '';
        $class = esc_attr($field['css_class'] ?? '');

        if (!empty($field['options'])) {
            echo '<div class="wpsfp-checkbox-group ' . $class . '">';
            foreach ($field['options'] as $index => $option) {
                $value = esc_attr($option['value']);
                $label = esc_html($option['label']);
                $option_id = $field['id'] . '_' . $index;

                echo '<label class="wpsfp-checkbox-option">';
                echo '<input type="checkbox" name="' . $name . '" id="' . $option_id . '" value="' . $value . '" ' . $required . '>';
                echo '<span>' . $label . '</span>';
                echo '</label>';
            }
            echo '</div>';
        }
    }

    private function render_file_field($field) {
        $name = esc_attr($field['name']);
        $id = esc_attr($field['id']);
        $required = !empty($field['required']) ? 'required' : '';
        $class = esc_attr($field['css_class'] ?? '');

        $accept = '';
        if (!empty($field['allowed_types'])) {
            $types = explode(',', $field['allowed_types']);
            $extensions = array_map(function($type) {
                return '.' . trim($type);
            }, $types);
            $accept = 'accept="' . esc_attr(implode(',', $extensions)) . '"';
        }

        echo '<input type="file" name="' . $name . '" id="' . $id . '" class="wpsfp-file ' . $class . '" ' . $required . ' ' . $accept . '>';

        if (!empty($field['max_size'])) {
            echo '<p class="wpsfp-file-info">' . sprintf(__('Maximum file size: %s MB', 'wp-smartforms-pro'), $field['max_size']) . '</p>';
        }

        if (!empty($field['allowed_types'])) {
            echo '<p class="wpsfp-file-info">' . sprintf(__('Allowed file types: %s', 'wp-smartforms-pro'), $field['allowed_types']) . '</p>';
        }
    }

    private function render_payment_field($field) {
        $amount = !empty($field['amount']) ? floatval($field['amount']) : 0;
        $currency = esc_html($field['currency'] ?? 'USD');
        $description = esc_html($field['description'] ?? '');

        echo '<div class="wpsfp-payment-display">';
        echo '<p class="wpsfp-payment-amount"><strong>' . sprintf(__('Amount: %s %s', 'wp-smartforms-pro'), $currency, number_format($amount, 2)) . '</strong></p>';
        if ($description) {
            echo '<p class="wpsfp-payment-description">' . $description . '</p>';
        }
        echo '</div>';
    }

    public function register_gutenberg_block() {
        if (!function_exists('register_block_type')) {
            return;
        }

        wp_register_script(
            'wpsfp-gutenberg-block',
            WPSFP_PLUGIN_URL . 'assets/js/gutenberg-block.js',
            array('wp-blocks', 'wp-element', 'wp-editor', 'wp-components'),
            WPSFP_VERSION
        );

        register_block_type('wpsfp/form', array(
            'editor_script' => 'wpsfp-gutenberg-block',
            'render_callback' => array($this, 'render_gutenberg_block'),
            'attributes' => array(
                'formId' => array(
                    'type' => 'number',
                    'default' => 0
                ),
                'className' => array(
                    'type' => 'string',
                    'default' => ''
                )
            )
        ));
    }

    public function render_gutenberg_block($attributes) {
        $form_id = intval($attributes['formId'] ?? 0);
        $class_name = esc_attr($attributes['className'] ?? '');

        if (!$form_id) {
            return '<p>' . __('Please select a form.', 'wp-smartforms-pro') . '</p>';
        }

        return $this->render_form($form_id, $class_name);
    }

    public function handle_ajax_submission() {
        check_ajax_referer('wpsfp_frontend_nonce', 'nonce');

        $form_id = intval($_POST['form_id'] ?? 0);
        $form_data = $_POST['form_data'] ?? array();

        if (!$form_id) {
            wp_send_json_error(__('Invalid form ID.', 'wp-smartforms-pro'));
        }

        // Process the submission via REST API
        $request = new WP_REST_Request('POST', '/wpsfp/v1/submit');
        $request->set_param('form_id', $form_id);
        $request->set_param('form_data', $form_data);

        $rest_api = new WPSFP_REST_API();
        $response = $rest_api->submit_form($request);

        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        }

        wp_send_json_success($response->get_data());
    }

    private function increment_form_views($form_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_forms';

        $wpdb->query($wpdb->prepare(
            "UPDATE $table SET views = views + 1 WHERE id = %d",
            $form_id
        ));
    }

    private function is_stripe_enabled() {
        $settings = get_option('wpsfp_stripe_settings', array());
        return !empty($settings['enabled']) && !empty($settings['publishable_key']);
    }

    private function is_razorpay_enabled() {
        $settings = get_option('wpsfp_razorpay_settings', array());
        return !empty($settings['enabled']) && !empty($settings['key_id']);
    }

    private function get_stripe_publishable_key() {
        $settings = get_option('wpsfp_stripe_settings', array());
        return $settings['publishable_key'] ?? '';
    }

    private function get_razorpay_key_id() {
        $settings = get_option('wpsfp_razorpay_settings', array());
        return $settings['key_id'] ?? '';
    }
}