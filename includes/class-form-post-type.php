<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Form_Post_Type {

    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
        add_filter('manage_wpsfp_form_posts_columns', array($this, 'set_custom_columns'));
        add_action('manage_wpsfp_form_posts_custom_column', array($this, 'custom_column_content'), 10, 2);
    }

    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Forms', 'Post Type General Name', 'wp-smartforms-pro'),
            'singular_name'         => _x('Form', 'Post Type Singular Name', 'wp-smartforms-pro'),
            'menu_name'             => __('SmartForms', 'wp-smartforms-pro'),
            'name_admin_bar'        => __('Form', 'wp-smartforms-pro'),
            'archives'              => __('Form Archives', 'wp-smartforms-pro'),
            'attributes'            => __('Form Attributes', 'wp-smartforms-pro'),
            'parent_item_colon'     => __('Parent Form:', 'wp-smartforms-pro'),
            'all_items'             => __('All Forms', 'wp-smartforms-pro'),
            'add_new_item'          => __('Add New Form', 'wp-smartforms-pro'),
            'add_new'               => __('Add New', 'wp-smartforms-pro'),
            'new_item'              => __('New Form', 'wp-smartforms-pro'),
            'edit_item'             => __('Edit Form', 'wp-smartforms-pro'),
            'update_item'           => __('Update Form', 'wp-smartforms-pro'),
            'view_item'             => __('View Form', 'wp-smartforms-pro'),
            'view_items'            => __('View Forms', 'wp-smartforms-pro'),
            'search_items'          => __('Search Form', 'wp-smartforms-pro'),
            'not_found'             => __('Not found', 'wp-smartforms-pro'),
            'not_found_in_trash'    => __('Not found in Trash', 'wp-smartforms-pro'),
            'featured_image'        => __('Featured Image', 'wp-smartforms-pro'),
            'set_featured_image'    => __('Set featured image', 'wp-smartforms-pro'),
            'remove_featured_image' => __('Remove featured image', 'wp-smartforms-pro'),
            'use_featured_image'    => __('Use as featured image', 'wp-smartforms-pro'),
            'insert_into_item'      => __('Insert into form', 'wp-smartforms-pro'),
            'uploaded_to_this_item' => __('Uploaded to this form', 'wp-smartforms-pro'),
            'items_list'            => __('Forms list', 'wp-smartforms-pro'),
            'items_list_navigation' => __('Forms list navigation', 'wp-smartforms-pro'),
            'filter_items_list'     => __('Filter forms list', 'wp-smartforms-pro'),
        );

        $args = array(
            'label'                 => __('Form', 'wp-smartforms-pro'),
            'description'           => __('SmartForms Pro Forms', 'wp-smartforms-pro'),
            'labels'                => $labels,
            'supports'              => array('title'),
            'hierarchical'          => false,
            'public'                => false,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 30,
            'menu_icon'             => 'dashicons-feedback',
            'show_in_admin_bar'     => false,
            'show_in_nav_menus'     => false,
            'can_export'            => true,
            'has_archive'           => false,
            'exclude_from_search'   => true,
            'publicly_queryable'    => false,
            'capability_type'       => 'post',
            'capabilities'          => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'          => true,
            'show_in_rest'          => true,
            'rest_base'             => 'wpsfp_forms',
        );

        register_post_type('wpsfp_form', $args);
    }

    public function add_meta_boxes() {
        add_meta_box(
            'wpsfp_form_builder',
            __('Form Builder', 'wp-smartforms-pro'),
            array($this, 'form_builder_callback'),
            'wpsfp_form',
            'normal',
            'high'
        );

        add_meta_box(
            'wpsfp_form_settings',
            __('Form Settings', 'wp-smartforms-pro'),
            array($this, 'form_settings_callback'),
            'wpsfp_form',
            'side',
            'default'
        );

        add_meta_box(
            'wpsfp_form_shortcode',
            __('Form Usage', 'wp-smartforms-pro'),
            array($this, 'form_shortcode_callback'),
            'wpsfp_form',
            'side',
            'default'
        );
    }

    public function form_builder_callback($post) {
        wp_nonce_field('wpsfp_form_meta_box', 'wpsfp_form_meta_box_nonce');

        $form_config = get_post_meta($post->ID, '_wpsfp_form_config', true);
        if (empty($form_config)) {
            $form_config = json_encode(array(
                'fields' => array(),
                'settings' => array(
                    'submit_button_text' => 'Submit',
                    'success_message' => 'Thank you for your submission!',
                    'enable_ajax' => true
                )
            ));
        }
        ?>
        <div class="wpsfp-ui">
            <div id="wpsfp-form-builder" data-form-config="<?php echo esc_attr($form_config); ?>">
                <div class="wpsfp-form-builder-container">
                    <!-- Enhanced Field Types Sidebar -->
                    <div class="wpsfp-form-builder-sidebar">
                        <!-- Sidebar will be populated by JavaScript -->
                    </div>

                    <!-- Enhanced Form Canvas -->
                    <div class="wpsfp-form-builder-canvas">
                        <div class="wpsfp-canvas-header">
                            <div class="wpsfp-canvas-title-section">
                                <h3 class="wpsfp-canvas-title"><?php _e('Form Preview', 'wp-smartforms-pro'); ?></h3>
                                <p class="wpsfp-canvas-subtitle"><?php _e('Drag fields from the sidebar to build your form', 'wp-smartforms-pro'); ?></p>
                            </div>
                            <div class="wpsfp-canvas-actions">
                                <button type="button" class="wpsfp-button wpsfp-button-sm wpsfp-button-ghost" id="wpsfp-preview-form">
                                    <span class="dashicons dashicons-visibility" style="margin-right: 4px; font-size: 14px;"></span>
                                    <?php _e('Preview', 'wp-smartforms-pro'); ?>
                                </button>
                                <button type="button" class="wpsfp-button wpsfp-button-sm wpsfp-button-secondary" id="wpsfp-clear-form">
                                    <span class="dashicons dashicons-trash" style="margin-right: 4px; font-size: 14px;"></span>
                                    <?php _e('Clear All', 'wp-smartforms-pro'); ?>
                                </button>
                                <button type="button" class="wpsfp-button wpsfp-button-sm wpsfp-button-primary" id="wpsfp-save-form">
                                    <span class="dashicons dashicons-yes" style="margin-right: 4px; font-size: 14px;"></span>
                                    <?php _e('Save Form', 'wp-smartforms-pro'); ?>
                                </button>
                            </div>
                        </div>
                        <div class="wpsfp-canvas-body">
                            <div class="wpsfp-form-preview" id="wpsfp-form-preview">
                                <div class="wpsfp-empty-drop-zone">
                                    <div class="wpsfp-empty-icon">
                                        <span class="dashicons dashicons-feedback" style="font-size: 48px; color: var(--wpsfp-gray-400);"></span>
                                    </div>
                                    <h3 class="wpsfp-empty-title"><?php _e('Start Building Your Form', 'wp-smartforms-pro'); ?></h3>
                                    <p class="wpsfp-empty-description"><?php _e('Drag field types from the sidebar to begin', 'wp-smartforms-pro'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Enhanced Field Properties Panel -->
                <div class="wpsfp-field-properties">
                    <div class="wpsfp-properties-header">
                        <h3 class="wpsfp-properties-title"><?php _e('Field Settings', 'wp-smartforms-pro'); ?></h3>
                        <button type="button" class="wpsfp-properties-close">
                            <span class="dashicons dashicons-no-alt"></span>
                        </button>
                    </div>
                    <div class="wpsfp-properties-body">
                        <!-- Properties content will be populated by JavaScript -->
                        <div class="wpsfp-no-field-selected">
                            <div class="wpsfp-empty-icon" style="text-align: center; padding: 40px;">
                                <span class="dashicons dashicons-admin-settings" style="font-size: 48px; color: var(--wpsfp-gray-400); margin-bottom: 16px;"></span>
                                <h4 style="color: var(--wpsfp-gray-700); margin-bottom: 8px;"><?php _e('No field selected', 'wp-smartforms-pro'); ?></h4>
                                <p style="color: var(--wpsfp-gray-500); font-size: 13px; margin: 0;"><?php _e('Click on a field in the form preview to edit its settings', 'wp-smartforms-pro'); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="wpsfp-properties-footer" style="display: none;">
                        <button type="button" class="wpsfp-button wpsfp-button-ghost wpsfp-field-cancel"><?php _e('Cancel', 'wp-smartforms-pro'); ?></button>
                        <button type="button" class="wpsfp-button wpsfp-button-primary wpsfp-field-save"><?php _e('Save Changes', 'wp-smartforms-pro'); ?></button>
                    </div>
                </div>

                <textarea name="wpsfp_form_config" id="wpsfp_form_config" style="display: none;"><?php echo esc_textarea($form_config); ?></textarea>
            </div>
        </div>

        <style>
        .wpsfp-empty-drop-zone {
            text-align: center;
            padding: 60px 20px;
            border: 2px dashed var(--wpsfp-gray-300);
            border-radius: var(--wpsfp-radius-lg);
            margin: 20px 0;
        }

        .wpsfp-empty-title {
            margin: 16px 0 8px 0;
            color: var(--wpsfp-gray-700);
            font-size: var(--wpsfp-font-size-lg);
            font-weight: var(--wpsfp-font-weight-semibold);
        }

        .wpsfp-empty-description {
            margin: 0;
            color: var(--wpsfp-gray-500);
            font-size: var(--wpsfp-font-size-sm);
        }

        .wpsfp-canvas-title-section h3 {
            margin: 0;
            font-size: var(--wpsfp-font-size-lg);
            font-weight: var(--wpsfp-font-weight-semibold);
            color: var(--wpsfp-gray-800);
        }

        .wpsfp-canvas-subtitle {
            margin: 4px 0 0 0;
            font-size: var(--wpsfp-font-size-sm);
            color: var(--wpsfp-gray-600);
        }
        </style>
        <?php
    }

    public function form_settings_callback($post) {
        $settings = get_post_meta($post->ID, '_wpsfp_form_settings', true);
        if (empty($settings)) {
            $settings = array(
                'enable_payment' => false,
                'payment_amount' => '',
                'payment_currency' => 'USD',
                'enable_stripe' => false,
                'enable_razorpay' => false,
                'redirect_url' => '',
                'enable_email_notifications' => true,
                'admin_email' => get_option('admin_email'),
                'email_subject' => 'New Form Submission'
            );
        }
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="wpsfp_enable_payment"><?php _e('Enable Payment', 'wp-smartforms-pro'); ?></label>
                </th>
                <td>
                    <input type="checkbox" name="wpsfp_settings[enable_payment]" id="wpsfp_enable_payment" value="1" <?php checked(!empty($settings['enable_payment'])); ?> />
                </td>
            </tr>
            <tr class="wpsfp-payment-setting" style="<?php echo empty($settings['enable_payment']) ? 'display: none;' : ''; ?>">
                <th scope="row">
                    <label for="wpsfp_payment_amount"><?php _e('Payment Amount', 'wp-smartforms-pro'); ?></label>
                </th>
                <td>
                    <input type="number" name="wpsfp_settings[payment_amount]" id="wpsfp_payment_amount" value="<?php echo esc_attr($settings['payment_amount'] ?? ''); ?>" step="0.01" />
                </td>
            </tr>
            <tr class="wpsfp-payment-setting" style="<?php echo empty($settings['enable_payment']) ? 'display: none;' : ''; ?>">
                <th scope="row">
                    <label for="wpsfp_payment_currency"><?php _e('Currency', 'wp-smartforms-pro'); ?></label>
                </th>
                <td>
                    <select name="wpsfp_settings[payment_currency]" id="wpsfp_payment_currency">
                        <option value="USD" <?php selected($settings['payment_currency'] ?? '', 'USD'); ?>>USD</option>
                        <option value="EUR" <?php selected($settings['payment_currency'] ?? '', 'EUR'); ?>>EUR</option>
                        <option value="GBP" <?php selected($settings['payment_currency'] ?? '', 'GBP'); ?>>GBP</option>
                        <option value="INR" <?php selected($settings['payment_currency'] ?? '', 'INR'); ?>>INR</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="wpsfp_redirect_url"><?php _e('Success Redirect URL', 'wp-smartforms-pro'); ?></label>
                </th>
                <td>
                    <input type="url" name="wpsfp_settings[redirect_url]" id="wpsfp_redirect_url" value="<?php echo esc_attr($settings['redirect_url'] ?? ''); ?>" class="regular-text" />
                </td>
            </tr>
        </table>
        <?php
    }

    public function form_shortcode_callback($post) {
        ?>
        <p><?php _e('Use this shortcode to display the form:', 'wp-smartforms-pro'); ?></p>
        <code>[wpsfp_form id="<?php echo $post->ID; ?>"]</code>

        <p><?php _e('Or use this PHP code:', 'wp-smartforms-pro'); ?></p>
        <code>&lt;?php echo do_shortcode('[wpsfp_form id="<?php echo $post->ID; ?>"]'); ?&gt;</code>
        <?php
    }

    public function save_meta_boxes($post_id) {
        if (!isset($_POST['wpsfp_form_meta_box_nonce'])) {
            return;
        }

        if (!wp_verify_nonce($_POST['wpsfp_form_meta_box_nonce'], 'wpsfp_form_meta_box')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (isset($_POST['post_type']) && 'wpsfp_form' == $_POST['post_type']) {
            if (!current_user_can('edit_page', $post_id)) {
                return;
            }
        } else {
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }
        }

        if (isset($_POST['wpsfp_form_config'])) {
            update_post_meta($post_id, '_wpsfp_form_config', sanitize_textarea_field($_POST['wpsfp_form_config']));
        }

        if (isset($_POST['wpsfp_settings'])) {
            $settings = array();
            foreach ($_POST['wpsfp_settings'] as $key => $value) {
                $settings[sanitize_key($key)] = sanitize_text_field($value);
            }
            update_post_meta($post_id, '_wpsfp_form_settings', $settings);
        }
    }

    public function set_custom_columns($columns) {
        $columns['shortcode'] = __('Shortcode', 'wp-smartforms-pro');
        $columns['submissions'] = __('Submissions', 'wp-smartforms-pro');
        $columns['status'] = __('Status', 'wp-smartforms-pro');
        return $columns;
    }

    public function custom_column_content($column, $post_id) {
        switch ($column) {
            case 'shortcode':
                echo '<code>[wpsfp_form id="' . $post_id . '"]</code>';
                break;
            case 'submissions':
                global $wpdb;
                $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $submissions_table WHERE form_id = %d",
                    $post_id
                ));
                echo intval($count);
                break;
            case 'status':
                $settings = get_post_meta($post_id, '_wpsfp_form_settings', true);
                if (!empty($settings['enable_payment'])) {
                    echo '<span class="wpsfp-status-payment">' . __('Payment Enabled', 'wp-smartforms-pro') . '</span>';
                } else {
                    echo '<span class="wpsfp-status-contact">' . __('Contact Form', 'wp-smartforms-pro') . '</span>';
                }
                break;
        }
    }
}