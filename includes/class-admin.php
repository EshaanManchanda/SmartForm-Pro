<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Admin {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_init', array($this, 'handle_submission_actions'));
    }

    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=wpsfp_form',
            __('Submissions', 'wp-smartforms-pro'),
            __('Submissions', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-submissions',
            array($this, 'submissions_page')
        );

        add_submenu_page(
            'edit.php?post_type=wpsfp_form',
            __('Settings', 'wp-smartforms-pro'),
            __('Settings', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-settings',
            array($this, 'settings_page')
        );

        add_submenu_page(
            'edit.php?post_type=wpsfp_form',
            __('Analytics', 'wp-smartforms-pro'),
            __('Analytics', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-analytics',
            array($this, 'analytics_page')
        );
    }

    public function enqueue_admin_scripts($hook) {
        global $post_type;

        if ($post_type === 'wpsfp_form' || strpos($hook, 'wpsfp') !== false) {
            // Enqueue the modern UI framework first
            wp_enqueue_style(
                'wpsfp-ui-framework',
                WPSFP_PLUGIN_URL . 'assets/css/wpsfp-ui-framework.css',
                array(),
                WPSFP_VERSION
            );

            // Enqueue admin styles (builds on framework)
            wp_enqueue_style(
                'wpsfp-admin-style',
                WPSFP_PLUGIN_URL . 'assets/css/admin.css',
                array('wpsfp-ui-framework'),
                WPSFP_VERSION
            );

            wp_enqueue_script(
                'wpsfp-admin-script',
                WPSFP_PLUGIN_URL . 'assets/js/admin-enhanced.js',
                array('jquery', 'jquery-ui-sortable', 'jquery-ui-draggable'),
                WPSFP_VERSION,
                true
            );

            wp_localize_script('wpsfp-admin-script', 'wpsfp_admin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wpsfp_admin_nonce'),
                'strings' => array(
                    'confirm_delete' => __('Are you sure you want to delete this item?', 'wp-smartforms-pro'),
                    'form_saved' => __('Form saved successfully!', 'wp-smartforms-pro'),
                    'error_occurred' => __('An error occurred. Please try again.', 'wp-smartforms-pro'),
                    'field_types' => __('Field Types', 'wp-smartforms-pro'),
                    'field_settings' => __('Field Settings', 'wp-smartforms-pro'),
                    'form_preview' => __('Form Preview', 'wp-smartforms-pro'),
                    'search_fields' => __('Search fields...', 'wp-smartforms-pro'),
                    'field_added' => __('Field added successfully!', 'wp-smartforms-pro'),
                    'field_deleted' => __('Field deleted successfully!', 'wp-smartforms-pro'),
                    'field_duplicated' => __('Field duplicated successfully!', 'wp-smartforms-pro'),
                    'form_builder_initialized' => __('Form builder initialized successfully!', 'wp-smartforms-pro'),
                    'invalid_field_type' => __('Invalid field type', 'wp-smartforms-pro'),
                    'field_not_found' => __('Field not found', 'wp-smartforms-pro')
                )
            ));
        }
    }

    public function init_settings() {
        register_setting('wpsfp_settings', 'wpsfp_stripe_settings');
        register_setting('wpsfp_settings', 'wpsfp_razorpay_settings');
        register_setting('wpsfp_settings', 'wpsfp_email_settings');
        register_setting('wpsfp_settings', 'wpsfp_general_settings');
    }

    public function submissions_page() {
        // Handle single submission view
        if (isset($_GET['action']) && $_GET['action'] === 'view' && isset($_GET['submission'])) {
            $this->view_submission(intval($_GET['submission']));
            return;
        }

        // Handle payment view
        if (isset($_GET['action']) && $_GET['action'] === 'view_payment' && isset($_GET['payment'])) {
            $this->view_payment(intval($_GET['payment']));
            return;
        }

        $submissions_table = new WPSFP_Submissions_List_Table();
        $submissions_table->prepare_items();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Form Submissions', 'wp-smartforms-pro'); ?></h1>

            <div class="wpsfp-submissions-filters">
                <form method="get">
                    <input type="hidden" name="page" value="wpsfp-submissions" />
                    <?php
                    $forms = get_posts(array(
                        'post_type' => 'wpsfp_form',
                        'posts_per_page' => -1,
                        'post_status' => 'publish'
                    ));
                    ?>
                    <select name="form_id">
                        <option value=""><?php _e('All Forms', 'wp-smartforms-pro'); ?></option>
                        <?php foreach ($forms as $form): ?>
                            <option value="<?php echo $form->ID; ?>" <?php selected($_GET['form_id'] ?? '', $form->ID); ?>>
                                <?php echo esc_html($form->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status">
                        <option value=""><?php _e('All Statuses', 'wp-smartforms-pro'); ?></option>
                        <option value="pending" <?php selected($_GET['status'] ?? '', 'pending'); ?>><?php _e('Pending', 'wp-smartforms-pro'); ?></option>
                        <option value="completed" <?php selected($_GET['status'] ?? '', 'completed'); ?>><?php _e('Completed', 'wp-smartforms-pro'); ?></option>
                        <option value="failed" <?php selected($_GET['status'] ?? '', 'failed'); ?>><?php _e('Failed', 'wp-smartforms-pro'); ?></option>
                    </select>

                    <?php submit_button(__('Filter', 'wp-smartforms-pro'), 'secondary', 'filter', false); ?>
                </form>
            </div>

            <form method="post">
                <?php $submissions_table->display(); ?>
            </form>
        </div>
        <?php
    }

    public function settings_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
            echo '<div class="notice notice-success"><p>' . __('Settings saved!', 'wp-smartforms-pro') . '</p></div>';
        }

        $stripe_settings = get_option('wpsfp_stripe_settings', array());
        $razorpay_settings = get_option('wpsfp_razorpay_settings', array());
        $email_settings = get_option('wpsfp_email_settings', array());
        $general_settings = get_option('wpsfp_general_settings', array());
        ?>
        <div class="wrap">
            <h1><?php _e('SmartForms Pro Settings', 'wp-smartforms-pro'); ?></h1>

            <form method="post" action="">
                <?php wp_nonce_field('wpsfp_settings_nonce', 'wpsfp_settings_nonce'); ?>

                <div class="wpsfp-settings-tabs">
                    <nav class="nav-tab-wrapper">
                        <a href="#general" class="nav-tab nav-tab-active"><?php _e('General', 'wp-smartforms-pro'); ?></a>
                        <a href="#stripe" class="nav-tab"><?php _e('Stripe', 'wp-smartforms-pro'); ?></a>
                        <a href="#razorpay" class="nav-tab"><?php _e('Razorpay', 'wp-smartforms-pro'); ?></a>
                        <a href="#email" class="nav-tab"><?php _e('Email', 'wp-smartforms-pro'); ?></a>
                    </nav>

                    <div id="general" class="tab-content active">
                        <h2><?php _e('General Settings', 'wp-smartforms-pro'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Enable Debug Mode', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="checkbox" name="general_settings[debug_mode]" value="1" <?php checked(!empty($general_settings['debug_mode'])); ?> />
                                    <p class="description"><?php _e('Enable debug logging for troubleshooting.', 'wp-smartforms-pro'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Default Currency', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <select name="general_settings[default_currency]">
                                        <option value="USD" <?php selected($general_settings['default_currency'] ?? 'USD', 'USD'); ?>>USD</option>
                                        <option value="EUR" <?php selected($general_settings['default_currency'] ?? '', 'EUR'); ?>>EUR</option>
                                        <option value="GBP" <?php selected($general_settings['default_currency'] ?? '', 'GBP'); ?>>GBP</option>
                                        <option value="INR" <?php selected($general_settings['default_currency'] ?? '', 'INR'); ?>>INR</option>
                                    </select>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div id="stripe" class="tab-content">
                        <h2><?php _e('Stripe Settings', 'wp-smartforms-pro'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Enable Stripe', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="checkbox" name="stripe_settings[enabled]" value="1" <?php checked(!empty($stripe_settings['enabled'])); ?> />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Test Mode', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="checkbox" name="stripe_settings[test_mode]" value="1" <?php checked(!empty($stripe_settings['test_mode'])); ?> />
                                    <p class="description"><?php _e('Use Stripe test environment for development.', 'wp-smartforms-pro'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Publishable Key', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="text" name="stripe_settings[publishable_key]" value="<?php echo esc_attr($stripe_settings['publishable_key'] ?? ''); ?>" class="regular-text" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Secret Key', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="password" name="stripe_settings[secret_key]" value="<?php echo esc_attr($stripe_settings['secret_key'] ?? ''); ?>" class="regular-text" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Webhook Endpoint Secret', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="password" name="stripe_settings[webhook_secret]" value="<?php echo esc_attr($stripe_settings['webhook_secret'] ?? ''); ?>" class="regular-text" />
                                    <p class="description">
                                        <?php _e('Webhook URL:', 'wp-smartforms-pro'); ?>
                                        <code><?php echo site_url('/wp-json/wpsfp/v1/stripe/webhook'); ?></code>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div id="razorpay" class="tab-content">
                        <h2><?php _e('Razorpay Settings', 'wp-smartforms-pro'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Enable Razorpay', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="checkbox" name="razorpay_settings[enabled]" value="1" <?php checked(!empty($razorpay_settings['enabled'])); ?> />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Test Mode', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="checkbox" name="razorpay_settings[test_mode]" value="1" <?php checked(!empty($razorpay_settings['test_mode'])); ?> />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Key ID', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="text" name="razorpay_settings[key_id]" value="<?php echo esc_attr($razorpay_settings['key_id'] ?? ''); ?>" class="regular-text" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Key Secret', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="password" name="razorpay_settings[key_secret]" value="<?php echo esc_attr($razorpay_settings['key_secret'] ?? ''); ?>" class="regular-text" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Webhook Secret', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="password" name="razorpay_settings[webhook_secret]" value="<?php echo esc_attr($razorpay_settings['webhook_secret'] ?? ''); ?>" class="regular-text" />
                                    <p class="description">
                                        <?php _e('Webhook URL:', 'wp-smartforms-pro'); ?>
                                        <code><?php echo site_url('/wp-json/wpsfp/v1/razorpay/webhook'); ?></code>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div id="email" class="tab-content">
                        <h2><?php _e('Email Settings', 'wp-smartforms-pro'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('From Name', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="text" name="email_settings[from_name]" value="<?php echo esc_attr($email_settings['from_name'] ?? get_bloginfo('name')); ?>" class="regular-text" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('From Email', 'wp-smartforms-pro'); ?></th>
                                <td>
                                    <input type="email" name="email_settings[from_email]" value="<?php echo esc_attr($email_settings['from_email'] ?? get_option('admin_email')); ?>" class="regular-text" />
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function analytics_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Analytics', 'wp-smartforms-pro'); ?></h1>

            <div class="wpsfp-analytics-dashboard">
                <div class="wpsfp-stats-cards">
                    <div class="wpsfp-stat-card">
                        <h3><?php _e('Total Forms', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-stat-number">
                            <?php
                            $forms_count = wp_count_posts('wpsfp_form');
                            echo intval($forms_count->publish);
                            ?>
                        </div>
                    </div>

                    <div class="wpsfp-stat-card">
                        <h3><?php _e('Total Submissions', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-stat-number">
                            <?php
                            global $wpdb;
                            $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
                            $submissions_count = $wpdb->get_var("SELECT COUNT(*) FROM $submissions_table");
                            echo intval($submissions_count);
                            ?>
                        </div>
                    </div>

                    <div class="wpsfp-stat-card">
                        <h3><?php _e('Successful Payments', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-stat-number">
                            <?php
                            $payments_table = $wpdb->prefix . 'wpsfp_payments';
                            $payments_count = $wpdb->get_var("SELECT COUNT(*) FROM $payments_table WHERE status = 'completed'");
                            echo intval($payments_count);
                            ?>
                        </div>
                    </div>

                    <div class="wpsfp-stat-card">
                        <h3><?php _e('Total Revenue', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-stat-number">
                            <?php
                            $total_revenue = $wpdb->get_var("SELECT SUM(amount) FROM $payments_table WHERE status = 'completed'");
                            echo '$' . number_format(floatval($total_revenue), 2);
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function save_settings() {
        if (!wp_verify_nonce($_POST['wpsfp_settings_nonce'], 'wpsfp_settings_nonce')) {
            return;
        }

        if (isset($_POST['stripe_settings'])) {
            update_option('wpsfp_stripe_settings', $_POST['stripe_settings']);
        }

        if (isset($_POST['razorpay_settings'])) {
            update_option('wpsfp_razorpay_settings', $_POST['razorpay_settings']);
        }

        if (isset($_POST['email_settings'])) {
            update_option('wpsfp_email_settings', $_POST['email_settings']);
        }

        if (isset($_POST['general_settings'])) {
            update_option('wpsfp_general_settings', $_POST['general_settings']);
        }
    }

    public function handle_submission_actions() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'wpsfp-submissions') {
            return;
        }

        $action = $_GET['action'] ?? '';
        $submission_id = intval($_GET['submission'] ?? 0);

        switch ($action) {
            case 'delete':
                if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'delete_submission_' . $submission_id)) {
                    $this->delete_submission($submission_id);
                    wp_redirect(add_query_arg('message', 'deleted', remove_query_arg(array('action', 'submission', '_wpnonce'))));
                    exit;
                }
                break;

            case 'mark_completed':
                if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'mark_completed_' . $submission_id)) {
                    $this->mark_submission_completed($submission_id);
                    wp_redirect(add_query_arg('message', 'completed', remove_query_arg(array('action', 'submission', '_wpnonce'))));
                    exit;
                }
                break;
        }
    }

    private function delete_submission($submission_id) {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        // Delete related payments first
        $wpdb->delete($payments_table, array('submission_id' => $submission_id), array('%d'));

        // Delete submission
        $wpdb->delete($submissions_table, array('id' => $submission_id), array('%d'));
    }

    private function mark_submission_completed($submission_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_submissions';

        $wpdb->update(
            $table,
            array('status' => 'completed', 'updated_at' => current_time('mysql')),
            array('id' => $submission_id),
            array('%s', '%s'),
            array('%d')
        );
    }

    public function view_submission($submission_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_submissions';

        $submission = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $submission_id));

        if (!$submission) {
            wp_die(__('Submission not found.', 'wp-smartforms-pro'));
        }

        $form = get_post($submission->form_id);
        $data = json_decode($submission->data, true);
        $payment = WPSFP_Payment_Handler::get_payment_by_submission($submission_id);

        ?>
        <div class="wrap">
            <h1><?php printf(__('Submission #%d', 'wp-smartforms-pro'), $submission_id); ?></h1>

            <div class="wpsfp-submission-details">
                <div class="wpsfp-submission-meta">
                    <h2><?php _e('Submission Details', 'wp-smartforms-pro'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th><?php _e('Form:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo $form ? esc_html($form->post_title) : __('Unknown Form', 'wp-smartforms-pro'); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Status:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo ucfirst($submission->status); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Payment Status:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo ucfirst($submission->payment_status); ?></td>
                        </tr>
                        <?php if ($submission->payment_amount): ?>
                        <tr>
                            <th><?php _e('Amount:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo WPSFP_Payment_Handler::format_currency($submission->payment_amount, $submission->payment_currency); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th><?php _e('User IP:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo esc_html($submission->user_ip); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Submitted:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo date('F j, Y g:i a', strtotime($submission->created_at)); ?></td>
                        </tr>
                    </table>
                </div>

                <div class="wpsfp-submission-data">
                    <h2><?php _e('Form Data', 'wp-smartforms-pro'); ?></h2>
                    <?php if ($data): ?>
                        <table class="widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Field', 'wp-smartforms-pro'); ?></th>
                                    <th><?php _e('Value', 'wp-smartforms-pro'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data as $key => $value): ?>
                                <tr>
                                    <td><strong><?php echo esc_html(ucfirst(str_replace('_', ' ', $key))); ?></strong></td>
                                    <td><?php echo esc_html(is_array($value) ? implode(', ', $value) : $value); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p><?php _e('No form data found.', 'wp-smartforms-pro'); ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($payment): ?>
                <div class="wpsfp-payment-details">
                    <h2><?php _e('Payment Details', 'wp-smartforms-pro'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th><?php _e('Gateway:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo ucfirst($payment->gateway); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Transaction ID:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo esc_html($payment->transaction_id); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Amount:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo WPSFP_Payment_Handler::format_currency($payment->amount, $payment->currency); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Status:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo ucfirst($payment->status); ?></td>
                        </tr>
                        <tr>
                            <th><?php _e('Date:', 'wp-smartforms-pro'); ?></th>
                            <td><?php echo date('F j, Y g:i a', strtotime($payment->created_at)); ?></td>
                        </tr>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <p>
                <a href="<?php echo admin_url('edit.php?post_type=wpsfp_form&page=wpsfp-submissions'); ?>" class="button">
                    <?php _e('← Back to Submissions', 'wp-smartforms-pro'); ?>
                </a>
            </p>
        </div>
        <?php
    }

    public function view_payment($payment_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_payments';

        $payment = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $payment_id));

        if (!$payment) {
            wp_die(__('Payment not found.', 'wp-smartforms-pro'));
        }

        $gateway_response = json_decode($payment->gateway_response, true);

        ?>
        <div class="wrap">
            <h1><?php printf(__('Payment #%d', 'wp-smartforms-pro'), $payment_id); ?></h1>

            <div class="wpsfp-payment-details">
                <table class="form-table">
                    <tr>
                        <th><?php _e('Gateway:', 'wp-smartforms-pro'); ?></th>
                        <td><?php echo ucfirst($payment->gateway); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Transaction ID:', 'wp-smartforms-pro'); ?></th>
                        <td><?php echo esc_html($payment->transaction_id); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Amount:', 'wp-smartforms-pro'); ?></th>
                        <td><?php echo WPSFP_Payment_Handler::format_currency($payment->amount, $payment->currency); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Status:', 'wp-smartforms-pro'); ?></th>
                        <td><?php echo ucfirst($payment->status); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Date:', 'wp-smartforms-pro'); ?></th>
                        <td><?php echo date('F j, Y g:i a', strtotime($payment->created_at)); ?></td>
                    </tr>
                </table>

                <?php if ($gateway_response): ?>
                <h2><?php _e('Gateway Response', 'wp-smartforms-pro'); ?></h2>
                <pre><?php echo esc_html(json_encode($gateway_response, JSON_PRETTY_PRINT)); ?></pre>
                <?php endif; ?>
            </div>

            <p>
                <a href="<?php echo admin_url('edit.php?post_type=wpsfp_form&page=wpsfp-submissions'); ?>" class="button">
                    <?php _e('← Back to Submissions', 'wp-smartforms-pro'); ?>
                </a>
            </p>
        </div>
        <?php
    }
}