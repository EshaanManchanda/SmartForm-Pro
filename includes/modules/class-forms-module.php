<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Forms Module - Enhanced form builder with advanced features
 */
class WPSFP_Forms_Module extends WPSFP_Module_Base {

    public function __construct() {
        parent::__construct('form', 'Forms', 'form');

        // Add form-specific hooks
        add_action('wp_ajax_wpsfp_save_form_config', array($this, 'ajax_save_form_config'));
        add_action('wp_ajax_wpsfp_get_form_preview', array($this, 'ajax_get_form_preview'));
    }

    public function builder_callback($post) {
        wp_nonce_field('wpsfp_form_meta_box', 'form_meta_box_nonce');

        $form_config = $this->get_module_config($post->ID);
        if (empty($form_config)) {
            $form_config = json_encode(array(
                'fields' => array(),
                'settings' => array(
                    'submit_button_text' => 'Submit',
                    'success_message' => 'Thank you for your submission!',
                    'enable_ajax' => true,
                    'enable_conditional_logic' => false
                ),
                'conditional_logic' => array(),
                'notifications' => array(),
                'confirmations' => array()
            ));
        }
        ?>
        <div id="wpsfp-form-builder" class="wpsfp-builder-container" data-form-config="<?php echo esc_attr($form_config); ?>">

            <!-- Builder Header -->
            <div class="wpsfp-builder-header">
                <div class="wpsfp-builder-tabs">
                    <button type="button" class="wpsfp-tab-button active" data-tab="build"><?php _e('Build', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="design"><?php _e('Design', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="logic"><?php _e('Logic', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="notifications"><?php _e('Notifications', 'wp-smartforms-pro'); ?></button>
                </div>
                <div class="wpsfp-builder-actions">
                    <button type="button" class="wpsfp-preview-btn button"><?php _e('Preview', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-save-btn button button-primary"><?php _e('Save', 'wp-smartforms-pro'); ?></button>
                </div>
            </div>

            <!-- Build Tab -->
            <div class="wpsfp-tab-content active" id="wpsfp-tab-build">
                <div class="wpsfp-builder-layout">

                    <!-- Fields Sidebar -->
                    <div class="wpsfp-fields-sidebar">
                        <div class="wpsfp-sidebar-header">
                            <h3><?php _e('Form Fields', 'wp-smartforms-pro'); ?></h3>
                            <input type="search" class="wpsfp-field-search" placeholder="<?php _e('Search fields...', 'wp-smartforms-pro'); ?>">
                        </div>

                        <div class="wpsfp-field-categories">
                            <!-- Basic Fields -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Basic Fields', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="text">
                                        <span class="wpsfp-field-icon dashicons dashicons-edit"></span>
                                        <span class="wpsfp-field-label"><?php _e('Text', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="email">
                                        <span class="wpsfp-field-icon dashicons dashicons-email"></span>
                                        <span class="wpsfp-field-label"><?php _e('Email', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="number">
                                        <span class="wpsfp-field-icon dashicons dashicons-calculator"></span>
                                        <span class="wpsfp-field-label"><?php _e('Number', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="phone">
                                        <span class="wpsfp-field-icon dashicons dashicons-phone"></span>
                                        <span class="wpsfp-field-label"><?php _e('Phone', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="textarea">
                                        <span class="wpsfp-field-icon dashicons dashicons-text"></span>
                                        <span class="wpsfp-field-label"><?php _e('Textarea', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Advanced Fields -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Advanced Fields', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="address">
                                        <span class="wpsfp-field-icon dashicons dashicons-location-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Address', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="signature">
                                        <span class="wpsfp-field-icon dashicons dashicons-edit"></span>
                                        <span class="wpsfp-field-label"><?php _e('Signature', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="currency">
                                        <span class="wpsfp-field-icon dashicons dashicons-money-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Currency', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="datetime">
                                        <span class="wpsfp-field-icon dashicons dashicons-calendar-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Date/Time', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="time">
                                        <span class="wpsfp-field-icon dashicons dashicons-clock"></span>
                                        <span class="wpsfp-field-label"><?php _e('Time', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="rating">
                                        <span class="wpsfp-field-icon dashicons dashicons-star-filled"></span>
                                        <span class="wpsfp-field-label"><?php _e('Rating', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="file">
                                        <span class="wpsfp-field-icon dashicons dashicons-upload"></span>
                                        <span class="wpsfp-field-label"><?php _e('File Upload', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="url">
                                        <span class="wpsfp-field-icon dashicons dashicons-admin-links"></span>
                                        <span class="wpsfp-field-label"><?php _e('Website URL', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="password">
                                        <span class="wpsfp-field-icon dashicons dashicons-lock"></span>
                                        <span class="wpsfp-field-label"><?php _e('Password', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="color">
                                        <span class="wpsfp-field-icon dashicons dashicons-art"></span>
                                        <span class="wpsfp-field-label"><?php _e('Color Picker', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="range">
                                        <span class="wpsfp-field-icon dashicons dashicons-leftright"></span>
                                        <span class="wpsfp-field-label"><?php _e('Range Slider', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="name">
                                        <span class="wpsfp-field-icon dashicons dashicons-admin-users"></span>
                                        <span class="wpsfp-field-label"><?php _e('Name', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Choice Fields -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Choice Fields', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="select">
                                        <span class="wpsfp-field-icon dashicons dashicons-menu-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Dropdown', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="radio">
                                        <span class="wpsfp-field-icon dashicons dashicons-marker"></span>
                                        <span class="wpsfp-field-label"><?php _e('Radio', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="checkbox">
                                        <span class="wpsfp-field-icon dashicons dashicons-yes-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Checkbox', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="multiselect">
                                        <span class="wpsfp-field-icon dashicons dashicons-list-view"></span>
                                        <span class="wpsfp-field-label"><?php _e('Multi Select', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment & E-commerce -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Payment & E-commerce', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="payment">
                                        <span class="wpsfp-field-icon dashicons dashicons-cart"></span>
                                        <span class="wpsfp-field-label"><?php _e('Payment', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="stripe">
                                        <span class="wpsfp-field-icon dashicons dashicons-money-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Stripe Payment', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="paypal">
                                        <span class="wpsfp-field-icon dashicons dashicons-cart"></span>
                                        <span class="wpsfp-field-label"><?php _e('PayPal Payment', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="calculation">
                                        <span class="wpsfp-field-icon dashicons dashicons-calculator"></span>
                                        <span class="wpsfp-field-label"><?php _e('Calculation', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Content & Layout -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Content & Layout', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="html">
                                        <span class="wpsfp-field-icon dashicons dashicons-editor-code"></span>
                                        <span class="wpsfp-field-label"><?php _e('HTML', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="section">
                                        <span class="wpsfp-field-icon dashicons dashicons-editor-justify"></span>
                                        <span class="wpsfp-field-label"><?php _e('Section', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="image">
                                        <span class="wpsfp-field-icon dashicons dashicons-format-image"></span>
                                        <span class="wpsfp-field-label"><?php _e('Image', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="pagination">
                                        <span class="wpsfp-field-icon dashicons dashicons-admin-page"></span>
                                        <span class="wpsfp-field-label"><?php _e('Page Break', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Data & Integration -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Data & Integration', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="hidden">
                                        <span class="wpsfp-field-icon dashicons dashicons-hidden"></span>
                                        <span class="wpsfp-field-label"><?php _e('Hidden', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="postdata">
                                        <span class="wpsfp-field-icon dashicons dashicons-admin-post"></span>
                                        <span class="wpsfp-field-label"><?php _e('Post Data', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="gdpr">
                                        <span class="wpsfp-field-icon dashicons dashicons-privacy"></span>
                                        <span class="wpsfp-field-label"><?php _e('GDPR', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="consent">
                                        <span class="wpsfp-field-icon dashicons dashicons-yes-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Consent', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Security & Validation -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Security & Validation', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="captcha">
                                        <span class="wpsfp-field-icon dashicons dashicons-shield"></span>
                                        <span class="wpsfp-field-label"><?php _e('Captcha', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="recaptcha">
                                        <span class="wpsfp-field-icon dashicons dashicons-shield-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('reCAPTCHA', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="honeypot">
                                        <span class="wpsfp-field-icon dashicons dashicons-privacy"></span>
                                        <span class="wpsfp-field-label"><?php _e('Honeypot', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Interactive Elements -->
                            <div class="wpsfp-field-category">
                                <h4><?php _e('Interactive Elements', 'wp-smartforms-pro'); ?></h4>
                                <div class="wpsfp-field-list">
                                    <div class="wpsfp-field-item" data-type="quiz">
                                        <span class="wpsfp-field-icon dashicons dashicons-awards"></span>
                                        <span class="wpsfp-field-label"><?php _e('Quiz', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="poll">
                                        <span class="wpsfp-field-icon dashicons dashicons-chart-pie"></span>
                                        <span class="wpsfp-field-label"><?php _e('Poll', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="slider">
                                        <span class="wpsfp-field-icon dashicons dashicons-leftright"></span>
                                        <span class="wpsfp-field-label"><?php _e('Slider', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="toggle">
                                        <span class="wpsfp-field-icon dashicons dashicons-yes-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Toggle', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>

                                    <div class="wpsfp-field-item" data-type="payment">
                                        <span class="wpsfp-field-icon dashicons dashicons-money-alt"></span>
                                        <span class="wpsfp-field-label"><?php _e('Payment', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="product">
                                        <span class="wpsfp-field-icon dashicons dashicons-products"></span>
                                        <span class="wpsfp-field-label"><?php _e('Product', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                    <div class="wpsfp-field-item" data-type="quantity">
                                        <span class="wpsfp-field-icon dashicons dashicons-plus-alt2"></span>
                                        <span class="wpsfp-field-label"><?php _e('Quantity', 'wp-smartforms-pro'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Canvas -->
                    <div class="wpsfp-form-canvas">
                        <div class="wpsfp-canvas-header">
                            <h3><?php _e('Form Preview', 'wp-smartforms-pro'); ?></h3>
                            <div class="wpsfp-canvas-actions">
                                <button type="button" class="wpsfp-device-btn" data-device="desktop" title="<?php _e('Desktop View', 'wp-smartforms-pro'); ?>">
                                    <span class="dashicons dashicons-desktop"></span>
                                </button>
                                <button type="button" class="wpsfp-device-btn" data-device="tablet" title="<?php _e('Tablet View', 'wp-smartforms-pro'); ?>">
                                    <span class="dashicons dashicons-tablet"></span>
                                </button>
                                <button type="button" class="wpsfp-device-btn" data-device="mobile" title="<?php _e('Mobile View', 'wp-smartforms-pro'); ?>">
                                    <span class="dashicons dashicons-smartphone"></span>
                                </button>
                            </div>
                        </div>

                        <div class="wpsfp-form-preview-container">
                            <div class="wpsfp-form-preview" id="wpsfp-form-preview">
                                <div class="wpsfp-drop-zone">
                                    <div class="wpsfp-drop-message">
                                        <span class="dashicons dashicons-plus-alt"></span>
                                        <p><?php _e('Drag fields from the sidebar to build your form', 'wp-smartforms-pro'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Properties Panel -->
                    <div class="wpsfp-properties-panel">
                        <div class="wpsfp-panel-header">
                            <h3><?php _e('Field Properties', 'wp-smartforms-pro'); ?></h3>
                            <button type="button" class="wpsfp-panel-close">&times;</button>
                        </div>
                        <div class="wpsfp-panel-content" id="wpsfp-field-properties">
                            <p class="wpsfp-no-selection"><?php _e('Select a field to edit its properties', 'wp-smartforms-pro'); ?></p>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Design Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-design">
                <div class="wpsfp-design-settings">
                    <h3><?php _e('Form Design', 'wp-smartforms-pro'); ?></h3>
                    <!-- Design settings will be loaded here -->
                </div>
            </div>

            <!-- Logic Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-logic">
                <div class="wpsfp-logic-builder">
                    <h3><?php _e('Conditional Logic', 'wp-smartforms-pro'); ?></h3>
                    <!-- Logic builder will be loaded here -->
                </div>
            </div>

            <!-- Notifications Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-notifications">
                <div class="wpsfp-notifications-settings">
                    <h3><?php _e('Email Notifications', 'wp-smartforms-pro'); ?></h3>
                    <!-- Notifications settings will be loaded here -->
                </div>
            </div>

            <!-- Hidden field to store form config -->
            <textarea name="wpsfp_form_config" id="wpsfp_form_config" style="display: none;"><?php echo esc_textarea($form_config); ?></textarea>
        </div>
        <?php
    }

    public function settings_callback($post) {
        $settings = $this->get_module_settings($post->ID);
        if (empty($settings)) {
            $settings = array(
                'form_status' => 'active',
                'form_schedule' => array(
                    'enabled' => false,
                    'start_date' => '',
                    'end_date' => ''
                ),
                'submissions_limit' => array(
                    'enabled' => false,
                    'limit' => 100
                ),
                'user_restrictions' => array(
                    'login_required' => false,
                    'user_roles' => array()
                ),
                'anti_spam' => array(
                    'enable_captcha' => false,
                    'enable_honeypot' => true,
                    'enable_rate_limiting' => true
                )
            );
        }
        ?>
        <div class="wpsfp-settings-panel">
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="wpsfp_form_status"><?php _e('Form Status', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <select name="wpsfp_settings[form_status]" id="wpsfp_form_status">
                            <option value="active" <?php selected($settings['form_status'], 'active'); ?>><?php _e('Active', 'wp-smartforms-pro'); ?></option>
                            <option value="inactive" <?php selected($settings['form_status'], 'inactive'); ?>><?php _e('Inactive', 'wp-smartforms-pro'); ?></option>
                            <option value="draft" <?php selected($settings['form_status'], 'draft'); ?>><?php _e('Draft', 'wp-smartforms-pro'); ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_enable_schedule"><?php _e('Schedule Form', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="wpsfp_settings[form_schedule][enabled]" id="wpsfp_enable_schedule" value="1" <?php checked(!empty($settings['form_schedule']['enabled'])); ?> />
                        <p class="description"><?php _e('Show form only between specific dates', 'wp-smartforms-pro'); ?></p>
                    </td>
                </tr>

                <tr class="wpsfp-schedule-setting" style="<?php echo empty($settings['form_schedule']['enabled']) ? 'display: none;' : ''; ?>">
                    <th scope="row">
                        <label for="wpsfp_start_date"><?php _e('Start Date', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="datetime-local" name="wpsfp_settings[form_schedule][start_date]" id="wpsfp_start_date" value="<?php echo esc_attr($settings['form_schedule']['start_date'] ?? ''); ?>" />
                    </td>
                </tr>

                <tr class="wpsfp-schedule-setting" style="<?php echo empty($settings['form_schedule']['enabled']) ? 'display: none;' : ''; ?>">
                    <th scope="row">
                        <label for="wpsfp_end_date"><?php _e('End Date', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="datetime-local" name="wpsfp_settings[form_schedule][end_date]" id="wpsfp_end_date" value="<?php echo esc_attr($settings['form_schedule']['end_date'] ?? ''); ?>" />
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_login_required"><?php _e('Login Required', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="wpsfp_settings[user_restrictions][login_required]" id="wpsfp_login_required" value="1" <?php checked(!empty($settings['user_restrictions']['login_required'])); ?> />
                        <p class="description"><?php _e('Only logged-in users can submit this form', 'wp-smartforms-pro'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_enable_captcha"><?php _e('Enable CAPTCHA', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="wpsfp_settings[anti_spam][enable_captcha]" id="wpsfp_enable_captcha" value="1" <?php checked(!empty($settings['anti_spam']['enable_captcha'])); ?> />
                        <p class="description"><?php _e('Add CAPTCHA to prevent spam submissions', 'wp-smartforms-pro'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    public function save_module_data($post_id) {
        if (isset($_POST['wpsfp_form_config'])) {
            $this->save_module_config($post_id, sanitize_textarea_field($_POST['wpsfp_form_config']));
        }

        if (isset($_POST['wpsfp_settings'])) {
            $settings = array();
            $this->sanitize_settings($_POST['wpsfp_settings'], $settings);
            $this->save_module_settings($post_id, $settings);
        }
    }

    private function sanitize_settings($input, &$output, $prefix = '') {
        foreach ($input as $key => $value) {
            $sanitized_key = sanitize_key($key);

            if (is_array($value)) {
                $output[$sanitized_key] = array();
                $this->sanitize_settings($value, $output[$sanitized_key], $prefix . $sanitized_key . '_');
            } else {
                $output[$sanitized_key] = sanitize_text_field($value);
            }
        }
    }

    public function get_submission_count($post_id) {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';

        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $submissions_table WHERE form_id = %d",
            $post_id
        )));
    }

    public function get_status_badge($post_id) {
        $settings = $this->get_module_settings($post_id);
        $status = $settings['form_status'] ?? 'active';

        $badges = array(
            'active' => '<span class="wpsfp-status-badge wpsfp-status-active">Active</span>',
            'inactive' => '<span class="wpsfp-status-badge wpsfp-status-inactive">Inactive</span>',
            'draft' => '<span class="wpsfp-status-badge wpsfp-status-draft">Draft</span>',
        );

        return $badges[$status] ?? $badges['active'];
    }

    public function render_module($module_id, $attributes = array()) {
        $form = get_post($module_id);

        if (!$form || $form->post_type !== $this->post_type || $form->post_status !== 'publish') {
            return '<p>' . __('Form not found or not published.', 'wp-smartforms-pro') . '</p>';
        }

        $settings = $this->get_module_settings($module_id);

        // Check if form is active
        if (isset($settings['form_status']) && $settings['form_status'] !== 'active') {
            return '<p>' . __('This form is currently unavailable.', 'wp-smartforms-pro') . '</p>';
        }

        // Check schedule
        if (!empty($settings['form_schedule']['enabled'])) {
            $now = current_time('timestamp');
            $start = !empty($settings['form_schedule']['start_date']) ? strtotime($settings['form_schedule']['start_date']) : 0;
            $end = !empty($settings['form_schedule']['end_date']) ? strtotime($settings['form_schedule']['end_date']) : PHP_INT_MAX;

            if ($now < $start || $now > $end) {
                return '<p>' . __('This form is not currently available.', 'wp-smartforms-pro') . '</p>';
            }
        }

        // Check login requirement
        if (!empty($settings['user_restrictions']['login_required']) && !is_user_logged_in()) {
            return '<p>' . __('You must be logged in to access this form.', 'wp-smartforms-pro') . '</p>';
        }

        $this->increment_views($module_id);

        // Use existing form renderer
        $form_renderer = new WPSFP_Form_Renderer();
        return $form_renderer->render_form($module_id, $attributes['class'] ?? '');
    }

    public function ajax_save_form_config() {
        check_ajax_referer('wpsfp_modules_nonce', 'nonce');

        $form_id = intval($_POST['form_id'] ?? 0);
        $form_config = sanitize_textarea_field($_POST['form_config'] ?? '');

        if (!$form_id) {
            wp_send_json_error(__('Invalid form ID.', 'wp-smartforms-pro'));
        }

        if (!current_user_can('edit_post', $form_id)) {
            wp_send_json_error(__('Permission denied.', 'wp-smartforms-pro'));
        }

        $result = $this->save_module_config($form_id, $form_config);

        if ($result) {
            wp_send_json_success(__('Form saved successfully.', 'wp-smartforms-pro'));
        } else {
            wp_send_json_error(__('Failed to save form.', 'wp-smartforms-pro'));
        }
    }

    public function ajax_get_form_preview() {
        check_ajax_referer('wpsfp_modules_nonce', 'nonce');

        $form_id = intval($_POST['form_id'] ?? 0);

        if (!$form_id) {
            wp_send_json_error(__('Invalid form ID.', 'wp-smartforms-pro'));
        }

        $preview_html = $this->render_module($form_id);
        wp_send_json_success(array('html' => $preview_html));
    }
}