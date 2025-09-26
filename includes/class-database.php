<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Database {

    public function __construct() {
        add_action('init', array($this, 'check_version'));
    }

    public function check_version() {
        $installed_version = get_option('wpsfp_db_version', '0.0.0');
        if (version_compare($installed_version, WPSFP_VERSION, '<')) {
            $this->create_tables();
            update_option('wpsfp_db_version', WPSFP_VERSION);
        }
    }

    public function create_tables() {
        global $wpdb;

        if (!function_exists('dbDelta')) {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        }

        $charset_collate = $wpdb->get_charset_collate();

        // Forms table
        $forms_table = $wpdb->prefix . 'wpsfp_forms';
        $forms_sql = "CREATE TABLE $forms_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            form_config longtext NOT NULL,
            settings longtext,
            status varchar(20) DEFAULT 'active',
            views int(11) DEFAULT 0,
            submissions int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Submissions table
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $submissions_sql = "CREATE TABLE $submissions_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            form_id mediumint(9) NOT NULL,
            user_id bigint(20),
            data longtext NOT NULL,
            status varchar(20) DEFAULT 'pending',
            payment_status varchar(20) DEFAULT 'none',
            payment_amount decimal(10,2),
            payment_currency varchar(3),
            user_ip varchar(45),
            user_agent text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY user_id (user_id),
            KEY status (status),
            KEY payment_status (payment_status),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Payments table
        $payments_table = $wpdb->prefix . 'wpsfp_payments';
        $payments_sql = "CREATE TABLE $payments_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            submission_id bigint(20) NOT NULL,
            gateway varchar(20) NOT NULL,
            transaction_id varchar(255),
            payment_intent_id varchar(255),
            amount decimal(10,2) NOT NULL,
            currency varchar(3) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            gateway_response longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY submission_id (submission_id),
            KEY gateway (gateway),
            KEY transaction_id (transaction_id),
            KEY payment_intent_id (payment_intent_id),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Email logs table
        $email_logs_table = $wpdb->prefix . 'wpsfp_email_logs';
        $email_logs_sql = "CREATE TABLE $email_logs_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            submission_id bigint(20),
            email_type varchar(50) NOT NULL,
            recipient varchar(255) NOT NULL,
            subject varchar(255) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            error_message text,
            sent_at datetime,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY submission_id (submission_id),
            KEY email_type (email_type),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        dbDelta($forms_sql);
        dbDelta($submissions_sql);
        dbDelta($payments_sql);
        dbDelta($email_logs_sql);

        // Create new module tables
        $this->create_module_tables();

        // Create indexes for better performance
        $this->create_indexes();
    }

    private function create_indexes() {
        global $wpdb;

        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        // Create composite indexes for common queries - MySQL compatible way
        $this->create_index_if_not_exists($submissions_table, 'form_status_date', array('form_id', 'status', 'created_at'));
        $this->create_index_if_not_exists($payments_table, 'payment_gateway_status', array('gateway', 'status', 'created_at'));
    }

    private function create_index_if_not_exists($table_name, $index_name, $columns) {
        global $wpdb;

        // Check if index already exists
        $existing_indexes = $wpdb->get_results($wpdb->prepare("SHOW INDEX FROM $table_name WHERE Key_name = %s", $index_name));

        if (empty($existing_indexes)) {
            $columns_str = implode(', ', $columns);
            $result = $wpdb->query("CREATE INDEX $index_name ON $table_name ($columns_str)");

            if ($result === false && !empty($wpdb->last_error)) {
                error_log("WPSFP: Failed to create index $index_name on $table_name: " . $wpdb->last_error);
            }
        }
    }

    public function get_forms_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_forms';
    }

    public function get_submissions_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_submissions';
    }

    public function get_payments_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_payments';
    }

    public function get_email_logs_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_email_logs';
    }

    public function cleanup_old_data($days = 30) {
        global $wpdb;

        $submissions_table = $this->get_submissions_table();
        $payments_table = $this->get_payments_table();
        $email_logs_table = $this->get_email_logs_table();

        $date_threshold = date('Y-m-d H:i:s', strtotime("-$days days"));

        // Only delete failed/expired submissions older than threshold
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $submissions_table WHERE status IN ('failed', 'expired') AND created_at < %s",
            $date_threshold
        ));

        // Delete old failed payment records
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $payments_table WHERE status = 'failed' AND created_at < %s",
            $date_threshold
        ));

        // Delete old email logs
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $email_logs_table WHERE created_at < %s",
            $date_threshold
        ));
    }

    private function create_module_tables() {
        global $wpdb;

        if (!function_exists('dbDelta')) {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        }

        $charset_collate = $wpdb->get_charset_collate();

        // Poll votes table
        $poll_votes_table = $wpdb->prefix . 'wpsfp_poll_votes';
        $poll_votes_sql = "CREATE TABLE $poll_votes_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            poll_id bigint(20) NOT NULL,
            option_id varchar(50) NOT NULL,
            user_id bigint(20) NULL,
            user_ip varchar(45) NOT NULL,
            user_agent text,
            vote_data longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY poll_id (poll_id),
            KEY option_id (option_id),
            KEY user_id (user_id),
            KEY user_ip (user_ip),
            KEY created_at (created_at),
            UNIQUE KEY unique_vote (poll_id, user_ip, user_id)
        ) $charset_collate;";

        // Quiz results table
        $quiz_results_table = $wpdb->prefix . 'wpsfp_quiz_results';
        $quiz_results_sql = "CREATE TABLE $quiz_results_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            quiz_id bigint(20) NOT NULL,
            user_id bigint(20) NULL,
            user_ip varchar(45) NOT NULL,
            answers longtext NOT NULL,
            score decimal(5,2) DEFAULT 0,
            max_score decimal(5,2) DEFAULT 0,
            percentage decimal(5,2) DEFAULT 0,
            result_type varchar(100),
            time_taken int(11) DEFAULT 0,
            attempts int(11) DEFAULT 1,
            status varchar(20) DEFAULT 'completed',
            user_data longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY quiz_id (quiz_id),
            KEY user_id (user_id),
            KEY user_ip (user_ip),
            KEY score (score),
            KEY percentage (percentage),
            KEY result_type (result_type),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Calculator results table
        $calculator_results_table = $wpdb->prefix . 'wpsfp_calculator_results';
        $calculator_results_sql = "CREATE TABLE $calculator_results_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            calculator_id bigint(20) NOT NULL,
            user_id bigint(20) NULL,
            user_ip varchar(45) NOT NULL,
            field_values longtext NOT NULL,
            result decimal(15,6) NOT NULL,
            formula_used text,
            calculation_steps longtext,
            user_data longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY calculator_id (calculator_id),
            KEY user_id (user_id),
            KEY user_ip (user_ip),
            KEY result (result),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Analytics data table
        $analytics_table = $wpdb->prefix . 'wpsfp_analytics';
        $analytics_sql = "CREATE TABLE $analytics_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            module_type varchar(20) NOT NULL,
            module_id bigint(20) NOT NULL,
            event_type varchar(50) NOT NULL,
            event_data longtext,
            user_id bigint(20) NULL,
            user_ip varchar(45),
            session_id varchar(100),
            referrer text,
            user_agent text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY module_type (module_type),
            KEY module_id (module_id),
            KEY event_type (event_type),
            KEY user_id (user_id),
            KEY user_ip (user_ip),
            KEY session_id (session_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Integration logs table
        $integration_logs_table = $wpdb->prefix . 'wpsfp_integration_logs';
        $integration_logs_sql = "CREATE TABLE $integration_logs_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            submission_id bigint(20) NOT NULL,
            integration_name varchar(100) NOT NULL,
            integration_type varchar(50) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            request_data longtext,
            response_data longtext,
            error_message text,
            attempts int(11) DEFAULT 1,
            processed_at datetime,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY submission_id (submission_id),
            KEY integration_name (integration_name),
            KEY integration_type (integration_type),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Form views tracking table
        $form_views_table = $wpdb->prefix . 'wpsfp_form_views';
        $form_views_sql = "CREATE TABLE $form_views_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            form_id bigint(20) NOT NULL,
            form_type varchar(20) NOT NULL,
            user_id bigint(20) NULL,
            user_ip varchar(45) NOT NULL,
            session_id varchar(100),
            page_url text,
            referrer text,
            user_agent text,
            view_duration int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY form_type (form_type),
            KEY user_id (user_id),
            KEY user_ip (user_ip),
            KEY session_id (session_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        dbDelta($poll_votes_sql);
        dbDelta($quiz_results_sql);
        dbDelta($calculator_results_sql);
        dbDelta($analytics_sql);
        dbDelta($integration_logs_sql);
        dbDelta($form_views_sql);
    }

    public function get_poll_votes_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_poll_votes';
    }

    public function get_quiz_results_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_quiz_results';
    }

    public function get_calculator_results_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_calculator_results';
    }

    public function get_analytics_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_analytics';
    }

    public function get_integration_logs_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_integration_logs';
    }

    public function get_form_views_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpsfp_form_views';
    }
}