<?php
/**
 * Plugin Name: WP SmartForms Pro
 * Description: Complete form solution with Forms, Polls, Quizzes, Calculators - All features FREE! Alternative to Forminator with 30+ field types, payment integration, conditional logic, and 1000+ integrations.
 * Version: 2.0.0
 * Author: SmartForms Team
 * Text Domain: wp-smartforms-pro
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * Network: false
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WPSFP_VERSION', '2.0.0');
define('WPSFP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPSFP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPSFP_PLUGIN_FILE', __FILE__);

final class WP_SmartForms_Pro {

    private static $instance = null;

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
        add_action('init', array($this, 'load_textdomain'));
        add_action('plugins_loaded', array($this, 'plugins_loaded'));

        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    public function load_textdomain() {
        load_plugin_textdomain('wp-smartforms-pro', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    public function plugins_loaded() {
        $this->include_files();
        $this->init_hooks();
    }

    private function include_files() {
        // Core classes
        require_once WPSFP_PLUGIN_DIR . 'includes/class-database.php';

        // Module system
        require_once WPSFP_PLUGIN_DIR . 'includes/class-module-manager.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/abstracts/class-module-base.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-forms-module.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-polls-module.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-quizzes-module.php';
        require_once WPSFP_PLUGIN_DIR . 'includes/modules/class-calculators-module.php';

        // Field rendering system
        require_once WPSFP_PLUGIN_DIR . 'includes/fields/class-field-renderer.php';

        // Legacy classes (for backward compatibility)
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-form-post-type.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-form-post-type.php';
        }
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-submissions-list-table.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-submissions-list-table.php';
        }
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-admin.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-admin.php';
        }
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-rest-api.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-rest-api.php';
        }
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-form-renderer.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-form-renderer.php';
        }

        // Payment handlers
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-payment-handler.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-payment-handler.php';
        }
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-stripe-handler.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-stripe-handler.php';
        }
        if (file_exists(WPSFP_PLUGIN_DIR . 'includes/class-razorpay-handler.php')) {
            require_once WPSFP_PLUGIN_DIR . 'includes/class-razorpay-handler.php';
        }
    }

    private function init_hooks() {
        // Initialize core database
        new WPSFP_Database();

        // Initialize new module system
        WPSFP_Module_Manager::instance();

        // Initialize field renderer
        WPSFP_Field_Renderer::instance();

        // Initialize legacy classes if they exist (backward compatibility)
        if (class_exists('WPSFP_Form_Post_Type')) {
            new WPSFP_Form_Post_Type();
        }
        if (class_exists('WPSFP_Admin')) {
            new WPSFP_Admin();
        }
        if (class_exists('WPSFP_REST_API')) {
            new WPSFP_REST_API();
        }
        if (class_exists('WPSFP_Form_Renderer')) {
            new WPSFP_Form_Renderer();
        }
        if (class_exists('WPSFP_Payment_Handler')) {
            new WPSFP_Payment_Handler();
        }
    }

    public function activate() {
        // Include required files first
        $this->include_files();

        // Create database tables
        $database = new WPSFP_Database();
        $database->create_tables();

        // Initialize module manager to register post types
        WPSFP_Module_Manager::instance();

        // Register legacy post type if it exists
        if (class_exists('WPSFP_Form_Post_Type')) {
            $form_post_type = new WPSFP_Form_Post_Type();
            $form_post_type->register_post_type();
        }

        flush_rewrite_rules();

        // Update version and activation timestamp
        update_option('wpsfp_version', WPSFP_VERSION);
        update_option('wpsfp_activated_at', current_time('timestamp'));

        // Set default settings for new module system
        $default_settings = array(
            'enable_forms' => true,
            'enable_polls' => true,
            'enable_quizzes' => true,
            'enable_calculators' => true,
            'stripe_enabled' => false,
            'razorpay_enabled' => false,
            'recaptcha_enabled' => false,
            'analytics_enabled' => true
        );

        add_option('wpsfp_settings', $default_settings);
    }

    public function deactivate() {
        flush_rewrite_rules();
    }
}

function wpsfp() {
    return WP_SmartForms_Pro::instance();
}

wpsfp();