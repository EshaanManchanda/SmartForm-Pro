<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Quizzes Module - Knowledge and personality quizzes
 */
class WPSFP_Quizzes_Module extends WPSFP_Module_Base {

    public function __construct() {
        parent::__construct('quiz', 'Quizzes', 'quiz');

        // Add quiz-specific hooks
        add_action('wp_ajax_wpsfp_submit_quiz', array($this, 'ajax_submit_quiz'));
        add_action('wp_ajax_nopriv_wpsfp_submit_quiz', array($this, 'ajax_submit_quiz'));
        add_action('wp_ajax_wpsfp_get_quiz_results', array($this, 'ajax_get_quiz_results'));
    }

    public function builder_callback($post) {
        wp_nonce_field('wpsfp_quiz_meta_box', 'quiz_meta_box_nonce');

        $quiz_config = $this->get_module_config($post->ID);
        if (empty($quiz_config)) {
            $quiz_config = json_encode(array(
                'quiz_type' => 'knowledge', // knowledge, personality
                'title' => '',
                'description' => '',
                'questions' => array(),
                'results' => array(),
                'settings' => array(
                    'show_correct_answers' => true,
                    'show_score' => true,
                    'passing_score' => 70,
                    'randomize_questions' => false,
                    'randomize_answers' => false,
                    'time_limit' => 0, // 0 = no limit
                    'retake_allowed' => true,
                    'show_results_immediately' => true,
                    'collect_user_info' => false
                )
            ));
        }
        ?>
        <div id="wpsfp-quiz-builder" class="wpsfp-builder-container" data-quiz-config="<?php echo esc_attr($quiz_config); ?>">

            <!-- Quiz Builder Header -->
            <div class="wpsfp-builder-header">
                <div class="wpsfp-builder-tabs">
                    <button type="button" class="wpsfp-tab-button active" data-tab="build"><?php _e('Build', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="questions"><?php _e('Questions', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="results"><?php _e('Results', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="settings"><?php _e('Settings', 'wp-smartforms-pro'); ?></button>
                </div>
                <div class="wpsfp-builder-actions">
                    <button type="button" class="wpsfp-preview-btn button"><?php _e('Preview', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-save-btn button button-primary"><?php _e('Save', 'wp-smartforms-pro'); ?></button>
                </div>
            </div>

            <!-- Build Tab -->
            <div class="wpsfp-tab-content active" id="wpsfp-tab-build">
                <div class="wpsfp-quiz-setup">

                    <!-- Quiz Type Selection -->
                    <div class="wpsfp-quiz-type-section">
                        <h3><?php _e('Quiz Type', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-quiz-type-options">
                            <div class="wpsfp-quiz-type-option" data-type="knowledge">
                                <div class="wpsfp-option-icon">
                                    <span class="dashicons dashicons-book-alt"></span>
                                </div>
                                <h4><?php _e('Knowledge Quiz', 'wp-smartforms-pro'); ?></h4>
                                <p><?php _e('Test knowledge with right/wrong answers and scoring', 'wp-smartforms-pro'); ?></p>
                                <label>
                                    <input type="radio" name="quiz_type" value="knowledge" />
                                    <?php _e('Select', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>
                            <div class="wpsfp-quiz-type-option" data-type="personality">
                                <div class="wpsfp-option-icon">
                                    <span class="dashicons dashicons-smiley"></span>
                                </div>
                                <h4><?php _e('Personality Quiz', 'wp-smartforms-pro'); ?></h4>
                                <p><?php _e('Fun quizzes with personality-based results (no right/wrong)', 'wp-smartforms-pro'); ?></p>
                                <label>
                                    <input type="radio" name="quiz_type" value="personality" />
                                    <?php _e('Select', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Quiz Basic Info -->
                    <div class="wpsfp-quiz-info-section">
                        <h3><?php _e('Quiz Information', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-form-group">
                            <label for="wpsfp_quiz_title"><?php _e('Quiz Title', 'wp-smartforms-pro'); ?></label>
                            <input type="text" id="wpsfp_quiz_title" class="wpsfp-quiz-title" placeholder="<?php _e('Enter quiz title...', 'wp-smartforms-pro'); ?>" />
                        </div>
                        <div class="wpsfp-form-group">
                            <label for="wpsfp_quiz_description"><?php _e('Description', 'wp-smartforms-pro'); ?></label>
                            <textarea id="wpsfp_quiz_description" class="wpsfp-quiz-description" placeholder="<?php _e('Add a description for your quiz...', 'wp-smartforms-pro'); ?>"></textarea>
                        </div>
                    </div>

                    <!-- Quiz Templates -->
                    <div class="wpsfp-quiz-templates-section">
                        <h3><?php _e('Quick Start Templates', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-quiz-templates">
                            <div class="wpsfp-template-item" data-template="trivia">
                                <h4><?php _e('Trivia Quiz', 'wp-smartforms-pro'); ?></h4>
                                <p><?php _e('General knowledge trivia with multiple choice questions', 'wp-smartforms-pro'); ?></p>
                                <button type="button" class="button wpsfp-use-template"><?php _e('Use Template', 'wp-smartforms-pro'); ?></button>
                            </div>
                            <div class="wpsfp-template-item" data-template="personality">
                                <h4><?php _e('Personality Test', 'wp-smartforms-pro'); ?></h4>
                                <p><?php _e('Fun personality quiz to categorize users', 'wp-smartforms-pro'); ?></p>
                                <button type="button" class="button wpsfp-use-template"><?php _e('Use Template', 'wp-smartforms-pro'); ?></button>
                            </div>
                            <div class="wpsfp-template-item" data-template="assessment">
                                <h4><?php _e('Skills Assessment', 'wp-smartforms-pro'); ?></h4>
                                <p><?php _e('Professional skills assessment with detailed scoring', 'wp-smartforms-pro'); ?></p>
                                <button type="button" class="button wpsfp-use-template"><?php _e('Use Template', 'wp-smartforms-pro'); ?></button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Questions Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-questions">
                <div class="wpsfp-questions-builder">
                    <div class="wpsfp-questions-header">
                        <h3><?php _e('Quiz Questions', 'wp-smartforms-pro'); ?></h3>
                        <button type="button" class="button wpsfp-add-question"><?php _e('Add Question', 'wp-smartforms-pro'); ?></button>
                    </div>

                    <div class="wpsfp-questions-list" id="wpsfp-questions-list">
                        <!-- Questions will be populated here -->
                    </div>

                    <!-- Question Types Modal -->
                    <div class="wpsfp-question-types-modal" id="wpsfp-question-types-modal" style="display: none;">
                        <div class="wpsfp-modal-content">
                            <div class="wpsfp-modal-header">
                                <h3><?php _e('Choose Question Type', 'wp-smartforms-pro'); ?></h3>
                                <button type="button" class="wpsfp-modal-close">&times;</button>
                            </div>
                            <div class="wpsfp-question-types">
                                <div class="wpsfp-question-type" data-type="multiple_choice">
                                    <span class="dashicons dashicons-marker"></span>
                                    <h4><?php _e('Multiple Choice', 'wp-smartforms-pro'); ?></h4>
                                    <p><?php _e('Single correct answer from multiple options', 'wp-smartforms-pro'); ?></p>
                                </div>
                                <div class="wpsfp-question-type" data-type="multiple_select">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <h4><?php _e('Multiple Select', 'wp-smartforms-pro'); ?></h4>
                                    <p><?php _e('Multiple correct answers', 'wp-smartforms-pro'); ?></p>
                                </div>
                                <div class="wpsfp-question-type" data-type="true_false">
                                    <span class="dashicons dashicons-thumbs-up"></span>
                                    <h4><?php _e('True/False', 'wp-smartforms-pro'); ?></h4>
                                    <p><?php _e('Simple true or false question', 'wp-smartforms-pro'); ?></p>
                                </div>
                                <div class="wpsfp-question-type" data-type="text_input">
                                    <span class="dashicons dashicons-edit"></span>
                                    <h4><?php _e('Text Input', 'wp-smartforms-pro'); ?></h4>
                                    <p><?php _e('Open text answer', 'wp-smartforms-pro'); ?></p>
                                </div>
                                <div class="wpsfp-question-type" data-type="rating">
                                    <span class="dashicons dashicons-star-filled"></span>
                                    <h4><?php _e('Rating Scale', 'wp-smartforms-pro'); ?></h4>
                                    <p><?php _e('1-5 or 1-10 rating scale', 'wp-smartforms-pro'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-results">
                <div class="wpsfp-quiz-results-config">
                    <h3><?php _e('Quiz Results Configuration', 'wp-smartforms-pro'); ?></h3>

                    <!-- Knowledge Quiz Results -->
                    <div class="wpsfp-knowledge-results" id="wpsfp-knowledge-results" style="display: none;">
                        <div class="wpsfp-score-ranges">
                            <h4><?php _e('Score Ranges', 'wp-smartforms-pro'); ?></h4>
                            <div class="wpsfp-score-range-list" id="wpsfp-score-ranges">
                                <!-- Score ranges will be populated here -->
                            </div>
                            <button type="button" class="button wpsfp-add-score-range"><?php _e('Add Score Range', 'wp-smartforms-pro'); ?></button>
                        </div>
                    </div>

                    <!-- Personality Quiz Results -->
                    <div class="wpsfp-personality-results" id="wpsfp-personality-results" style="display: none;">
                        <div class="wpsfp-personality-types">
                            <h4><?php _e('Personality Types', 'wp-smartforms-pro'); ?></h4>
                            <div class="wpsfp-personality-list" id="wpsfp-personality-types">
                                <!-- Personality types will be populated here -->
                            </div>
                            <button type="button" class="button wpsfp-add-personality"><?php _e('Add Personality Type', 'wp-smartforms-pro'); ?></button>
                        </div>
                    </div>

                    <!-- Results Analytics -->
                    <div class="wpsfp-results-analytics">
                        <h4><?php _e('Results Analytics', 'wp-smartforms-pro'); ?></h4>
                        <div class="wpsfp-analytics-summary">
                            <div class="wpsfp-stat-box">
                                <div class="wpsfp-stat-number" id="wpsfp-total-submissions">0</div>
                                <div class="wpsfp-stat-label"><?php _e('Total Submissions', 'wp-smartforms-pro'); ?></div>
                            </div>
                            <div class="wpsfp-stat-box">
                                <div class="wpsfp-stat-number" id="wpsfp-average-score">0</div>
                                <div class="wpsfp-stat-label"><?php _e('Average Score', 'wp-smartforms-pro'); ?></div>
                            </div>
                            <div class="wpsfp-stat-box">
                                <div class="wpsfp-stat-number" id="wpsfp-completion-rate">0%</div>
                                <div class="wpsfp-stat-label"><?php _e('Completion Rate', 'wp-smartforms-pro'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-settings">
                <div class="wpsfp-quiz-settings">
                    <h3><?php _e('Quiz Settings', 'wp-smartforms-pro'); ?></h3>

                    <div class="wpsfp-settings-grid">
                        <div class="wpsfp-settings-column">
                            <h4><?php _e('Display Settings', 'wp-smartforms-pro'); ?></h4>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_show_correct_answers" />
                                    <?php _e('Show Correct Answers', 'wp-smartforms-pro'); ?>
                                </label>
                                <p class="description"><?php _e('Display correct answers after submission', 'wp-smartforms-pro'); ?></p>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_show_score" />
                                    <?php _e('Show Score', 'wp-smartforms-pro'); ?>
                                </label>
                                <p class="description"><?php _e('Display score/percentage to users', 'wp-smartforms-pro'); ?></p>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_show_results_immediately" />
                                    <?php _e('Show Results Immediately', 'wp-smartforms-pro'); ?>
                                </label>
                                <p class="description"><?php _e('Show results right after submission', 'wp-smartforms-pro'); ?></p>
                            </div>
                        </div>

                        <div class="wpsfp-settings-column">
                            <h4><?php _e('Quiz Behavior', 'wp-smartforms-pro'); ?></h4>

                            <div class="wpsfp-form-group">
                                <label for="wpsfp_passing_score"><?php _e('Passing Score (%)', 'wp-smartforms-pro'); ?></label>
                                <input type="number" id="wpsfp_passing_score" min="0" max="100" />
                            </div>

                            <div class="wpsfp-form-group">
                                <label for="wpsfp_time_limit"><?php _e('Time Limit (minutes)', 'wp-smartforms-pro'); ?></label>
                                <input type="number" id="wpsfp_time_limit" min="0" />
                                <p class="description"><?php _e('0 = no time limit', 'wp-smartforms-pro'); ?></p>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_retake_allowed" />
                                    <?php _e('Allow Retakes', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_randomize_questions" />
                                    <?php _e('Randomize Questions', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_randomize_answers" />
                                    <?php _e('Randomize Answer Options', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>
                        </div>

                        <div class="wpsfp-settings-column">
                            <h4><?php _e('Data Collection', 'wp-smartforms-pro'); ?></h4>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_collect_user_info" />
                                    <?php _e('Collect User Information', 'wp-smartforms-pro'); ?>
                                </label>
                                <p class="description"><?php _e('Ask for name and email before quiz', 'wp-smartforms-pro'); ?></p>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_require_login" />
                                    <?php _e('Require Login', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_enable_social_sharing" />
                                    <?php _e('Enable Social Sharing', 'wp-smartforms-pro'); ?>
                                </label>
                                <p class="description"><?php _e('Allow users to share results on social media', 'wp-smartforms-pro'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hidden field to store quiz config -->
            <textarea name="wpsfp_quiz_config" id="wpsfp_quiz_config" style="display: none;"><?php echo esc_textarea($quiz_config); ?></textarea>
        </div>
        <?php
    }

    public function settings_callback($post) {
        $settings = $this->get_module_settings($post->ID);
        if (empty($settings)) {
            $settings = array(
                'quiz_status' => 'active',
                'access_control' => array(
                    'require_login' => false,
                    'allowed_user_roles' => array(),
                    'attempt_limit' => 0 // 0 = unlimited
                ),
                'schedule' => array(
                    'enabled' => false,
                    'start_date' => '',
                    'end_date' => ''
                )
            );
        }
        ?>
        <div class="wpsfp-quiz-settings">
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="wpsfp_quiz_status"><?php _e('Quiz Status', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <select name="wpsfp_settings[quiz_status]" id="wpsfp_quiz_status">
                            <option value="active" <?php selected($settings['quiz_status'], 'active'); ?>><?php _e('Active', 'wp-smartforms-pro'); ?></option>
                            <option value="closed" <?php selected($settings['quiz_status'], 'closed'); ?>><?php _e('Closed', 'wp-smartforms-pro'); ?></option>
                            <option value="draft" <?php selected($settings['quiz_status'], 'draft'); ?>><?php _e('Draft', 'wp-smartforms-pro'); ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_attempt_limit"><?php _e('Attempt Limit', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="wpsfp_settings[access_control][attempt_limit]" id="wpsfp_attempt_limit" value="<?php echo intval($settings['access_control']['attempt_limit'] ?? 0); ?>" min="0" />
                        <p class="description"><?php _e('Maximum attempts per user (0 = unlimited)', 'wp-smartforms-pro'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_require_login"><?php _e('Access Control', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="wpsfp_settings[access_control][require_login]" id="wpsfp_require_login" value="1" <?php checked(!empty($settings['access_control']['require_login'])); ?> />
                            <?php _e('Require login to take quiz', 'wp-smartforms-pro'); ?>
                        </label>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_enable_schedule"><?php _e('Schedule Quiz', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="wpsfp_settings[schedule][enabled]" id="wpsfp_enable_schedule" value="1" <?php checked(!empty($settings['schedule']['enabled'])); ?> />
                        <p class="description"><?php _e('Show quiz only between specific dates', 'wp-smartforms-pro'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    public function save_module_data($post_id) {
        if (isset($_POST['wpsfp_quiz_config'])) {
            $this->save_module_config($post_id, sanitize_textarea_field($_POST['wpsfp_quiz_config']));
        }

        if (isset($_POST['wpsfp_settings'])) {
            $settings = $this->sanitize_array($_POST['wpsfp_settings']);
            $this->save_module_settings($post_id, $settings);
        }
    }

    private function sanitize_array($array) {
        $sanitized = array();
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $sanitized[sanitize_key($key)] = $this->sanitize_array($value);
            } else {
                $sanitized[sanitize_key($key)] = sanitize_text_field($value);
            }
        }
        return $sanitized;
    }

    public function get_submission_count($post_id) {
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_quiz_submissions';

        // Create table if it doesn't exist
        $this->create_submissions_table();

        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $submissions_table WHERE quiz_id = %d",
            $post_id
        )));
    }

    public function get_status_badge($post_id) {
        $settings = $this->get_module_settings($post_id);
        $status = $settings['quiz_status'] ?? 'active';

        $badges = array(
            'active' => '<span class="wpsfp-status-badge wpsfp-status-active">Active</span>',
            'closed' => '<span class="wpsfp-status-badge wpsfp-status-closed">Closed</span>',
            'draft' => '<span class="wpsfp-status-badge wpsfp-status-draft">Draft</span>',
        );

        return $badges[$status] ?? $badges['active'];
    }

    public function render_module($module_id, $attributes = array()) {
        $quiz = get_post($module_id);

        if (!$quiz || $quiz->post_type !== $this->post_type || $quiz->post_status !== 'publish') {
            return '<p>' . __('Quiz not found or not published.', 'wp-smartforms-pro') . '</p>';
        }

        $config = json_decode($this->get_module_config($module_id), true);
        $settings = $this->get_module_settings($module_id);

        if (!$config) {
            return '<p>' . __('Quiz configuration not found.', 'wp-smartforms-pro') . '</p>';
        }

        // Check if quiz is active
        if (isset($settings['quiz_status']) && $settings['quiz_status'] !== 'active') {
            return '<p>' . __('This quiz is currently unavailable.', 'wp-smartforms-pro') . '</p>';
        }

        $this->increment_views($module_id);

        return $this->render_quiz_form($module_id, $config, $attributes);
    }

    private function render_quiz_form($quiz_id, $config, $attributes) {
        $extra_classes = $attributes['class'] ?? '';

        ob_start();
        ?>
        <div class="wpsfp-quiz wpsfp-quiz-<?php echo $quiz_id; ?> <?php echo esc_attr($extra_classes); ?>" data-quiz-id="<?php echo $quiz_id; ?>">

            <!-- Quiz Header -->
            <div class="wpsfp-quiz-header">
                <?php if (!empty($config['title'])): ?>
                    <h2 class="wpsfp-quiz-title"><?php echo esc_html($config['title']); ?></h2>
                <?php endif; ?>

                <?php if (!empty($config['description'])): ?>
                    <div class="wpsfp-quiz-description"><?php echo esc_html($config['description']); ?></div>
                <?php endif; ?>

                <div class="wpsfp-quiz-meta">
                    <?php if (!empty($config['settings']['time_limit'])): ?>
                        <span class="wpsfp-quiz-time">
                            <span class="dashicons dashicons-clock"></span>
                            <?php printf(__('Time Limit: %d minutes', 'wp-smartforms-pro'), $config['settings']['time_limit']); ?>
                        </span>
                    <?php endif; ?>

                    <span class="wpsfp-quiz-questions-count">
                        <span class="dashicons dashicons-list-view"></span>
                        <?php printf(__('%d Questions', 'wp-smartforms-pro'), count($config['questions'])); ?>
                    </span>
                </div>
            </div>

            <!-- Quiz Form -->
            <form class="wpsfp-quiz-form" data-quiz-id="<?php echo $quiz_id; ?>" data-quiz-type="<?php echo esc_attr($config['quiz_type']); ?>">
                <?php wp_nonce_field('wpsfp_quiz_submit', 'wpsfp_quiz_nonce'); ?>

                <!-- User Info Collection (if enabled) -->
                <?php if (!empty($config['settings']['collect_user_info']) && !is_user_logged_in()): ?>
                    <div class="wpsfp-quiz-user-info">
                        <h3><?php _e('Before we start...', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-form-row">
                            <div class="wpsfp-form-group">
                                <label for="wpsfp_user_name"><?php _e('Your Name', 'wp-smartforms-pro'); ?></label>
                                <input type="text" id="wpsfp_user_name" name="user_name" required />
                            </div>
                            <div class="wpsfp-form-group">
                                <label for="wpsfp_user_email"><?php _e('Your Email', 'wp-smartforms-pro'); ?></label>
                                <input type="email" id="wpsfp_user_email" name="user_email" required />
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quiz Questions -->
                <div class="wpsfp-quiz-questions">
                    <?php foreach ($config['questions'] as $index => $question): ?>
                        <div class="wpsfp-quiz-question" data-question-id="<?php echo $question['id']; ?>">
                            <div class="wpsfp-question-header">
                                <h3 class="wpsfp-question-title">
                                    <span class="wpsfp-question-number"><?php echo $index + 1; ?>.</span>
                                    <?php echo esc_html($question['title']); ?>
                                </h3>
                                <?php if (!empty($question['description'])): ?>
                                    <p class="wpsfp-question-description"><?php echo esc_html($question['description']); ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="wpsfp-question-answers">
                                <?php echo $this->render_question_answers($question); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Quiz Actions -->
                <div class="wpsfp-quiz-actions">
                    <button type="submit" class="wpsfp-quiz-submit-btn">
                        <?php _e('Submit Quiz', 'wp-smartforms-pro'); ?>
                    </button>
                </div>

                <!-- Progress Bar -->
                <?php if (count($config['questions']) > 1): ?>
                    <div class="wpsfp-quiz-progress">
                        <div class="wpsfp-progress-bar">
                            <div class="wpsfp-progress-fill" style="width: 0%"></div>
                        </div>
                        <span class="wpsfp-progress-text">0 / <?php echo count($config['questions']); ?> <?php _e('answered', 'wp-smartforms-pro'); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Timer (if enabled) -->
                <?php if (!empty($config['settings']['time_limit'])): ?>
                    <div class="wpsfp-quiz-timer">
                        <span class="dashicons dashicons-clock"></span>
                        <span id="wpsfp-timer-display"><?php echo $config['settings']['time_limit']; ?>:00</span>
                    </div>
                <?php endif; ?>

                <div class="wpsfp-quiz-messages"></div>
            </form>

        </div>
        <?php
        return ob_get_clean();
    }

    private function render_question_answers($question) {
        $html = '';

        switch ($question['type']) {
            case 'multiple_choice':
                foreach ($question['answers'] as $answer) {
                    $html .= '<label class="wpsfp-answer-option">';
                    $html .= '<input type="radio" name="question_' . $question['id'] . '" value="' . esc_attr($answer['id']) . '">';
                    $html .= '<span class="wpsfp-answer-text">' . esc_html($answer['text']) . '</span>';
                    $html .= '</label>';
                }
                break;

            case 'multiple_select':
                foreach ($question['answers'] as $answer) {
                    $html .= '<label class="wpsfp-answer-option">';
                    $html .= '<input type="checkbox" name="question_' . $question['id'] . '[]" value="' . esc_attr($answer['id']) . '">';
                    $html .= '<span class="wpsfp-answer-text">' . esc_html($answer['text']) . '</span>';
                    $html .= '</label>';
                }
                break;

            case 'true_false':
                $html .= '<label class="wpsfp-answer-option">';
                $html .= '<input type="radio" name="question_' . $question['id'] . '" value="true">';
                $html .= '<span class="wpsfp-answer-text">' . __('True', 'wp-smartforms-pro') . '</span>';
                $html .= '</label>';
                $html .= '<label class="wpsfp-answer-option">';
                $html .= '<input type="radio" name="question_' . $question['id'] . '" value="false">';
                $html .= '<span class="wpsfp-answer-text">' . __('False', 'wp-smartforms-pro') . '</span>';
                $html .= '</label>';
                break;

            case 'text_input':
                $html .= '<input type="text" name="question_' . $question['id'] . '" class="wpsfp-text-answer" placeholder="' . __('Enter your answer...', 'wp-smartforms-pro') . '">';
                break;

            case 'rating':
                $scale = $question['scale'] ?? 5;
                $html .= '<div class="wpsfp-rating-scale">';
                for ($i = 1; $i <= $scale; $i++) {
                    $html .= '<label class="wpsfp-rating-option">';
                    $html .= '<input type="radio" name="question_' . $question['id'] . '" value="' . $i . '">';
                    $html .= '<span class="wpsfp-rating-number">' . $i . '</span>';
                    $html .= '</label>';
                }
                $html .= '</div>';
                break;
        }

        return $html;
    }

    private function create_submissions_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpsfp_quiz_submissions';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            quiz_id bigint(20) NOT NULL,
            user_id bigint(20) DEFAULT 0,
            user_name varchar(255),
            user_email varchar(255),
            answers longtext,
            score decimal(5,2),
            max_score decimal(5,2),
            percentage decimal(5,2),
            result_type varchar(100),
            time_taken int(11),
            user_ip varchar(45),
            user_agent text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY quiz_id (quiz_id),
            KEY user_id (user_id),
            KEY user_email (user_email),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function ajax_submit_quiz() {
        check_ajax_referer('wpsfp_quiz_submit', 'nonce');

        $quiz_id = intval($_POST['quiz_id'] ?? 0);
        $answers = $_POST['answers'] ?? array();
        $user_name = sanitize_text_field($_POST['user_name'] ?? '');
        $user_email = sanitize_email($_POST['user_email'] ?? '');
        $time_taken = intval($_POST['time_taken'] ?? 0);

        if (!$quiz_id) {
            wp_send_json_error(__('Invalid quiz ID.', 'wp-smartforms-pro'));
        }

        $config = json_decode($this->get_module_config($quiz_id), true);
        if (!$config) {
            wp_send_json_error(__('Quiz configuration not found.', 'wp-smartforms-pro'));
        }

        // Calculate score and results
        $result = $this->calculate_quiz_result($config, $answers);

        // Save submission
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_quiz_submissions';
        $this->create_submissions_table();

        $submission_data = array(
            'quiz_id' => $quiz_id,
            'user_id' => is_user_logged_in() ? get_current_user_id() : 0,
            'user_name' => $user_name,
            'user_email' => $user_email,
            'answers' => json_encode($answers),
            'score' => $result['score'],
            'max_score' => $result['max_score'],
            'percentage' => $result['percentage'],
            'result_type' => $result['result_type'],
            'time_taken' => $time_taken,
            'user_ip' => $this->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        );

        $wpdb->insert($submissions_table, $submission_data);

        wp_send_json_success(array(
            'result' => $result,
            'show_results' => !empty($config['settings']['show_results_immediately'])
        ));
    }

    private function calculate_quiz_result($config, $answers) {
        if ($config['quiz_type'] === 'knowledge') {
            return $this->calculate_knowledge_score($config, $answers);
        } else {
            return $this->calculate_personality_result($config, $answers);
        }
    }

    private function calculate_knowledge_score($config, $answers) {
        $total_questions = count($config['questions']);
        $correct_answers = 0;

        foreach ($config['questions'] as $question) {
            $question_id = $question['id'];
            $user_answer = $answers[$question_id] ?? null;

            if ($this->is_answer_correct($question, $user_answer)) {
                $correct_answers++;
            }
        }

        $percentage = $total_questions > 0 ? round(($correct_answers / $total_questions) * 100, 2) : 0;

        // Determine result type based on score ranges
        $result_type = $this->get_score_range_result($config, $percentage);

        return array(
            'score' => $correct_answers,
            'max_score' => $total_questions,
            'percentage' => $percentage,
            'result_type' => $result_type,
            'correct_answers' => $correct_answers
        );
    }

    private function calculate_personality_result($config, $answers) {
        $personality_scores = array();

        // Initialize scores for each personality type
        foreach ($config['results'] as $result) {
            $personality_scores[$result['id']] = 0;
        }

        // Calculate scores based on answers
        foreach ($config['questions'] as $question) {
            $question_id = $question['id'];
            $user_answer = $answers[$question_id] ?? null;

            if ($user_answer) {
                // Find the selected answer and add its personality weights
                foreach ($question['answers'] as $answer) {
                    if ($answer['id'] == $user_answer) {
                        foreach ($answer['weights'] ?? array() as $personality_id => $weight) {
                            if (isset($personality_scores[$personality_id])) {
                                $personality_scores[$personality_id] += $weight;
                            }
                        }
                        break;
                    }
                }
            }
        }

        // Find the personality type with the highest score
        $max_score = max($personality_scores);
        $result_personality = array_search($max_score, $personality_scores);

        $result_type = '';
        foreach ($config['results'] as $result) {
            if ($result['id'] == $result_personality) {
                $result_type = $result['title'];
                break;
            }
        }

        return array(
            'score' => $max_score,
            'max_score' => 0,
            'percentage' => 0,
            'result_type' => $result_type,
            'personality_scores' => $personality_scores
        );
    }

    private function is_answer_correct($question, $user_answer) {
        switch ($question['type']) {
            case 'multiple_choice':
            case 'true_false':
                foreach ($question['answers'] as $answer) {
                    if ($answer['id'] == $user_answer && !empty($answer['is_correct'])) {
                        return true;
                    }
                }
                return false;

            case 'multiple_select':
                $correct_answers = array();
                foreach ($question['answers'] as $answer) {
                    if (!empty($answer['is_correct'])) {
                        $correct_answers[] = $answer['id'];
                    }
                }

                if (!is_array($user_answer)) {
                    return false;
                }

                sort($correct_answers);
                sort($user_answer);
                return $correct_answers === array_map('intval', $user_answer);

            case 'text_input':
                $correct_text = strtolower(trim($question['correct_answer'] ?? ''));
                $user_text = strtolower(trim($user_answer ?? ''));
                return $correct_text === $user_text;

            case 'rating':
                // For rating questions, any answer is considered "correct"
                return !empty($user_answer);
        }

        return false;
    }

    private function get_score_range_result($config, $percentage) {
        foreach ($config['results'] as $result) {
            $min_score = $result['min_score'] ?? 0;
            $max_score = $result['max_score'] ?? 100;

            if ($percentage >= $min_score && $percentage <= $max_score) {
                return $result['title'];
            }
        }

        return 'No result';
    }

    public function ajax_get_quiz_results() {
        $quiz_id = intval($_POST['quiz_id'] ?? 0);

        if (!$quiz_id) {
            wp_send_json_error(__('Invalid quiz ID.', 'wp-smartforms-pro'));
        }

        global $wpdb;
        $submissions_table = $wpdb->prefix . 'wpsfp_quiz_submissions';
        $this->create_submissions_table();

        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(*) as total_submissions,
                AVG(percentage) as average_score,
                COUNT(CASE WHEN percentage >= 70 THEN 1 END) as passing_submissions
            FROM $submissions_table
            WHERE quiz_id = %d",
            $quiz_id
        ));

        $completion_rate = $stats->total_submissions > 0 ?
            round(($stats->passing_submissions / $stats->total_submissions) * 100, 1) : 0;

        wp_send_json_success(array(
            'total_submissions' => intval($stats->total_submissions),
            'average_score' => round($stats->average_score, 1),
            'completion_rate' => $completion_rate
        ));
    }

    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');

        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '';
    }
}