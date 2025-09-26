<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WPSFP_Submissions_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct(array(
            'singular' => 'submission',
            'plural' => 'submissions',
            'ajax' => false
        ));
    }

    public function get_columns() {
        return array(
            'cb' => '<input type="checkbox" />',
            'id' => __('ID', 'wp-smartforms-pro'),
            'form' => __('Form', 'wp-smartforms-pro'),
            'data' => __('Data', 'wp-smartforms-pro'),
            'status' => __('Status', 'wp-smartforms-pro'),
            'payment_status' => __('Payment', 'wp-smartforms-pro'),
            'amount' => __('Amount', 'wp-smartforms-pro'),
            'created_at' => __('Date', 'wp-smartforms-pro'),
            'actions' => __('Actions', 'wp-smartforms-pro')
        );
    }

    public function get_sortable_columns() {
        return array(
            'id' => array('id', false),
            'form' => array('form_id', false),
            'status' => array('status', false),
            'payment_status' => array('payment_status', false),
            'amount' => array('payment_amount', false),
            'created_at' => array('created_at', true)
        );
    }

    public function get_bulk_actions() {
        return array(
            'delete' => __('Delete', 'wp-smartforms-pro'),
            'mark_completed' => __('Mark as Completed', 'wp-smartforms-pro'),
            'export' => __('Export to CSV', 'wp-smartforms-pro')
        );
    }

    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'id':
                return $item->id;
            case 'status':
                return $this->get_status_badge($item->status);
            case 'payment_status':
                return $this->get_payment_status_badge($item->payment_status);
            case 'amount':
                if ($item->payment_amount && $item->payment_amount > 0) {
                    return WPSFP_Payment_Handler::format_currency($item->payment_amount, $item->payment_currency);
                }
                return '—';
            case 'created_at':
                return date('M j, Y g:i a', strtotime($item->created_at));
            default:
                return isset($item->$column_name) ? $item->$column_name : '';
        }
    }

    public function column_cb($item) {
        return sprintf('<input type="checkbox" name="submission[]" value="%d" />', $item->id);
    }

    public function column_form($item) {
        $form = get_post($item->form_id);
        $form_title = $form ? $form->post_title : __('Unknown Form', 'wp-smartforms-pro');

        $actions = array(
            'view' => sprintf(
                '<a href="%s" target="_blank">%s</a>',
                add_query_arg(array(
                    'page' => 'wpsfp-submissions',
                    'action' => 'view',
                    'submission' => $item->id
                ), admin_url('edit.php?post_type=wpsfp_form')),
                __('View', 'wp-smartforms-pro')
            ),
            'edit_form' => sprintf(
                '<a href="%s">%s</a>',
                get_edit_post_link($item->form_id),
                __('Edit Form', 'wp-smartforms-pro')
            )
        );

        if ($item->payment_status === 'completed') {
            $payment = WPSFP_Payment_Handler::get_payment_by_submission($item->id);
            if ($payment) {
                $actions['view_payment'] = sprintf(
                    '<a href="%s">%s</a>',
                    add_query_arg(array(
                        'page' => 'wpsfp-submissions',
                        'action' => 'view_payment',
                        'payment' => $payment->id
                    ), admin_url('edit.php?post_type=wpsfp_form')),
                    __('View Payment', 'wp-smartforms-pro')
                );
            }
        }

        return sprintf('%1$s %2$s', $form_title, $this->row_actions($actions));
    }

    public function column_data($item) {
        $data = json_decode($item->data, true);
        if (!$data) {
            return '—';
        }

        $preview = array();
        $count = 0;
        foreach ($data as $key => $value) {
            if ($count >= 3) break;
            if (is_string($value) && strlen($value) > 50) {
                $value = substr($value, 0, 50) . '...';
            }
            $preview[] = '<strong>' . esc_html(ucfirst(str_replace('_', ' ', $key))) . ':</strong> ' . esc_html($value);
            $count++;
        }

        $output = implode('<br>', $preview);
        if (count($data) > 3) {
            $output .= '<br><em>' . sprintf(__('... and %d more fields', 'wp-smartforms-pro'), count($data) - 3) . '</em>';
        }

        return $output;
    }

    public function column_actions($item) {
        $actions = array();

        $actions[] = sprintf(
            '<a href="%s" class="button button-small">%s</a>',
            add_query_arg(array(
                'page' => 'wpsfp-submissions',
                'action' => 'view',
                'submission' => $item->id
            ), admin_url('edit.php?post_type=wpsfp_form')),
            __('View', 'wp-smartforms-pro')
        );

        if ($item->status !== 'completed') {
            $actions[] = sprintf(
                '<a href="%s" class="button button-small">%s</a>',
                wp_nonce_url(add_query_arg(array(
                    'page' => 'wpsfp-submissions',
                    'action' => 'mark_completed',
                    'submission' => $item->id
                ), admin_url('edit.php?post_type=wpsfp_form')), 'mark_completed_' . $item->id),
                __('Mark Complete', 'wp-smartforms-pro')
            );
        }

        $actions[] = sprintf(
            '<a href="%s" class="button button-small button-link-delete" onclick="return confirm(\'%s\')">%s</a>',
            wp_nonce_url(add_query_arg(array(
                'page' => 'wpsfp-submissions',
                'action' => 'delete',
                'submission' => $item->id
            ), admin_url('edit.php?post_type=wpsfp_form')), 'delete_submission_' . $item->id),
            __('Are you sure you want to delete this submission?', 'wp-smartforms-pro'),
            __('Delete', 'wp-smartforms-pro')
        );

        return implode(' ', $actions);
    }

    public function prepare_items() {
        $per_page = 20;
        $current_page = $this->get_pagenum();
        $offset = ($current_page - 1) * $per_page;

        // Get filter parameters
        $form_id = intval($_GET['form_id'] ?? 0);
        $status = sanitize_text_field($_GET['status'] ?? '');
        $payment_status = sanitize_text_field($_GET['payment_status'] ?? '');

        // Handle bulk actions
        $this->process_bulk_action();

        // Get data
        $data = $this->get_submissions($form_id, $status, $payment_status, $per_page, $offset);
        $total_items = $this->get_submissions_count($form_id, $status, $payment_status);

        $this->items = $data;

        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ));

        $columns = $this->get_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();

        $this->_column_headers = array($columns, $hidden, $sortable);
    }

    private function get_submissions($form_id = 0, $status = '', $payment_status = '', $limit = 20, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_submissions';

        $where_clauses = array();
        $where_values = array();

        if ($form_id) {
            $where_clauses[] = 'form_id = %d';
            $where_values[] = $form_id;
        }

        if ($status) {
            $where_clauses[] = 'status = %s';
            $where_values[] = $status;
        }

        if ($payment_status) {
            $where_clauses[] = 'payment_status = %s';
            $where_values[] = $payment_status;
        }

        $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

        $orderby = sanitize_text_field($_GET['orderby'] ?? 'created_at');
        $order = sanitize_text_field($_GET['order'] ?? 'DESC');

        if (!in_array($orderby, array('id', 'form_id', 'status', 'payment_status', 'payment_amount', 'created_at'))) {
            $orderby = 'created_at';
        }

        if (!in_array($order, array('ASC', 'DESC'))) {
            $order = 'DESC';
        }

        $query = "SELECT * FROM $table $where_sql ORDER BY $orderby $order LIMIT %d OFFSET %d";
        $where_values[] = $limit;
        $where_values[] = $offset;

        return $wpdb->get_results($wpdb->prepare($query, $where_values));
    }

    private function get_submissions_count($form_id = 0, $status = '', $payment_status = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_submissions';

        $where_clauses = array();
        $where_values = array();

        if ($form_id) {
            $where_clauses[] = 'form_id = %d';
            $where_values[] = $form_id;
        }

        if ($status) {
            $where_clauses[] = 'status = %s';
            $where_values[] = $status;
        }

        if ($payment_status) {
            $where_clauses[] = 'payment_status = %s';
            $where_values[] = $payment_status;
        }

        $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

        $query = "SELECT COUNT(*) FROM $table $where_sql";

        if (!empty($where_values)) {
            return intval($wpdb->get_var($wpdb->prepare($query, $where_values)));
        } else {
            return intval($wpdb->get_var($query));
        }
    }

    public function process_bulk_action() {
        $action = $this->current_action();

        if (!$action) {
            return;
        }

        $submissions = $_GET['submission'] ?? array();
        if (empty($submissions)) {
            return;
        }

        switch ($action) {
            case 'delete':
                if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'bulk-submissions')) {
                    wp_die(__('Security check failed.', 'wp-smartforms-pro'));
                }

                $this->delete_submissions($submissions);
                $message = sprintf(__('%d submissions deleted.', 'wp-smartforms-pro'), count($submissions));
                break;

            case 'mark_completed':
                if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'bulk-submissions')) {
                    wp_die(__('Security check failed.', 'wp-smartforms-pro'));
                }

                $this->mark_submissions_completed($submissions);
                $message = sprintf(__('%d submissions marked as completed.', 'wp-smartforms-pro'), count($submissions));
                break;

            case 'export':
                $this->export_submissions($submissions);
                return; // Exit early for download
        }

        if (isset($message)) {
            add_action('admin_notices', function() use ($message) {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
            });
        }
    }

    private function delete_submissions($submission_ids) {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_submissions';
        $payments_table = $wpdb->prefix . 'wpsfp_payments';

        $ids = array_map('intval', $submission_ids);
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        // Delete related payments first
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $payments_table WHERE submission_id IN ($placeholders)",
            $ids
        ));

        // Delete submissions
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $submissions_table WHERE id IN ($placeholders)",
            $ids
        ));
    }

    private function mark_submissions_completed($submission_ids) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_submissions';

        $ids = array_map('intval', $submission_ids);
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        $wpdb->query($wpdb->prepare(
            "UPDATE $table SET status = 'completed', updated_at = %s WHERE id IN ($placeholders)",
            array_merge(array(current_time('mysql')), $ids)
        ));
    }

    private function export_submissions($submission_ids) {
        global $wpdb;
        $table = $wpdb->prefix . 'wpsfp_submissions';

        $ids = array_map('intval', $submission_ids);
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        $submissions = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE id IN ($placeholders) ORDER BY created_at DESC",
            $ids
        ));

        if (empty($submissions)) {
            wp_die(__('No submissions found.', 'wp-smartforms-pro'));
        }

        // Generate CSV
        $filename = 'submissions_' . date('Y-m-d_H-i-s') . '.csv';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // CSV Headers
        $headers = array('ID', 'Form ID', 'Status', 'Payment Status', 'Amount', 'Currency', 'User IP', 'Created At');

        // Get all possible form fields
        $all_fields = array();
        foreach ($submissions as $submission) {
            $data = json_decode($submission->data, true);
            if ($data) {
                $all_fields = array_merge($all_fields, array_keys($data));
            }
        }
        $all_fields = array_unique($all_fields);

        $headers = array_merge($headers, $all_fields);
        fputcsv($output, $headers);

        // CSV Data
        foreach ($submissions as $submission) {
            $data = json_decode($submission->data, true) ?: array();

            $row = array(
                $submission->id,
                $submission->form_id,
                $submission->status,
                $submission->payment_status,
                $submission->payment_amount,
                $submission->payment_currency,
                $submission->user_ip,
                $submission->created_at
            );

            foreach ($all_fields as $field) {
                $row[] = $data[$field] ?? '';
            }

            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }

    private function get_status_badge($status) {
        $badges = array(
            'pending' => '<span class="wpsfp-status-badge wpsfp-status-pending">Pending</span>',
            'completed' => '<span class="wpsfp-status-badge wpsfp-status-completed">Completed</span>',
            'failed' => '<span class="wpsfp-status-badge wpsfp-status-failed">Failed</span>',
        );

        return $badges[$status] ?? '<span class="wpsfp-status-badge wpsfp-status-unknown">' . ucfirst($status) . '</span>';
    }

    private function get_payment_status_badge($payment_status) {
        $badges = array(
            'none' => '<span class="wpsfp-payment-badge wpsfp-payment-none">—</span>',
            'pending' => '<span class="wpsfp-payment-badge wpsfp-payment-pending">Pending</span>',
            'completed' => '<span class="wpsfp-payment-badge wpsfp-payment-completed">Paid</span>',
            'failed' => '<span class="wpsfp-payment-badge wpsfp-payment-failed">Failed</span>',
        );

        return $badges[$payment_status] ?? '<span class="wpsfp-payment-badge wpsfp-payment-unknown">' . ucfirst($payment_status) . '</span>';
    }
}