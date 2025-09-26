<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module Manager - Handles all SmartForms modules
 */
class WPSFP_Module_Manager {

    private static $instance = null;
    private $modules = array();
    private $registered_modules = array();

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init();
    }

    private function init() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_module_scripts'));
        add_action('init', array($this, 'register_shortcodes'));
        add_action('init', array($this, 'init_modules'));
    }

    public function init_modules() {
        // Load module classes
        require_once WPSFP_PLUGIN_DIR . 'includes/abstracts/class-module-base.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-forms-module.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-polls-module.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-quizzes-module.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-calculators-module.php';

        // Register modules
        $this->register_module('forms', 'WPSFP_Forms_Module');
        $this->register_module('polls', 'WPSFP_Polls_Module');
        $this->register_module('quizzes', 'WPSFP_Quizzes_Module');
        $this->register_module('calculators', 'WPSFP_Calculators_Module');

        // Initialize modules
        foreach ($this->registered_modules as $slug => $class_name) {
            if (class_exists($class_name)) {
                $this->modules[$slug] = new $class_name();
            }
        }
    }

    public function register_module($slug, $class_name) {
        $this->registered_modules[$slug] = $class_name;
    }

    public function get_module($slug) {
        return isset($this->modules[$slug]) ? $this->modules[$slug] : null;
    }

    public function get_all_modules() {
        return $this->modules;
    }

    public function add_admin_menu() {
        add_menu_page(
            __('SmartForms Pro', 'wp-smartforms-pro'),
            __('SmartForms Pro', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-dashboard',
            array($this, 'dashboard_page'),
            'dashicons-feedback',
            30
        );

        add_submenu_page(
            'wpsfp-dashboard',
            __('Dashboard', 'wp-smartforms-pro'),
            __('Dashboard', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-dashboard',
            array($this, 'dashboard_page')
        );

        // Add module-specific menu items
        foreach ($this->modules as $slug => $module) {
            add_submenu_page(
                'wpsfp-dashboard',
                $module->get_module_name(),
                $module->get_module_name(),
                'manage_options',
                'edit.php?post_type=' . $module->get_post_type()
            );
        }

        // Settings and other pages
        add_submenu_page(
            'wpsfp-dashboard',
            __('Submissions', 'wp-smartforms-pro'),
            __('Submissions', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-submissions',
            array($this, 'submissions_page')
        );

        add_submenu_page(
            'wpsfp-dashboard',
            __('Analytics', 'wp-smartforms-pro'),
            __('Analytics', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-analytics',
            array($this, 'analytics_page')
        );

        add_submenu_page(
            'wpsfp-dashboard',
            __('Integrations', 'wp-smartforms-pro'),
            __('Integrations', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-integrations',
            array($this, 'integrations_page')
        );

        add_submenu_page(
            'wpsfp-dashboard',
            __('Templates', 'wp-smartforms-pro'),
            __('Templates', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-templates',
            array($this, 'templates_page')
        );

        add_submenu_page(
            'wpsfp-dashboard',
            __('Settings', 'wp-smartforms-pro'),
            __('Settings', 'wp-smartforms-pro'),
            'manage_options',
            'wpsfp-settings',
            array($this, 'settings_page')
        );
    }

    public function enqueue_module_scripts($hook) {
        if (strpos($hook, 'wpsfp') !== false || $this->is_module_edit_page()) {
            wp_enqueue_style(
                'wpsfp-module-admin',
                WPSFP_PLUGIN_URL . 'assets/css/modules-admin.css',
                array(),
                WPSFP_VERSION
            );

            wp_enqueue_script(
                'wpsfp-module-admin',
                WPSFP_PLUGIN_URL . 'assets/js/modules-admin.js',
                array('jquery', 'jquery-ui-sortable'),
                WPSFP_VERSION,
                true
            );

            wp_localize_script('wpsfp-module-admin', 'wpsfp_modules', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wpsfp_modules_nonce'),
                'strings' => array(
                    'confirm_delete' => __('Are you sure you want to delete this item?', 'wp-smartforms-pro'),
                    'saved' => __('Saved successfully!', 'wp-smartforms-pro'),
                    'error' => __('An error occurred. Please try again.', 'wp-smartforms-pro'),
                )
            ));
        }
    }

    private function is_module_edit_page() {
        global $post_type;
        if (!$post_type) {
            return false;
        }

        foreach ($this->modules as $module) {
            if ($post_type === $module->get_post_type()) {
                return true;
            }
        }

        return false;
    }

    public function register_shortcodes() {
        foreach ($this->modules as $slug => $module) {
            add_shortcode('wpsfp_' . $slug, array($this, 'render_module_shortcode'));
        }
    }

    public function render_module_shortcode($atts, $content = '', $tag) {
        $module_slug = str_replace('wpsfp_', '', $tag);
        $module = $this->get_module($module_slug);

        if (!$module) {
            return '<p>' . __('Module not found.', 'wp-smartforms-pro') . '</p>';
        }

        $atts = shortcode_atts(array(
            'id' => 0,
            'class' => ''
        ), $atts, $tag);

        $module_id = intval($atts['id']);
        if (!$module_id) {
            return '<p>' . __('Module ID is required.', 'wp-smartforms-pro') . '</p>';
        }

        return $module->render_module($module_id, $atts);
    }

    public function dashboard_page() {
        ?>
        <div class="wrap wpsfp-dashboard">
            <h1><?php _e('SmartForms Pro Dashboard', 'wp-smartforms-pro'); ?></h1>

            <div class="wpsfp-dashboard-content">
                <div class="wpsfp-welcome-panel">
                    <div class="wpsfp-welcome-panel-content">
                        <h2><?php _e('Welcome to SmartForms Pro!', 'wp-smartforms-pro'); ?></h2>
                        <p class="about-description">
                            <?php _e('Create beautiful forms, engaging polls, interactive quizzes, and powerful calculators - all for free!', 'wp-smartforms-pro'); ?>
                        </p>

                        <div class="wpsfp-welcome-panel-column-container">
                            <div class="wpsfp-welcome-panel-column">
                                <h3><?php _e('Create Your First Module', 'wp-smartforms-pro'); ?></h3>
                                <ul>
                                    <li><a href="<?php echo admin_url('post-new.php?post_type=wpsfp_form'); ?>" class="wpsfp-module-link">
                                        <span class="dashicons dashicons-feedback"></span>
                                        <?php _e('Create Form', 'wp-smartforms-pro'); ?>
                                    </a></li>
                                    <li><a href="<?php echo admin_url('post-new.php?post_type=wpsfp_poll'); ?>" class="wpsfp-module-link">
                                        <span class="dashicons dashicons-chart-pie"></span>
                                        <?php _e('Create Poll', 'wp-smartforms-pro'); ?>
                                    </a></li>
                                    <li><a href="<?php echo admin_url('post-new.php?post_type=wpsfp_quiz'); ?>" class="wpsfp-module-link">
                                        <span class="dashicons dashicons-awards"></span>
                                        <?php _e('Create Quiz', 'wp-smartforms-pro'); ?>
                                    </a></li>
                                    <li><a href="<?php echo admin_url('post-new.php?post_type=wpsfp_calculator'); ?>" class="wpsfp-module-link">
                                        <span class="dashicons dashicons-calculator"></span>
                                        <?php _e('Create Calculator', 'wp-smartforms-pro'); ?>
                                    </a></li>
                                </ul>
                            </div>

                            <div class="wpsfp-welcome-panel-column">
                                <h3><?php _e('Quick Stats', 'wp-smartforms-pro'); ?></h3>
                                <?php echo $this->get_dashboard_stats(); ?>
                            </div>

                            <div class="wpsfp-welcome-panel-column">
                                <h3><?php _e('Recent Activity', 'wp-smartforms-pro'); ?></h3>
                                <?php echo $this->get_recent_activity(); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="wpsfp-dashboard-widgets">
                    <div class="wpsfp-widget">
                        <h3><?php _e('Popular Templates', 'wp-smartforms-pro'); ?></h3>
                        <?php echo $this->get_popular_templates(); ?>
                    </div>

                    <div class="wpsfp-widget">
                        <h3><?php _e('Performance Overview', 'wp-smartforms-pro'); ?></h3>
                        <?php echo $this->get_performance_overview(); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function get_dashboard_stats() {
        $stats = array();

        foreach ($this->modules as $slug => $module) {
            $post_type = $module->get_post_type();
            $count = wp_count_posts($post_type);

            // Safely get the publish count with proper error handling
            $publish_count = 0;
            if (is_object($count) && isset($count->publish)) {
                $publish_count = intval($count->publish);
            } elseif (is_object($count) && property_exists($count, 'publish')) {
                $publish_count = intval($count->publish);
            }

            $stats[$slug] = array(
                'name' => $module->get_module_name(),
                'count' => $publish_count
            );
        }

        ob_start();
        ?>
        <ul class="wpsfp-stats-list">
            <?php foreach ($stats as $slug => $stat): ?>
            <li>
                <strong><?php echo $stat['count']; ?></strong> <?php echo $stat['name']; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php
        return ob_get_clean();
    }

    private function get_recent_activity() {
        // Get recent submissions across all modules
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';

        $recent = $wpdb->get_results(
            "SELECT * FROM $submissions_table
             ORDER BY created_at DESC
             LIMIT 5"
        );

        ob_start();
        if ($recent) {
            echo '<ul class="wpsfp-activity-list">';
            foreach ($recent as $submission) {
                $form = get_post($submission->form_id);
                $form_title = $form ? $form->post_title : __('Unknown', 'wp-smartforms-pro');
                echo '<li>';
                echo '<strong>' . esc_html($form_title) . '</strong><br>';
                echo '<small>' . human_time_diff(strtotime($submission->created_at)) . ' ' . __('ago', 'wp-smartforms-pro') . '</small>';
                echo '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p>' . __('No recent activity.', 'wp-smartforms-pro') . '</p>';
        }
        return ob_get_clean();
    }

    private function get_popular_templates() {
        ob_start();
        ?>
        <div class="wpsfp-templates-preview">
            <div class="wpsfp-template-item">
                <h4><?php _e('Contact Form', 'wp-smartforms-pro'); ?></h4>
                <p><?php _e('Simple contact form with name, email, and message fields.', 'wp-smartforms-pro'); ?></p>
            </div>
            <div class="wpsfp-template-item">
                <h4><?php _e('Payment Form', 'wp-smartforms-pro'); ?></h4>
                <p><?php _e('Accept payments with Stripe and Razorpay integration.', 'wp-smartforms-pro'); ?></p>
            </div>
            <div class="wpsfp-template-item">
                <h4><?php _e('Survey Poll', 'wp-smartforms-pro'); ?></h4>
                <p><?php _e('Collect opinions with interactive poll questions.', 'wp-smartforms-pro'); ?></p>
            </div>
        </div>
        <p><a href="<?php echo admin_url('admin.php?page=wpsfp-templates'); ?>" class="button"><?php _e('Browse All Templates', 'wp-smartforms-pro'); ?></a></p>
        <?php
        return ob_get_clean();
    }

    private function get_performance_overview() {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';

        $total_submissions = $wpdb->get_var("SELECT COUNT(*) FROM $submissions_table");
        $recent_submissions = $wpdb->get_var(
            "SELECT COUNT(*) FROM $submissions_table WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );

        ob_start();
        ?>
        <div class="wpsfp-performance-stats">
            <div class="wpsfp-stat">
                <div class="wpsfp-stat-number"><?php echo intval($total_submissions); ?></div>
                <div class="wpsfp-stat-label"><?php _e('Total Submissions', 'wp-smartforms-pro'); ?></div>
            </div>
            <div class="wpsfp-stat">
                <div class="wpsfp-stat-number"><?php echo intval($recent_submissions); ?></div>
                <div class="wpsfp-stat-label"><?php _e('This Week', 'wp-smartforms-pro'); ?></div>
            </div>
        </div>
        <p><a href="<?php echo admin_url('admin.php?page=wpsfp-analytics'); ?>" class="button"><?php _e('View Analytics', 'wp-smartforms-pro'); ?></a></p>
        <?php
        return ob_get_clean();
    }

    // Placeholder methods for other admin pages
    public function submissions_page() {
        echo '<div class="wrap"><h1>' . __('All Submissions', 'wp-smartforms-pro') . '</h1></div>';
    }

    public function analytics_page() {
        echo '<div class="wrap"><h1>' . __('Analytics', 'wp-smartforms-pro') . '</h1></div>';
    }

    public function integrations_page() {
        echo '<div class="wrap"><h1>' . __('Integrations', 'wp-smartforms-pro') . '</h1></div>';
    }

    public function templates_page() {
        echo '<div class="wrap"><h1>' . __('Templates', 'wp-smartforms-pro') . '</h1></div>';
    }

    public function settings_page() {
        echo '<div class="wrap"><h1>' . __('Settings', 'wp-smartforms-pro') . '</h1></div>';
    }
}