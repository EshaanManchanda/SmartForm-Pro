<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Base class for all SmartForms modules (Forms, Polls, Quizzes, Calculators)
 */
abstract class WPSFP_Module_Base {

    protected $module_type;
    protected $module_name;
    protected $module_slug;
    protected $post_type;
    protected $submission_table;

    public function __construct($module_type, $module_name, $module_slug) {
        $this->module_type = $module_type;
        $this->module_name = $module_name;
        $this->module_slug = $module_slug;
        $this->post_type = 'wpsfp_' . $module_slug;
        $this->submission_table = $module_slug . '_submissions';

        $this->init_hooks();
    }

    protected function init_hooks() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
        add_filter('manage_' . $this->post_type . '_posts_columns', array($this, 'set_custom_columns'));
        add_action('manage_' . $this->post_type . '_posts_custom_column', array($this, 'custom_column_content'), 10, 2);
    }

    public function register_post_type() {
        $labels = array(
            'name' => $this->module_name,
            'singular_name' => rtrim($this->module_name, 's'),
            'menu_name' => $this->module_name,
            'add_new' => sprintf(__('Add New %s', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            'add_new_item' => sprintf(__('Add New %s', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            'edit_item' => sprintf(__('Edit %s', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            'new_item' => sprintf(__('New %s', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            'view_item' => sprintf(__('View %s', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            'search_items' => sprintf(__('Search %s', 'wp-smartforms-pro'), $this->module_name),
            'not_found' => sprintf(__('No %s found', 'wp-smartforms-pro'), strtolower($this->module_name)),
            'not_found_in_trash' => sprintf(__('No %s found in Trash', 'wp-smartforms-pro'), strtolower($this->module_name)),
        );

        $args = array(
            'labels' => $labels,
            'description' => sprintf(__('SmartForms %s', 'wp-smartforms-pro'), $this->module_name),
            'supports' => array('title'),
            'hierarchical' => false,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false, // We'll add custom menu
            'show_in_admin_bar' => false,
            'show_in_nav_menus' => false,
            'can_export' => true,
            'has_archive' => false,
            'exclude_from_search' => true,
            'publicly_queryable' => false,
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap' => true,
            'show_in_rest' => true,
            'rest_base' => 'wpsfp_' . $this->module_slug,
        );

        register_post_type($this->post_type, $args);
    }

    public function add_meta_boxes() {
        add_meta_box(
            $this->module_slug . '_builder',
            sprintf(__('%s Builder', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            array($this, 'builder_callback'),
            $this->post_type,
            'normal',
            'high'
        );

        add_meta_box(
            $this->module_slug . '_settings',
            sprintf(__('%s Settings', 'wp-smartforms-pro'), rtrim($this->module_name, 's')),
            array($this, 'settings_callback'),
            $this->post_type,
            'side',
            'default'
        );

        add_meta_box(
            $this->module_slug . '_usage',
            __('Usage', 'wp-smartforms-pro'),
            array($this, 'usage_callback'),
            $this->post_type,
            'side',
            'default'
        );
    }

    public function save_meta_boxes($post_id) {
        if (!isset($_POST[$this->module_slug . '_meta_box_nonce'])) {
            return;
        }

        if (!wp_verify_nonce($_POST[$this->module_slug . '_meta_box_nonce'], $this->module_slug . '_meta_box')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (isset($_POST['post_type']) && $this->post_type == $_POST['post_type']) {
            if (!current_user_can('edit_page', $post_id)) {
                return;
            }
        } else {
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }
        }

        $this->save_module_data($post_id);
    }

    public function set_custom_columns($columns) {
        $columns['shortcode'] = __('Shortcode', 'wp-smartforms-pro');
        $columns['submissions'] = __('Submissions', 'wp-smartforms-pro');
        $columns['views'] = __('Views', 'wp-smartforms-pro');
        $columns['status'] = __('Status', 'wp-smartforms-pro');
        return $columns;
    }

    public function custom_column_content($column, $post_id) {
        switch ($column) {
            case 'shortcode':
                echo '<code>[wpsfp_' . $this->module_slug . ' id="' . $post_id . '"]</code>';
                break;
            case 'submissions':
                echo $this->get_submission_count($post_id);
                break;
            case 'views':
                $views = get_post_meta($post_id, '_wpsfp_views', true);
                echo intval($views);
                break;
            case 'status':
                echo $this->get_status_badge($post_id);
                break;
        }
    }

    public function usage_callback($post) {
        ?>
        <p><?php printf(__('Use this shortcode to display the %s:', 'wp-smartforms-pro'), strtolower(rtrim($this->module_name, 's'))); ?></p>
        <code>[wpsfp_<?php echo $this->module_slug; ?> id="<?php echo $post->ID; ?>"]</code>

        <p><?php _e('Or use this PHP code:', 'wp-smartforms-pro'); ?></p>
        <code>&lt;?php echo do_shortcode('[wpsfp_<?php echo $this->module_slug; ?> id="<?php echo $post->ID; ?>"]'); ?&gt;</code>
        <?php
    }

    // Abstract methods that must be implemented by child classes
    abstract public function builder_callback($post);
    abstract public function settings_callback($post);
    abstract public function save_module_data($post_id);
    abstract public function get_submission_count($post_id);
    abstract public function get_status_badge($post_id);
    abstract public function render_module($module_id, $attributes = array());

    // Helper methods
    protected function get_module_config($post_id) {
        return get_post_meta($post_id, '_wpsfp_' . $this->module_slug . '_config', true);
    }

    protected function save_module_config($post_id, $config) {
        return update_post_meta($post_id, '_wpsfp_' . $this->module_slug . '_config', $config);
    }

    protected function get_module_settings($post_id) {
        return get_post_meta($post_id, '_wpsfp_' . $this->module_slug . '_settings', true);
    }

    protected function save_module_settings($post_id, $settings) {
        return update_post_meta($post_id, '_wpsfp_' . $this->module_slug . '_settings', $settings);
    }

    protected function increment_views($module_id) {
        $views = get_post_meta($module_id, '_wpsfp_views', true);
        $views = intval($views) + 1;
        update_post_meta($module_id, '_wpsfp_views', $views);
    }

    public function get_module_type() {
        return $this->module_type;
    }

    public function get_module_name() {
        return $this->module_name;
    }

    public function get_module_slug() {
        return $this->module_slug;
    }

    public function get_post_type() {
        return $this->post_type;
    }
}