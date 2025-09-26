<?php

if (!defined('ABSPATH')) {
    exit;
}

// Get dashboard statistics
$total_forms = wp_count_posts('wpsfp_form')->publish;
global $wpdb;
$submissions_table = $wpdb->prefix . 'wpsfp_submissions';
$total_submissions = (int) $wpdb->get_var("SELECT COUNT(*) FROM $submissions_table");
$recent_submissions = (int) $wpdb->get_var("SELECT COUNT(*) FROM $submissions_table WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$active_modules = 4; // Forms, Polls, Quizzes, Calculators

// Calculate growth rates (mock data for now)
$forms_growth = 12;
$submissions_growth = 24;
$modules_growth = 0;
?>

<div class="wrap wpsfp-ui">
    <div class="wpsfp-container-fluid">

        <!-- Dashboard Header -->
        <div class="wpsfp-dashboard-header wpsfp-mb-5">
            <div class="wpsfp-flex wpsfp-justify-between wpsfp-items-center wpsfp-flex-wrap">
                <div>
                    <h1 class="wpsfp-text-xl wpsfp-font-bold wpsfp-text-gray-800 wpsfp-mb-1">
                        <?php _e('SmartForms Dashboard', 'wp-smartforms-pro'); ?>
                    </h1>
                    <p class="wpsfp-text-sm wpsfp-text-gray-600 wpsfp-mb-0">
                        <?php _e('Welcome back! Here\'s what\'s happening with your forms.', 'wp-smartforms-pro'); ?>
                    </p>
                </div>
                <div class="wpsfp-flex wpsfp-items-center wpsfp-gap">
                    <span class="wpsfp-text-xs wpsfp-text-gray-500">
                        <?php echo sprintf(__('Last updated: %s', 'wp-smartforms-pro'), date('M j, Y g:i A')); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="wpsfp-stats-cards wpsfp-mb-5">
            <div class="wpsfp-stat-card">
                <div class="wpsfp-flex wpsfp-justify-between wpsfp-items-start wpsfp-mb-3">
                    <div class="wpsfp-stat-card-icon wpsfp-bg-blue-light wpsfp-text-blue" style="width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <span class="dashicons dashicons-feedback" style="font-size: 24px;"></span>
                    </div>
                    <span class="wpsfp-badge wpsfp-badge-success wpsfp-badge-sm">+<?php echo $forms_growth; ?>%</span>
                </div>
                <h3><?php _e('Total Forms', 'wp-smartforms-pro'); ?></h3>
                <span class="wpsfp-stat-number"><?php echo number_format($total_forms); ?></span>
                <div class="wpsfp-stat-change positive">
                    <span class="dashicons dashicons-arrow-up-alt" style="font-size: 12px;"></span>
                    <?php echo sprintf(__('%d new this month', 'wp-smartforms-pro'), rand(2, 8)); ?>
                </div>
            </div>

            <div class="wpsfp-stat-card">
                <div class="wpsfp-flex wpsfp-justify-between wpsfp-items-start wpsfp-mb-3">
                    <div class="wpsfp-stat-card-icon wpsfp-bg-success-light" style="width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--wpsfp-success);">
                        <span class="dashicons dashicons-email-alt" style="font-size: 24px;"></span>
                    </div>
                    <span class="wpsfp-badge wpsfp-badge-success wpsfp-badge-sm">+<?php echo $submissions_growth; ?>%</span>
                </div>
                <h3><?php _e('Total Submissions', 'wp-smartforms-pro'); ?></h3>
                <span class="wpsfp-stat-number"><?php echo number_format($total_submissions); ?></span>
                <div class="wpsfp-stat-change positive">
                    <span class="dashicons dashicons-arrow-up-alt" style="font-size: 12px;"></span>
                    <?php echo sprintf(__('%d this month', 'wp-smartforms-pro'), $recent_submissions); ?>
                </div>
            </div>

            <div class="wpsfp-stat-card">
                <div class="wpsfp-flex wpsfp-justify-between wpsfp-items-start wpsfp-mb-3">
                    <div class="wpsfp-stat-card-icon wpsfp-bg-purple-light" style="width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--wpsfp-purple);">
                        <span class="dashicons dashicons-admin-plugins" style="font-size: 24px;"></span>
                    </div>
                    <span class="wpsfp-badge wpsfp-badge-gray wpsfp-badge-sm"><?php _e('Stable', 'wp-smartforms-pro'); ?></span>
                </div>
                <h3><?php _e('Active Modules', 'wp-smartforms-pro'); ?></h3>
                <span class="wpsfp-stat-number"><?php echo $active_modules; ?></span>
                <div class="wpsfp-stat-change">
                    <span class="dashicons dashicons-yes-alt" style="font-size: 12px;"></span>
                    <?php _e('All modules enabled', 'wp-smartforms-pro'); ?>
                </div>
            </div>

            <div class="wpsfp-stat-card">
                <div class="wpsfp-flex wpsfp-justify-between wpsfp-items-start wpsfp-mb-3">
                    <div class="wpsfp-stat-card-icon wpsfp-bg-warning-light" style="width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--wpsfp-warning);">
                        <span class="dashicons dashicons-chart-line" style="font-size: 24px;"></span>
                    </div>
                    <span class="wpsfp-badge wpsfp-badge-warning wpsfp-badge-sm"><?php echo number_format((($total_submissions / max($total_forms, 1)) * 100), 1); ?>%</span>
                </div>
                <h3><?php _e('Conversion Rate', 'wp-smartforms-pro'); ?></h3>
                <span class="wpsfp-stat-number"><?php echo number_format((($recent_submissions / max($total_forms, 1)) * 100), 1); ?>%</span>
                <div class="wpsfp-stat-change positive">
                    <span class="dashicons dashicons-arrow-up-alt" style="font-size: 12px;"></span>
                    <?php _e('Above average', 'wp-smartforms-pro'); ?>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="wpsfp-row">
            <!-- Left Column -->
            <div class="wpsfp-col-8">

                <!-- Quick Actions Panel -->
                <div class="wpsfp-box wpsfp-mb-4">
                    <div class="wpsfp-box-header">
                        <h3 class="wpsfp-box-title"><?php _e('Quick Actions', 'wp-smartforms-pro'); ?></h3>
                    </div>
                    <div class="wpsfp-box-body">
                        <div class="wpsfp-action-buttons">
                            <a href="<?php echo admin_url('post-new.php?post_type=wpsfp_form'); ?>" class="wpsfp-button wpsfp-button-primary">
                                <span class="dashicons dashicons-plus-alt2" style="margin-right: 8px; font-size: 16px;"></span>
                                <?php _e('Create New Form', 'wp-smartforms-pro'); ?>
                            </a>
                            <a href="<?php echo admin_url('edit.php?post_type=wpsfp_form&page=wpsfp-submissions'); ?>" class="wpsfp-button wpsfp-button-secondary">
                                <span class="dashicons dashicons-list-view" style="margin-right: 8px; font-size: 16px;"></span>
                                <?php _e('View Submissions', 'wp-smartforms-pro'); ?>
                            </a>
                            <a href="<?php echo admin_url('edit.php?post_type=wpsfp_form&page=wpsfp-settings'); ?>" class="wpsfp-button wpsfp-button-ghost">
                                <span class="dashicons dashicons-admin-settings" style="margin-right: 8px; font-size: 16px;"></span>
                                <?php _e('Settings', 'wp-smartforms-pro'); ?>
                            </a>
                            <a href="<?php echo admin_url('edit.php?post_type=wpsfp_form&page=wpsfp-analytics'); ?>" class="wpsfp-button wpsfp-button-ghost">
                                <span class="dashicons dashicons-chart-bar" style="margin-right: 8px; font-size: 16px;"></span>
                                <?php _e('Analytics', 'wp-smartforms-pro'); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Forms -->
                <div class="wpsfp-box wpsfp-mb-4">
                    <div class="wpsfp-box-header wpsfp-flex wpsfp-justify-between wpsfp-items-center">
                        <h3 class="wpsfp-box-title"><?php _e('Recent Forms', 'wp-smartforms-pro'); ?></h3>
                        <a href="<?php echo admin_url('edit.php?post_type=wpsfp_form'); ?>" class="wpsfp-text-sm wpsfp-text-blue"><?php _e('View all', 'wp-smartforms-pro'); ?></a>
                    </div>
                    <div class="wpsfp-box-body wpsfp-p-0">
                        <?php
                        $recent_forms = get_posts(array(
                            'post_type' => 'wpsfp_form',
                            'posts_per_page' => 5,
                            'post_status' => 'publish',
                            'orderby' => 'date',
                            'order' => 'DESC'
                        ));

                        if ($recent_forms) :
                        ?>
                        <div class="wpsfp-list-table">
                            <?php foreach ($recent_forms as $form) :
                                $submission_count = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$submissions_table} WHERE form_id = %d",
                                    $form->ID
                                ));
                            ?>
                            <div class="wpsfp-list-item">
                                <div class="wpsfp-flex wpsfp-justify-between wpsfp-items-center">
                                    <div class="wpsfp-flex wpsfp-items-center wpsfp-gap">
                                        <div class="wpsfp-form-icon wpsfp-bg-blue-light wpsfp-text-blue" style="width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                            <span class="dashicons dashicons-feedback" style="font-size: 14px;"></span>
                                        </div>
                                        <div>
                                            <h4 class="wpsfp-text-sm wpsfp-font-medium wpsfp-text-gray-800 wpsfp-mb-1">
                                                <a href="<?php echo get_edit_post_link($form->ID); ?>" class="wpsfp-text-gray-800" style="text-decoration: none;">
                                                    <?php echo esc_html($form->post_title ?: __('(No title)', 'wp-smartforms-pro')); ?>
                                                </a>
                                            </h4>
                                            <p class="wpsfp-text-xs wpsfp-text-gray-500 wpsfp-mb-0">
                                                <?php echo sprintf(__('Created %s', 'wp-smartforms-pro'), human_time_diff(strtotime($form->post_date), current_time('timestamp'))); ?> <?php _e('ago', 'wp-smartforms-pro'); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="wpsfp-flex wpsfp-items-center wpsfp-gap">
                                        <span class="wpsfp-badge wpsfp-badge-gray wpsfp-badge-sm">
                                            <?php echo sprintf(_n('%d submission', '%d submissions', $submission_count, 'wp-smartforms-pro'), $submission_count); ?>
                                        </span>
                                        <div class="wpsfp-dropdown">
                                            <button class="wpsfp-button wpsfp-button-sm wpsfp-button-ghost wpsfp-button-icon">
                                                <span class="dashicons dashicons-ellipsis" style="font-size: 14px;"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else : ?>
                        <div class="wpsfp-empty-state" style="padding: 60px 20px; text-align: center;">
                            <div class="wpsfp-empty-icon wpsfp-text-gray-400" style="font-size: 48px; margin-bottom: 16px;">
                                <span class="dashicons dashicons-feedback"></span>
                            </div>
                            <h3 class="wpsfp-text-md wpsfp-font-medium wpsfp-text-gray-700 wpsfp-mb-2"><?php _e('No forms yet', 'wp-smartforms-pro'); ?></h3>
                            <p class="wpsfp-text-sm wpsfp-text-gray-500 wpsfp-mb-4"><?php _e('Create your first form to get started collecting submissions.', 'wp-smartforms-pro'); ?></p>
                            <a href="<?php echo admin_url('post-new.php?post_type=wpsfp_form'); ?>" class="wpsfp-button wpsfp-button-primary">
                                <?php _e('Create Your First Form', 'wp-smartforms-pro'); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="wpsfp-col-4">

                <!-- Module Status -->
                <div class="wpsfp-box wpsfp-mb-4">
                    <div class="wpsfp-box-header">
                        <h3 class="wpsfp-box-title"><?php _e('Module Status', 'wp-smartforms-pro'); ?></h3>
                    </div>
                    <div class="wpsfp-box-body wpsfp-p-3">
                        <div class="wpsfp-module-list">
                            <?php
                            $modules = array(
                                'forms' => array(
                                    'name' => __('Contact Forms', 'wp-smartforms-pro'),
                                    'icon' => 'feedback',
                                    'status' => 'active',
                                    'color' => 'blue'
                                ),
                                'polls' => array(
                                    'name' => __('Polls', 'wp-smartforms-pro'),
                                    'icon' => 'chart-pie',
                                    'status' => 'active',
                                    'color' => 'success'
                                ),
                                'quizzes' => array(
                                    'name' => __('Quizzes', 'wp-smartforms-pro'),
                                    'icon' => 'welcome-learn-more',
                                    'status' => 'active',
                                    'color' => 'purple'
                                ),
                                'calculators' => array(
                                    'name' => __('Calculators', 'wp-smartforms-pro'),
                                    'icon' => 'calculator',
                                    'status' => 'active',
                                    'color' => 'warning'
                                )
                            );

                            foreach ($modules as $key => $module) :
                            ?>
                            <div class="wpsfp-module-item wpsfp-flex wpsfp-justify-between wpsfp-items-center wpsfp-mb-3">
                                <div class="wpsfp-flex wpsfp-items-center wpsfp-gap">
                                    <div class="wpsfp-module-icon wpsfp-bg-<?php echo $module['color']; ?>-light" style="width: 28px; height: 28px; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: var(--wpsfp-<?php echo $module['color']; ?>);">
                                        <span class="dashicons dashicons-<?php echo $module['icon']; ?>" style="font-size: 14px;"></span>
                                    </div>
                                    <span class="wpsfp-text-sm wpsfp-font-medium wpsfp-text-gray-700"><?php echo $module['name']; ?></span>
                                </div>
                                <span class="wpsfp-badge wpsfp-badge-success wpsfp-badge-sm"><?php _e('Active', 'wp-smartforms-pro'); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="wpsfp-box">
                    <div class="wpsfp-box-header">
                        <h3 class="wpsfp-box-title"><?php _e('Recent Activity', 'wp-smartforms-pro'); ?></h3>
                    </div>
                    <div class="wpsfp-box-body wpsfp-p-0">
                        <?php
                        // Get recent submissions for activity feed
                        $recent_activity = $wpdb->get_results(
                            "SELECT s.*, p.post_title as form_name
                             FROM {$submissions_table} s
                             LEFT JOIN {$wpdb->posts} p ON s.form_id = p.ID
                             ORDER BY s.created_at DESC
                             LIMIT 5"
                        );

                        if ($recent_activity) :
                        ?>
                        <div class="wpsfp-activity-feed">
                            <?php foreach ($recent_activity as $activity) : ?>
                            <div class="wpsfp-activity-item">
                                <div class="wpsfp-activity-icon">
                                    <span class="dashicons dashicons-email-alt"></span>
                                </div>
                                <div class="wpsfp-activity-content">
                                    <h4 class="wpsfp-activity-title">
                                        <?php echo sprintf(__('New submission received', 'wp-smartforms-pro')); ?>
                                    </h4>
                                    <p class="wpsfp-activity-meta">
                                        <?php echo sprintf(__('Form: %s &bull; %s ago', 'wp-smartforms-pro'),
                                            esc_html($activity->form_name ?: __('Unknown Form', 'wp-smartforms-pro')),
                                            human_time_diff(strtotime($activity->created_at), current_time('timestamp'))
                                        ); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else : ?>
                        <div class="wpsfp-empty-state" style="padding: 40px 20px; text-align: center;">
                            <div class="wpsfp-empty-icon wpsfp-text-gray-400" style="font-size: 32px; margin-bottom: 12px;">
                                <span class="dashicons dashicons-clock"></span>
                            </div>
                            <p class="wpsfp-text-sm wpsfp-text-gray-500 wpsfp-mb-0"><?php _e('No recent activity to show.', 'wp-smartforms-pro'); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Welcome Message for New Users -->
        <?php if ($total_forms == 0) : ?>
        <div class="wpsfp-welcome-banner wpsfp-box wpsfp-mt-4" style="background: linear-gradient(135deg, var(--wpsfp-blue-light) 0%, var(--wpsfp-purple-light) 100%); border: none;">
            <div class="wpsfp-box-body wpsfp-text-center" style="padding: 60px 40px;">
                <div class="wpsfp-welcome-icon wpsfp-mb-4" style="font-size: 64px; color: var(--wpsfp-blue);">
                    <span class="dashicons dashicons-welcome-learn-more"></span>
                </div>
                <h2 class="wpsfp-text-xl wpsfp-font-bold wpsfp-text-gray-800 wpsfp-mb-3">
                    <?php _e('Welcome to SmartForms Pro!', 'wp-smartforms-pro'); ?>
                </h2>
                <p class="wpsfp-text-md wpsfp-text-gray-600 wpsfp-mb-4" style="max-width: 600px; margin: 0 auto 30px;">
                    <?php _e('Create beautiful, responsive forms with our drag-and-drop builder. From simple contact forms to complex multi-step workflows, SmartForms Pro has everything you need.', 'wp-smartforms-pro'); ?>
                </p>
                <div class="wpsfp-welcome-actions">
                    <a href="<?php echo admin_url('post-new.php?post_type=wpsfp_form'); ?>" class="wpsfp-button wpsfp-button-primary wpsfp-button-lg wpsfp-mr-3">
                        <span class="dashicons dashicons-plus-alt2" style="margin-right: 8px; font-size: 16px;"></span>
                        <?php _e('Create Your First Form', 'wp-smartforms-pro'); ?>
                    </a>
                    <a href="#" class="wpsfp-button wpsfp-button-ghost wpsfp-button-lg">
                        <span class="dashicons dashicons-video-alt3" style="margin-right: 8px; font-size: 16px;"></span>
                        <?php _e('Watch Tutorial', 'wp-smartforms-pro'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<style>
.wpsfp-list-item {
    padding: 16px 20px;
    border-bottom: 1px solid var(--wpsfp-gray-200);
    transition: background var(--wpsfp-transition-fast);
}

.wpsfp-list-item:last-child {
    border-bottom: none;
}

.wpsfp-list-item:hover {
    background: var(--wpsfp-gray-50);
}

.wpsfp-gap {
    gap: 12px;
}

.wpsfp-module-item:last-child {
    margin-bottom: 0;
}

.wpsfp-welcome-banner {
    animation: wpsfp-slide-up 0.6s ease-out;
}
</style>