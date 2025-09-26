<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Calculators_Module extends WPSFP_Module_Base {

    public function __construct() {
        parent::__construct('calculator', __('Calculators', 'wp-smartforms-pro'), 'calculator');
        $this->init_calculator_hooks();
    }

    private function init_calculator_hooks() {
        add_action('wp_ajax_wpsfp_calculate', array($this, 'handle_calculation'));
        add_action('wp_ajax_nopriv_wpsfp_calculate', array($this, 'handle_calculation'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_calculator_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_calculator_scripts'));
    }

    public function builder_callback($post) {
        $config = $this->get_module_config($post->ID);
        if (empty($config)) {
            $config = $this->get_default_calculator_config();
        }

        wp_nonce_field($this->module_slug . '_meta_box', $this->module_slug . '_meta_box_nonce');
        ?>
        <div id="wpsfp-calculator-builder" class="wpsfp-builder-container">
            <div class="wpsfp-builder-tabs">
                <nav class="nav-tab-wrapper">
                    <a href="#calculator-build" class="nav-tab nav-tab-active"><?php _e('Build', 'wp-smartforms-pro'); ?></a>
                    <a href="#calculator-design" class="nav-tab"><?php _e('Design', 'wp-smartforms-pro'); ?></a>
                    <a href="#calculator-behavior" class="nav-tab"><?php _e('Behavior', 'wp-smartforms-pro'); ?></a>
                </nav>

                <!-- Build Tab -->
                <div id="calculator-build" class="wpsfp-tab-content wpsfp-tab-active">
                    <div class="wpsfp-calculator-builder">
                        <div class="wpsfp-builder-sidebar">
                            <h3><?php _e('Calculator Type', 'wp-smartforms-pro'); ?></h3>
                            <div class="wpsfp-calculator-types">
                                <label class="wpsfp-calculator-type">
                                    <input type="radio" name="calculator_type" value="custom" <?php checked($config['type'], 'custom'); ?>>
                                    <span><?php _e('Custom Formula', 'wp-smartforms-pro'); ?></span>
                                </label>
                                <label class="wpsfp-calculator-type">
                                    <input type="radio" name="calculator_type" value="financial" <?php checked($config['type'], 'financial'); ?>>
                                    <span><?php _e('Financial', 'wp-smartforms-pro'); ?></span>
                                </label>
                                <label class="wpsfp-calculator-type">
                                    <input type="radio" name="calculator_type" value="health" <?php checked($config['type'], 'health'); ?>>
                                    <span><?php _e('Health & Fitness', 'wp-smartforms-pro'); ?></span>
                                </label>
                                <label class="wpsfp-calculator-type">
                                    <input type="radio" name="calculator_type" value="business" <?php checked($config['type'], 'business'); ?>>
                                    <span><?php _e('Business', 'wp-smartforms-pro'); ?></span>
                                </label>
                            </div>

                            <h3><?php _e('Fields', 'wp-smartforms-pro'); ?></h3>
                            <div class="wpsfp-field-types">
                                <div class="wpsfp-field-type" data-type="number">
                                    <span class="dashicons dashicons-editor-ol"></span>
                                    <?php _e('Number', 'wp-smartforms-pro'); ?>
                                </div>
                                <div class="wpsfp-field-type" data-type="slider">
                                    <span class="dashicons dashicons-leftright"></span>
                                    <?php _e('Slider', 'wp-smartforms-pro'); ?>
                                </div>
                                <div class="wpsfp-field-type" data-type="select">
                                    <span class="dashicons dashicons-list-view"></span>
                                    <?php _e('Dropdown', 'wp-smartforms-pro'); ?>
                                </div>
                                <div class="wpsfp-field-type" data-type="radio">
                                    <span class="dashicons dashicons-marker"></span>
                                    <?php _e('Radio', 'wp-smartforms-pro'); ?>
                                </div>
                                <div class="wpsfp-field-type" data-type="checkbox">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php _e('Checkbox', 'wp-smartforms-pro'); ?>
                                </div>
                                <div class="wpsfp-field-type" data-type="currency">
                                    <span class="dashicons dashicons-money-alt"></span>
                                    <?php _e('Currency', 'wp-smartforms-pro'); ?>
                                </div>
                            </div>
                        </div>

                        <div class="wpsfp-builder-canvas">
                            <div class="wpsfp-calculator-fields-container">
                                <h3><?php _e('Calculator Fields', 'wp-smartforms-pro'); ?></h3>
                                <div id="wpsfp-calculator-fields" class="wpsfp-sortable-fields">
                                    <?php echo $this->render_calculator_fields($config['fields']); ?>
                                </div>
                                <button type="button" class="button wpsfp-add-field">
                                    <?php _e('+ Add Field', 'wp-smartforms-pro'); ?>
                                </button>
                            </div>

                            <div class="wpsfp-calculator-formula-container">
                                <h3><?php _e('Formula Builder', 'wp-smartforms-pro'); ?></h3>
                                <div class="wpsfp-formula-builder">
                                    <textarea id="wpsfp-calculator-formula" name="calculator_formula" rows="6" placeholder="<?php _e('Enter your formula (e.g., field1 * field2 + 100)', 'wp-smartforms-pro'); ?>"><?php echo esc_textarea($config['formula']); ?></textarea>
                                    <div class="wpsfp-formula-help">
                                        <p><?php _e('Available operators: +, -, *, /, %, ^, sqrt(), sin(), cos(), tan(), log(), abs()', 'wp-smartforms-pro'); ?></p>
                                        <p><?php _e('Use field names like {field1}, {field2} in your formula', 'wp-smartforms-pro'); ?></p>
                                    </div>
                                    <div class="wpsfp-formula-variables">
                                        <h4><?php _e('Available Variables:', 'wp-smartforms-pro'); ?></h4>
                                        <div id="wpsfp-formula-variable-list"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="wpsfp-calculator-result-container">
                                <h3><?php _e('Result Configuration', 'wp-smartforms-pro'); ?></h3>
                                <table class="form-table">
                                    <tr>
                                        <th><label for="result_label"><?php _e('Result Label', 'wp-smartforms-pro'); ?></label></th>
                                        <td><input type="text" id="result_label" name="result_label" value="<?php echo esc_attr($config['result']['label']); ?>" class="regular-text"></td>
                                    </tr>
                                    <tr>
                                        <th><label for="result_format"><?php _e('Result Format', 'wp-smartforms-pro'); ?></label></th>
                                        <td>
                                            <select id="result_format" name="result_format">
                                                <option value="number" <?php selected($config['result']['format'], 'number'); ?>><?php _e('Number', 'wp-smartforms-pro'); ?></option>
                                                <option value="currency" <?php selected($config['result']['format'], 'currency'); ?>><?php _e('Currency', 'wp-smartforms-pro'); ?></option>
                                                <option value="percentage" <?php selected($config['result']['format'], 'percentage'); ?>><?php _e('Percentage', 'wp-smartforms-pro'); ?></option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label for="decimal_places"><?php _e('Decimal Places', 'wp-smartforms-pro'); ?></label></th>
                                        <td><input type="number" id="decimal_places" name="decimal_places" value="<?php echo esc_attr($config['result']['decimals']); ?>" min="0" max="10" class="small-text"></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Design Tab -->
                <div id="calculator-design" class="wpsfp-tab-content">
                    <table class="form-table">
                        <tr>
                            <th><label for="calculator_theme"><?php _e('Theme', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <select id="calculator_theme" name="calculator_theme">
                                    <option value="default" <?php selected($config['design']['theme'], 'default'); ?>><?php _e('Default', 'wp-smartforms-pro'); ?></option>
                                    <option value="modern" <?php selected($config['design']['theme'], 'modern'); ?>><?php _e('Modern', 'wp-smartforms-pro'); ?></option>
                                    <option value="minimal" <?php selected($config['design']['theme'], 'minimal'); ?>><?php _e('Minimal', 'wp-smartforms-pro'); ?></option>
                                    <option value="professional" <?php selected($config['design']['theme'], 'professional'); ?>><?php _e('Professional', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="primary_color"><?php _e('Primary Color', 'wp-smartforms-pro'); ?></label></th>
                            <td><input type="color" id="primary_color" name="primary_color" value="<?php echo esc_attr($config['design']['primary_color']); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="button_style"><?php _e('Button Style', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <select id="button_style" name="button_style">
                                    <option value="default" <?php selected($config['design']['button_style'], 'default'); ?>><?php _e('Default', 'wp-smartforms-pro'); ?></option>
                                    <option value="rounded" <?php selected($config['design']['button_style'], 'rounded'); ?>><?php _e('Rounded', 'wp-smartforms-pro'); ?></option>
                                    <option value="square" <?php selected($config['design']['button_style'], 'square'); ?>><?php _e('Square', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="field_spacing"><?php _e('Field Spacing', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <select id="field_spacing" name="field_spacing">
                                    <option value="compact" <?php selected($config['design']['field_spacing'], 'compact'); ?>><?php _e('Compact', 'wp-smartforms-pro'); ?></option>
                                    <option value="normal" <?php selected($config['design']['field_spacing'], 'normal'); ?>><?php _e('Normal', 'wp-smartforms-pro'); ?></option>
                                    <option value="spacious" <?php selected($config['design']['field_spacing'], 'spacious'); ?>><?php _e('Spacious', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Behavior Tab -->
                <div id="calculator-behavior" class="wpsfp-tab-content">
                    <table class="form-table">
                        <tr>
                            <th><label for="calculate_on_change"><?php _e('Real-time Calculation', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="calculate_on_change" name="calculate_on_change" value="1" <?php checked($config['behavior']['calculate_on_change']); ?>>
                                    <?php _e('Calculate result automatically when fields change', 'wp-smartforms-pro'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="show_steps"><?php _e('Show Calculation Steps', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="show_steps" name="show_steps" value="1" <?php checked($config['behavior']['show_steps']); ?>>
                                    <?php _e('Display step-by-step calculation breakdown', 'wp-smartforms-pro'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="save_results"><?php _e('Save Results', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="save_results" name="save_results" value="1" <?php checked($config['behavior']['save_results']); ?>>
                                    <?php _e('Save calculation results to database', 'wp-smartforms-pro'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="email_results"><?php _e('Email Results', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="email_results" name="email_results" value="1" <?php checked($config['behavior']['email_results']); ?>>
                                    <?php _e('Allow users to email calculation results', 'wp-smartforms-pro'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="print_results"><?php _e('Print Results', 'wp-smartforms-pro'); ?></label></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="print_results" name="print_results" value="1" <?php checked($config['behavior']['print_results']); ?>>
                                    <?php _e('Allow users to print calculation results', 'wp-smartforms-pro'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <input type="hidden" name="calculator_config" id="calculator_config" value="">
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Initialize calculator builder
            window.wpsfpCalculatorBuilder = new WPSFPCalculatorBuilder();
        });
        </script>
        <?php
    }

    public function settings_callback($post) {
        $settings = $this->get_module_settings($post->ID);
        if (empty($settings)) {
            $settings = $this->get_default_calculator_settings();
        }
        ?>
        <table class="form-table">
            <tr>
                <th><label for="calculator_status"><?php _e('Status', 'wp-smartforms-pro'); ?></label></th>
                <td>
                    <select id="calculator_status" name="calculator_status">
                        <option value="active" <?php selected($settings['status'], 'active'); ?>><?php _e('Active', 'wp-smartforms-pro'); ?></option>
                        <option value="inactive" <?php selected($settings['status'], 'inactive'); ?>><?php _e('Inactive', 'wp-smartforms-pro'); ?></option>
                        <option value="draft" <?php selected($settings['status'], 'draft'); ?>><?php _e('Draft', 'wp-smartforms-pro'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="calculator_access"><?php _e('Access Control', 'wp-smartforms-pro'); ?></label></th>
                <td>
                    <select id="calculator_access" name="calculator_access">
                        <option value="public" <?php selected($settings['access'], 'public'); ?>><?php _e('Public', 'wp-smartforms-pro'); ?></option>
                        <option value="logged_in" <?php selected($settings['access'], 'logged_in'); ?>><?php _e('Logged in users only', 'wp-smartforms-pro'); ?></option>
                        <option value="roles" <?php selected($settings['access'], 'roles'); ?>><?php _e('Specific user roles', 'wp-smartforms-pro'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="track_usage"><?php _e('Track Usage', 'wp-smartforms-pro'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" id="track_usage" name="track_usage" value="1" <?php checked($settings['track_usage']); ?>>
                        <?php _e('Track calculator usage analytics', 'wp-smartforms-pro'); ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    public function save_module_data($post_id) {
        if (isset($_POST['calculator_config'])) {
            $config = json_decode(stripslashes($_POST['calculator_config']), true);
            if ($config) {
                $this->save_module_config($post_id, $config);
            }
        }

        $settings = array(
            'status' => sanitize_text_field($_POST['calculator_status'] ?? 'active'),
            'access' => sanitize_text_field($_POST['calculator_access'] ?? 'public'),
            'track_usage' => isset($_POST['track_usage']) ? 1 : 0,
        );

        $this->save_module_settings($post_id, $settings);

        if (isset($_POST['calculator_type'])) {
            $config = array(
                'type' => sanitize_text_field($_POST['calculator_type']),
                'fields' => array(),
                'formula' => sanitize_textarea_field($_POST['calculator_formula'] ?? ''),
                'result' => array(
                    'label' => sanitize_text_field($_POST['result_label'] ?? 'Result'),
                    'format' => sanitize_text_field($_POST['result_format'] ?? 'number'),
                    'decimals' => intval($_POST['decimal_places'] ?? 2)
                ),
                'design' => array(
                    'theme' => sanitize_text_field($_POST['calculator_theme'] ?? 'default'),
                    'primary_color' => sanitize_text_field($_POST['primary_color'] ?? '#007cba'),
                    'button_style' => sanitize_text_field($_POST['button_style'] ?? 'default'),
                    'field_spacing' => sanitize_text_field($_POST['field_spacing'] ?? 'normal')
                ),
                'behavior' => array(
                    'calculate_on_change' => isset($_POST['calculate_on_change']) ? 1 : 0,
                    'show_steps' => isset($_POST['show_steps']) ? 1 : 0,
                    'save_results' => isset($_POST['save_results']) ? 1 : 0,
                    'email_results' => isset($_POST['email_results']) ? 1 : 0,
                    'print_results' => isset($_POST['print_results']) ? 1 : 0
                )
            );

            $this->save_module_config($post_id, $config);
        }
    }

    public function get_submission_count($post_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpsfp_calculator_results';
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE calculator_id = %d",
            $post_id
        )) ?: 0;
    }

    public function get_status_badge($post_id) {
        $settings = $this->get_module_settings($post_id);
        $status = $settings['status'] ?? 'active';

        $badges = array(
            'active' => '<span class="wpsfp-status-badge wpsfp-status-active">' . __('Active', 'wp-smartforms-pro') . '</span>',
            'inactive' => '<span class="wpsfp-status-badge wpsfp-status-inactive">' . __('Inactive', 'wp-smartforms-pro') . '</span>',
            'draft' => '<span class="wpsfp-status-badge wpsfp-status-draft">' . __('Draft', 'wp-smartforms-pro') . '</span>'
        );

        return $badges[$status] ?? $badges['active'];
    }

    public function render_module($module_id, $attributes = array()) {
        $config = $this->get_module_config($module_id);
        $settings = $this->get_module_settings($module_id);

        if (empty($config) || $settings['status'] !== 'active') {
            return '<p>' . __('Calculator not available.', 'wp-smartforms-pro') . '</p>';
        }

        $this->increment_views($module_id);

        ob_start();
        ?>
        <div class="wpsfp-calculator-container" data-calculator-id="<?php echo $module_id; ?>">
            <form class="wpsfp-calculator-form" data-config="<?php echo esc_attr(json_encode($config)); ?>">
                <div class="wpsfp-calculator-fields">
                    <?php echo $this->render_calculator_fields($config['fields'], true); ?>
                </div>

                <div class="wpsfp-calculator-actions">
                    <button type="button" class="wpsfp-calculate-btn">
                        <?php _e('Calculate', 'wp-smartforms-pro'); ?>
                    </button>
                    <button type="reset" class="wpsfp-reset-btn">
                        <?php _e('Reset', 'wp-smartforms-pro'); ?>
                    </button>
                </div>

                <div class="wpsfp-calculator-result" style="display: none;">
                    <h3><?php echo esc_html($config['result']['label']); ?></h3>
                    <div class="wpsfp-result-value"></div>

                    <?php if ($config['behavior']['show_steps']): ?>
                    <div class="wpsfp-calculation-steps">
                        <h4><?php _e('Calculation Steps:', 'wp-smartforms-pro'); ?></h4>
                        <div class="wpsfp-steps-content"></div>
                    </div>
                    <?php endif; ?>

                    <div class="wpsfp-result-actions">
                        <?php if ($config['behavior']['email_results']): ?>
                        <button type="button" class="wpsfp-email-result-btn">
                            <?php _e('Email Result', 'wp-smartforms-pro'); ?>
                        </button>
                        <?php endif; ?>

                        <?php if ($config['behavior']['print_results']): ?>
                        <button type="button" class="wpsfp-print-result-btn">
                            <?php _e('Print Result', 'wp-smartforms-pro'); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_calculator_fields($fields, $frontend = false) {
        if (empty($fields)) {
            return '';
        }

        $output = '';
        foreach ($fields as $field) {
            $output .= $this->render_single_field($field, $frontend);
        }
        return $output;
    }

    private function render_single_field($field, $frontend = false) {
        $field_id = $field['id'] ?? 'field_' . uniqid();
        $field_type = $field['type'] ?? 'number';
        $field_label = $field['label'] ?? '';
        $field_placeholder = $field['placeholder'] ?? '';
        $field_required = $field['required'] ?? false;
        $field_min = $field['min'] ?? '';
        $field_max = $field['max'] ?? '';
        $field_step = $field['step'] ?? '1';
        $field_options = $field['options'] ?? array();

        ob_start();
        ?>
        <div class="wpsfp-calculator-field" data-field-id="<?php echo esc_attr($field_id); ?>">
            <?php if ($field_label): ?>
            <label for="<?php echo esc_attr($field_id); ?>" class="wpsfp-field-label">
                <?php echo esc_html($field_label); ?>
                <?php if ($field_required): ?>
                <span class="wpsfp-required">*</span>
                <?php endif; ?>
            </label>
            <?php endif; ?>

            <div class="wpsfp-field-input">
                <?php
                switch ($field_type) {
                    case 'number':
                    case 'currency':
                        ?>
                        <input type="number"
                               id="<?php echo esc_attr($field_id); ?>"
                               name="<?php echo esc_attr($field_id); ?>"
                               placeholder="<?php echo esc_attr($field_placeholder); ?>"
                               min="<?php echo esc_attr($field_min); ?>"
                               max="<?php echo esc_attr($field_max); ?>"
                               step="<?php echo esc_attr($field_step); ?>"
                               <?php echo $field_required ? 'required' : ''; ?>
                               class="wpsfp-field-<?php echo esc_attr($field_type); ?>">
                        <?php
                        break;

                    case 'slider':
                        ?>
                        <div class="wpsfp-slider-container">
                            <input type="range"
                                   id="<?php echo esc_attr($field_id); ?>"
                                   name="<?php echo esc_attr($field_id); ?>"
                                   min="<?php echo esc_attr($field_min); ?>"
                                   max="<?php echo esc_attr($field_max); ?>"
                                   step="<?php echo esc_attr($field_step); ?>"
                                   value="<?php echo esc_attr($field_min); ?>"
                                   class="wpsfp-field-slider">
                            <div class="wpsfp-slider-value"><?php echo esc_html($field_min); ?></div>
                        </div>
                        <?php
                        break;

                    case 'select':
                        ?>
                        <select id="<?php echo esc_attr($field_id); ?>"
                                name="<?php echo esc_attr($field_id); ?>"
                                <?php echo $field_required ? 'required' : ''; ?>
                                class="wpsfp-field-select">
                            <option value=""><?php echo esc_html($field_placeholder ?: __('Select an option', 'wp-smartforms-pro')); ?></option>
                            <?php foreach ($field_options as $option): ?>
                            <option value="<?php echo esc_attr($option['value']); ?>">
                                <?php echo esc_html($option['label']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php
                        break;

                    case 'radio':
                        ?>
                        <div class="wpsfp-radio-group">
                            <?php foreach ($field_options as $index => $option): ?>
                            <label class="wpsfp-radio-option">
                                <input type="radio"
                                       name="<?php echo esc_attr($field_id); ?>"
                                       value="<?php echo esc_attr($option['value']); ?>"
                                       <?php echo $field_required ? 'required' : ''; ?>>
                                <span><?php echo esc_html($option['label']); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        break;

                    case 'checkbox':
                        ?>
                        <div class="wpsfp-checkbox-group">
                            <?php foreach ($field_options as $index => $option): ?>
                            <label class="wpsfp-checkbox-option">
                                <input type="checkbox"
                                       name="<?php echo esc_attr($field_id); ?>[]"
                                       value="<?php echo esc_attr($option['value']); ?>">
                                <span><?php echo esc_html($option['label']); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        break;
                }
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_calculation() {
        check_ajax_referer('wpsfp_calculation_nonce', 'nonce');

        $calculator_id = intval($_POST['calculator_id']);
        $field_values = $_POST['field_values'] ?? array();

        $config = $this->get_module_config($calculator_id);
        if (!$config) {
            wp_die(__('Calculator not found.', 'wp-smartforms-pro'));
        }

        try {
            $result = $this->calculate_result($config, $field_values);
            $formatted_result = $this->format_result($result, $config['result']);

            if ($config['behavior']['save_results']) {
                $this->save_calculation_result($calculator_id, $field_values, $result);
            }

            wp_send_json_success(array(
                'result' => $formatted_result,
                'raw_result' => $result,
                'steps' => $config['behavior']['show_steps'] ? $this->get_calculation_steps($config, $field_values) : null
            ));
        } catch (Exception $e) {
            wp_send_json_error(__('Calculation error: ', 'wp-smartforms-pro') . $e->getMessage());
        }
    }

    private function calculate_result($config, $field_values) {
        $formula = $config['formula'];

        foreach ($field_values as $field_id => $value) {
            $formula = str_replace('{' . $field_id . '}', floatval($value), $formula);
        }

        return $this->evaluate_formula($formula);
    }

    private function evaluate_formula($formula) {
        $formula = preg_replace('/[^0-9+\-*\/.()^sqrt()sin()cos()tan()log()abs()%\s]/', '', $formula);

        $formula = str_replace('^', '**', $formula);
        $formula = preg_replace('/sqrt\(([^)]+)\)/', 'sqrt($1)', $formula);
        $formula = preg_replace('/sin\(([^)]+)\)/', 'sin($1)', $formula);
        $formula = preg_replace('/cos\(([^)]+)\)/', 'cos($1)', $formula);
        $formula = preg_replace('/tan\(([^)]+)\)/', 'tan($1)', $formula);
        $formula = preg_replace('/log\(([^)]+)\)/', 'log($1)', $formula);
        $formula = preg_replace('/abs\(([^)]+)\)/', 'abs($1)', $formula);

        $result = eval("return $formula;");
        return $result;
    }

    private function format_result($result, $result_config) {
        $decimals = intval($result_config['decimals']);

        switch ($result_config['format']) {
            case 'currency':
                return '$' . number_format($result, $decimals);
            case 'percentage':
                return number_format($result, $decimals) . '%';
            default:
                return number_format($result, $decimals);
        }
    }

    private function get_calculation_steps($config, $field_values) {
        return array(
            'formula' => $config['formula'],
            'substitution' => $this->get_substituted_formula($config['formula'], $field_values),
            'values' => $field_values
        );
    }

    private function get_substituted_formula($formula, $field_values) {
        foreach ($field_values as $field_id => $value) {
            $formula = str_replace('{' . $field_id . '}', $value, $formula);
        }
        return $formula;
    }

    private function save_calculation_result($calculator_id, $field_values, $result) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'wpsfp_calculator_results';

        $wpdb->insert(
            $table_name,
            array(
                'calculator_id' => $calculator_id,
                'field_values' => json_encode($field_values),
                'result' => $result,
                'user_id' => get_current_user_id(),
                'user_ip' => $_SERVER['REMOTE_ADDR'],
                'created_at' => current_time('mysql')
            ),
            array('%d', '%s', '%f', '%d', '%s', '%s')
        );
    }

    public function enqueue_calculator_scripts() {
        if ($this->should_load_scripts()) {
            wp_enqueue_script(
                'wpsfp-calculator',
                WPSFP_PLUGIN_URL . 'assets/js/calculator.js',
                array('jquery'),
                WPSFP_VERSION,
                true
            );

            wp_enqueue_style(
                'wpsfp-calculator',
                WPSFP_PLUGIN_URL . 'assets/css/calculator.css',
                array(),
                WPSFP_VERSION
            );

            wp_localize_script('wpsfp-calculator', 'wpsfp_calculator', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wpsfp_calculation_nonce'),
                'strings' => array(
                    'calculating' => __('Calculating...', 'wp-smartforms-pro'),
                    'error' => __('Calculation error. Please check your inputs.', 'wp-smartforms-pro'),
                    'required_field' => __('This field is required.', 'wp-smartforms-pro')
                )
            ));
        }
    }

    public function enqueue_admin_calculator_scripts($hook) {
        if ($this->is_calculator_admin_page()) {
            wp_enqueue_script(
                'wpsfp-calculator-admin',
                WPSFP_PLUGIN_URL . 'assets/js/calculator-admin.js',
                array('jquery', 'jquery-ui-sortable'),
                WPSFP_VERSION,
                true
            );

            wp_enqueue_style(
                'wpsfp-calculator-admin',
                WPSFP_PLUGIN_URL . 'assets/css/calculator-admin.css',
                array(),
                WPSFP_VERSION
            );
        }
    }

    private function should_load_scripts() {
        global $post;
        if (is_admin()) return false;

        if (has_shortcode($post->post_content ?? '', 'wpsfp_calculator')) {
            return true;
        }

        return false;
    }

    private function is_calculator_admin_page() {
        global $post_type, $pagenow;
        return ($post_type === $this->post_type && in_array($pagenow, array('post.php', 'post-new.php')));
    }

    private function get_default_calculator_config() {
        return array(
            'type' => 'custom',
            'fields' => array(),
            'formula' => '',
            'result' => array(
                'label' => __('Result', 'wp-smartforms-pro'),
                'format' => 'number',
                'decimals' => 2
            ),
            'design' => array(
                'theme' => 'default',
                'primary_color' => '#007cba',
                'button_style' => 'default',
                'field_spacing' => 'normal'
            ),
            'behavior' => array(
                'calculate_on_change' => 0,
                'show_steps' => 0,
                'save_results' => 1,
                'email_results' => 0,
                'print_results' => 0
            )
        );
    }

    private function get_default_calculator_settings() {
        return array(
            'status' => 'active',
            'access' => 'public',
            'track_usage' => 1
        );
    }
}