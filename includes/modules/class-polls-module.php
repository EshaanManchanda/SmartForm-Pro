<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Polls Module - Interactive polls with real-time results
 */
class WPSFP_Polls_Module extends WPSFP_Module_Base {

    public function __construct() {
        parent::__construct('poll', 'Polls', 'poll');

        // Add poll-specific hooks
        add_action('wp_ajax_wpsfp_submit_poll_vote', array($this, 'ajax_submit_vote'));
        add_action('wp_ajax_nopriv_wpsfp_submit_poll_vote', array($this, 'ajax_submit_vote'));
        add_action('wp_ajax_wpsfp_get_poll_results', array($this, 'ajax_get_results'));
        add_action('wp_ajax_nopriv_wpsfp_get_poll_results', array($this, 'ajax_get_results'));
    }

    public function builder_callback($post) {
        wp_nonce_field('wpsfp_poll_meta_box', 'poll_meta_box_nonce');

        $poll_config = $this->get_module_config($post->ID);
        if (empty($poll_config)) {
            $poll_config = json_encode(array(
                'question' => '',
                'description' => '',
                'answers' => array(
                    array('id' => 1, 'text' => 'Option 1', 'image' => ''),
                    array('id' => 2, 'text' => 'Option 2', 'image' => '')
                ),
                'settings' => array(
                    'poll_type' => 'single', // single, multiple
                    'show_results' => 'after_vote', // immediately, after_vote, never
                    'allow_guest_voting' => true,
                    'enable_captcha' => false,
                    'results_display' => 'percentage', // percentage, count, both
                    'chart_type' => 'bar' // bar, pie, donut
                )
            ));
        }
        ?>
        <div id="wpsfp-poll-builder" class="wpsfp-builder-container" data-poll-config="<?php echo esc_attr($poll_config); ?>">

            <!-- Poll Builder Header -->
            <div class="wpsfp-builder-header">
                <div class="wpsfp-builder-tabs">
                    <button type="button" class="wpsfp-tab-button active" data-tab="build"><?php _e('Build', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="design"><?php _e('Design', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-tab-button" data-tab="results"><?php _e('Results', 'wp-smartforms-pro'); ?></button>
                </div>
                <div class="wpsfp-builder-actions">
                    <button type="button" class="wpsfp-preview-btn button"><?php _e('Preview', 'wp-smartforms-pro'); ?></button>
                    <button type="button" class="wpsfp-save-btn button button-primary"><?php _e('Save', 'wp-smartforms-pro'); ?></button>
                </div>
            </div>

            <!-- Build Tab -->
            <div class="wpsfp-tab-content active" id="wpsfp-tab-build">
                <div class="wpsfp-poll-builder-layout">

                    <!-- Poll Question -->
                    <div class="wpsfp-poll-question-section">
                        <h3><?php _e('Poll Question', 'wp-smartforms-pro'); ?></h3>
                        <div class="wpsfp-form-group">
                            <label for="wpsfp_poll_question"><?php _e('Question', 'wp-smartforms-pro'); ?></label>
                            <input type="text" id="wpsfp_poll_question" class="wpsfp-poll-question" placeholder="<?php _e('Enter your poll question...', 'wp-smartforms-pro'); ?>" />
                        </div>
                        <div class="wpsfp-form-group">
                            <label for="wpsfp_poll_description"><?php _e('Description (Optional)', 'wp-smartforms-pro'); ?></label>
                            <textarea id="wpsfp_poll_description" class="wpsfp-poll-description" placeholder="<?php _e('Add a description for your poll...', 'wp-smartforms-pro'); ?>"></textarea>
                        </div>
                    </div>

                    <!-- Poll Answers -->
                    <div class="wpsfp-poll-answers-section">
                        <div class="wpsfp-section-header">
                            <h3><?php _e('Answer Options', 'wp-smartforms-pro'); ?></h3>
                            <button type="button" class="button wpsfp-add-answer"><?php _e('Add Option', 'wp-smartforms-pro'); ?></button>
                        </div>

                        <div class="wpsfp-poll-answers" id="wpsfp-poll-answers">
                            <!-- Answer options will be populated by JavaScript -->
                        </div>
                    </div>

                    <!-- Poll Settings -->
                    <div class="wpsfp-poll-settings-section">
                        <h3><?php _e('Poll Settings', 'wp-smartforms-pro'); ?></h3>

                        <div class="wpsfp-settings-grid">
                            <div class="wpsfp-form-group">
                                <label for="wpsfp_poll_type"><?php _e('Poll Type', 'wp-smartforms-pro'); ?></label>
                                <select id="wpsfp_poll_type" class="wpsfp-poll-type">
                                    <option value="single"><?php _e('Single Choice', 'wp-smartforms-pro'); ?></option>
                                    <option value="multiple"><?php _e('Multiple Choice', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </div>

                            <div class="wpsfp-form-group">
                                <label for="wpsfp_show_results"><?php _e('Show Results', 'wp-smartforms-pro'); ?></label>
                                <select id="wpsfp_show_results" class="wpsfp-show-results">
                                    <option value="immediately"><?php _e('Immediately', 'wp-smartforms-pro'); ?></option>
                                    <option value="after_vote"><?php _e('After Vote', 'wp-smartforms-pro'); ?></option>
                                    <option value="never"><?php _e('Never', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </div>

                            <div class="wpsfp-form-group">
                                <label for="wpsfp_results_display"><?php _e('Results Display', 'wp-smartforms-pro'); ?></label>
                                <select id="wpsfp_results_display" class="wpsfp-results-display">
                                    <option value="percentage"><?php _e('Percentage Only', 'wp-smartforms-pro'); ?></option>
                                    <option value="count"><?php _e('Vote Count Only', 'wp-smartforms-pro'); ?></option>
                                    <option value="both"><?php _e('Both', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </div>

                            <div class="wpsfp-form-group">
                                <label for="wpsfp_chart_type"><?php _e('Chart Type', 'wp-smartforms-pro'); ?></label>
                                <select id="wpsfp_chart_type" class="wpsfp-chart-type">
                                    <option value="bar"><?php _e('Bar Chart', 'wp-smartforms-pro'); ?></option>
                                    <option value="pie"><?php _e('Pie Chart', 'wp-smartforms-pro'); ?></option>
                                    <option value="donut"><?php _e('Donut Chart', 'wp-smartforms-pro'); ?></option>
                                </select>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_allow_guest_voting" class="wpsfp-allow-guest-voting" />
                                    <?php _e('Allow Guest Voting', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>

                            <div class="wpsfp-form-group">
                                <label>
                                    <input type="checkbox" id="wpsfp_enable_captcha" class="wpsfp-enable-captcha" />
                                    <?php _e('Enable CAPTCHA', 'wp-smartforms-pro'); ?>
                                </label>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Design Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-design">
                <div class="wpsfp-poll-design">
                    <h3><?php _e('Poll Design', 'wp-smartforms-pro'); ?></h3>

                    <div class="wpsfp-design-options">
                        <div class="wpsfp-form-group">
                            <label for="wpsfp_poll_theme"><?php _e('Theme', 'wp-smartforms-pro'); ?></label>
                            <select id="wpsfp_poll_theme">
                                <option value="default"><?php _e('Default', 'wp-smartforms-pro'); ?></option>
                                <option value="modern"><?php _e('Modern', 'wp-smartforms-pro'); ?></option>
                                <option value="minimal"><?php _e('Minimal', 'wp-smartforms-pro'); ?></option>
                                <option value="colorful"><?php _e('Colorful', 'wp-smartforms-pro'); ?></option>
                            </select>
                        </div>

                        <div class="wpsfp-form-group">
                            <label for="wpsfp_primary_color"><?php _e('Primary Color', 'wp-smartforms-pro'); ?></label>
                            <input type="color" id="wpsfp_primary_color" value="#0073aa" />
                        </div>

                        <div class="wpsfp-form-group">
                            <label for="wpsfp_button_style"><?php _e('Button Style', 'wp-smartforms-pro'); ?></label>
                            <select id="wpsfp_button_style">
                                <option value="solid"><?php _e('Solid', 'wp-smartforms-pro'); ?></option>
                                <option value="outline"><?php _e('Outline', 'wp-smartforms-pro'); ?></option>
                                <option value="rounded"><?php _e('Rounded', 'wp-smartforms-pro'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="wpsfp-poll-preview">
                        <h4><?php _e('Live Preview', 'wp-smartforms-pro'); ?></h4>
                        <div id="wpsfp-poll-live-preview">
                            <!-- Live preview will be rendered here -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results Tab -->
            <div class="wpsfp-tab-content" id="wpsfp-tab-results">
                <div class="wpsfp-poll-results">
                    <h3><?php _e('Poll Results', 'wp-smartforms-pro'); ?></h3>

                    <div class="wpsfp-results-summary">
                        <div class="wpsfp-stat-box">
                            <div class="wpsfp-stat-number" id="wpsfp-total-votes">0</div>
                            <div class="wpsfp-stat-label"><?php _e('Total Votes', 'wp-smartforms-pro'); ?></div>
                        </div>
                        <div class="wpsfp-stat-box">
                            <div class="wpsfp-stat-number" id="wpsfp-unique-voters">0</div>
                            <div class="wpsfp-stat-label"><?php _e('Unique Voters', 'wp-smartforms-pro'); ?></div>
                        </div>
                    </div>

                    <div class="wpsfp-results-chart">
                        <canvas id="wpsfp-poll-chart"></canvas>
                    </div>

                    <div class="wpsfp-results-table">
                        <table class="widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Option', 'wp-smartforms-pro'); ?></th>
                                    <th><?php _e('Votes', 'wp-smartforms-pro'); ?></th>
                                    <th><?php _e('Percentage', 'wp-smartforms-pro'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="wpsfp-results-table-body">
                                <!-- Results will be populated here -->
                            </tbody>
                        </table>
                    </div>

                    <div class="wpsfp-export-results">
                        <button type="button" class="button wpsfp-export-csv"><?php _e('Export CSV', 'wp-smartforms-pro'); ?></button>
                        <button type="button" class="button wpsfp-export-pdf"><?php _e('Export PDF', 'wp-smartforms-pro'); ?></button>
                    </div>
                </div>
            </div>

            <!-- Hidden field to store poll config -->
            <textarea name="wpsfp_poll_config" id="wpsfp_poll_config" style="display: none;"><?php echo esc_textarea($poll_config); ?></textarea>
        </div>
        <?php
    }

    public function settings_callback($post) {
        $settings = $this->get_module_settings($post->ID);
        if (empty($settings)) {
            $settings = array(
                'poll_status' => 'active',
                'voting_restrictions' => array(
                    'limit_per_user' => true,
                    'require_login' => false,
                    'allowed_user_roles' => array()
                ),
                'schedule' => array(
                    'enabled' => false,
                    'start_date' => '',
                    'end_date' => ''
                )
            );
        }
        ?>
        <div class="wpsfp-poll-settings">
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="wpsfp_poll_status"><?php _e('Poll Status', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <select name="wpsfp_settings[poll_status]" id="wpsfp_poll_status">
                            <option value="active" <?php selected($settings['poll_status'], 'active'); ?>><?php _e('Active', 'wp-smartforms-pro'); ?></option>
                            <option value="closed" <?php selected($settings['poll_status'], 'closed'); ?>><?php _e('Closed', 'wp-smartforms-pro'); ?></option>
                            <option value="draft" <?php selected($settings['poll_status'], 'draft'); ?>><?php _e('Draft', 'wp-smartforms-pro'); ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_limit_per_user"><?php _e('Voting Restrictions', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="wpsfp_settings[voting_restrictions][limit_per_user]" id="wpsfp_limit_per_user" value="1" <?php checked(!empty($settings['voting_restrictions']['limit_per_user'])); ?> />
                            <?php _e('One vote per user', 'wp-smartforms-pro'); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox" name="wpsfp_settings[voting_restrictions][require_login]" value="1" <?php checked(!empty($settings['voting_restrictions']['require_login'])); ?> />
                            <?php _e('Require login to vote', 'wp-smartforms-pro'); ?>
                        </label>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="wpsfp_enable_schedule"><?php _e('Schedule Poll', 'wp-smartforms-pro'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" name="wpsfp_settings[schedule][enabled]" id="wpsfp_enable_schedule" value="1" <?php checked(!empty($settings['schedule']['enabled'])); ?> />
                        <p class="description"><?php _e('Show poll only between specific dates', 'wp-smartforms-pro'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    public function save_module_data($post_id) {
        if (isset($_POST['wpsfp_poll_config'])) {
            $this->save_module_config($post_id, sanitize_textarea_field($_POST['wpsfp_poll_config']));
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
        $votes_table = $wpdb->prefix . 'wpsfp_poll_votes';

        // Create table if it doesn't exist
        $this->create_votes_table();

        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $votes_table WHERE poll_id = %d",
            $post_id
        )));
    }

    public function get_status_badge($post_id) {
        $settings = $this->get_module_settings($post_id);
        $status = $settings['poll_status'] ?? 'active';

        $badges = array(
            'active' => '<span class="wpsfp-status-badge wpsfp-status-active">Active</span>',
            'closed' => '<span class="wpsfp-status-badge wpsfp-status-closed">Closed</span>',
            'draft' => '<span class="wpsfp-status-badge wpsfp-status-draft">Draft</span>',
        );

        return $badges[$status] ?? $badges['active'];
    }

    public function render_module($module_id, $attributes = array()) {
        $poll = get_post($module_id);

        if (!$poll || $poll->post_type !== $this->post_type || $poll->post_status !== 'publish') {
            return '<p>' . __('Poll not found or not published.', 'wp-smartforms-pro') . '</p>';
        }

        $config = json_decode($this->get_module_config($module_id), true);
        $settings = $this->get_module_settings($module_id);

        if (!$config) {
            return '<p>' . __('Poll configuration not found.', 'wp-smartforms-pro') . '</p>';
        }

        // Check if poll is active
        if (isset($settings['poll_status']) && $settings['poll_status'] !== 'active') {
            if ($settings['poll_status'] === 'closed') {
                return $this->render_poll_results($module_id, $config);
            }
            return '<p>' . __('This poll is currently unavailable.', 'wp-smartforms-pro') . '</p>';
        }

        $this->increment_views($module_id);

        // Check if user has already voted
        $has_voted = $this->has_user_voted($module_id);

        if ($has_voted && $config['settings']['show_results'] === 'after_vote') {
            return $this->render_poll_results($module_id, $config);
        }

        return $this->render_poll_form($module_id, $config, $attributes);
    }

    private function render_poll_form($poll_id, $config, $attributes) {
        $extra_classes = $attributes['class'] ?? '';

        ob_start();
        ?>
        <div class="wpsfp-poll wpsfp-poll-<?php echo $poll_id; ?> <?php echo esc_attr($extra_classes); ?>" data-poll-id="<?php echo $poll_id; ?>">
            <?php if (!empty($config['question'])): ?>
                <h3 class="wpsfp-poll-question"><?php echo esc_html($config['question']); ?></h3>
            <?php endif; ?>

            <?php if (!empty($config['description'])): ?>
                <p class="wpsfp-poll-description"><?php echo esc_html($config['description']); ?></p>
            <?php endif; ?>

            <form class="wpsfp-poll-form" data-poll-id="<?php echo $poll_id; ?>">
                <?php wp_nonce_field('wpsfp_poll_vote', 'wpsfp_poll_nonce'); ?>

                <div class="wpsfp-poll-answers">
                    <?php foreach ($config['answers'] as $answer): ?>
                        <div class="wpsfp-poll-answer">
                            <?php if ($config['settings']['poll_type'] === 'multiple'): ?>
                                <label>
                                    <input type="checkbox" name="poll_answers[]" value="<?php echo esc_attr($answer['id']); ?>">
                                    <span class="wpsfp-answer-text"><?php echo esc_html($answer['text']); ?></span>
                                </label>
                            <?php else: ?>
                                <label>
                                    <input type="radio" name="poll_answer" value="<?php echo esc_attr($answer['id']); ?>">
                                    <span class="wpsfp-answer-text"><?php echo esc_html($answer['text']); ?></span>
                                </label>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="wpsfp-poll-actions">
                    <button type="submit" class="wpsfp-poll-submit-btn">
                        <?php _e('Vote', 'wp-smartforms-pro'); ?>
                    </button>
                    <?php if ($config['settings']['show_results'] === 'immediately'): ?>
                        <button type="button" class="wpsfp-poll-results-btn">
                            <?php _e('View Results', 'wp-smartforms-pro'); ?>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="wpsfp-poll-messages"></div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_poll_results($poll_id, $config) {
        $results = $this->get_poll_results($poll_id);

        ob_start();
        ?>
        <div class="wpsfp-poll-results wpsfp-poll-<?php echo $poll_id; ?>">
            <?php if (!empty($config['question'])): ?>
                <h3 class="wpsfp-poll-question"><?php echo esc_html($config['question']); ?></h3>
            <?php endif; ?>

            <div class="wpsfp-poll-chart-container">
                <canvas id="wpsfp-poll-chart-<?php echo $poll_id; ?>" data-poll-results="<?php echo esc_attr(json_encode($results)); ?>" data-chart-type="<?php echo esc_attr($config['settings']['chart_type'] ?? 'bar'); ?>"></canvas>
            </div>

            <div class="wpsfp-poll-results-list">
                <?php foreach ($config['answers'] as $answer): ?>
                    <?php
                    $answer_votes = $results['answers'][$answer['id']] ?? 0;
                    $percentage = $results['total_votes'] > 0 ? round(($answer_votes / $results['total_votes']) * 100, 1) : 0;
                    ?>
                    <div class="wpsfp-poll-result-item">
                        <div class="wpsfp-result-label"><?php echo esc_html($answer['text']); ?></div>
                        <div class="wpsfp-result-bar">
                            <div class="wpsfp-result-fill" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <div class="wpsfp-result-stats">
                            <?php if (in_array($config['settings']['results_display'], array('percentage', 'both'))): ?>
                                <span class="wpsfp-result-percentage"><?php echo $percentage; ?>%</span>
                            <?php endif; ?>
                            <?php if (in_array($config['settings']['results_display'], array('count', 'both'))): ?>
                                <span class="wpsfp-result-count">(<?php echo $answer_votes; ?> <?php _e('votes', 'wp-smartforms-pro'); ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="wpsfp-poll-total">
                <?php printf(__('Total votes: %d', 'wp-smartforms-pro'), $results['total_votes']); ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function has_user_voted($poll_id) {
        global $wpdb;
        $votes_table = $wpdb->prefix . 'wpsfp_poll_votes';

        $this->create_votes_table();

        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            return $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $votes_table WHERE poll_id = %d AND user_id = %d",
                $poll_id, $user_id
            )) > 0;
        } else {
            // Check by IP and cookie
            $ip = $this->get_client_ip();
            $cookie_key = 'wpsfp_poll_' . $poll_id;

            return isset($_COOKIE[$cookie_key]) || $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $votes_table WHERE poll_id = %d AND user_ip = %s AND user_id = 0",
                $poll_id, $ip
            )) > 0;
        }
    }

    private function get_poll_results($poll_id) {
        global $wpdb;
        $votes_table = $wpdb->prefix . 'wpsfp_poll_votes';

        $this->create_votes_table();

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT answer_id, COUNT(*) as votes FROM $votes_table WHERE poll_id = %d GROUP BY answer_id",
            $poll_id
        ));

        $answer_votes = array();
        $total_votes = 0;

        foreach ($results as $result) {
            $answer_votes[$result->answer_id] = intval($result->votes);
            $total_votes += intval($result->votes);
        }

        return array(
            'answers' => $answer_votes,
            'total_votes' => $total_votes
        );
    }

    private function create_votes_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpsfp_poll_votes';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            poll_id bigint(20) NOT NULL,
            answer_id int(11) NOT NULL,
            user_id bigint(20) DEFAULT 0,
            user_ip varchar(45),
            user_agent text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY poll_id (poll_id),
            KEY user_id (user_id),
            KEY user_ip (user_ip),
            KEY answer_id (answer_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function ajax_submit_vote() {
        check_ajax_referer('wpsfp_poll_vote', 'nonce');

        $poll_id = intval($_POST['poll_id'] ?? 0);
        $answers = $_POST['poll_answers'] ?? array();

        if (!$poll_id) {
            wp_send_json_error(__('Invalid poll ID.', 'wp-smartforms-pro'));
        }

        if (empty($answers)) {
            wp_send_json_error(__('Please select an answer.', 'wp-smartforms-pro'));
        }

        // Check if user has already voted
        if ($this->has_user_voted($poll_id)) {
            wp_send_json_error(__('You have already voted in this poll.', 'wp-smartforms-pro'));
        }

        // Save votes
        global $wpdb;
        $votes_table = $wpdb->prefix . 'wpsfp_poll_votes';
        $this->create_votes_table();

        $user_id = is_user_logged_in() ? get_current_user_id() : 0;
        $user_ip = $this->get_client_ip();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        foreach ($answers as $answer_id) {
            $wpdb->insert($votes_table, array(
                'poll_id' => $poll_id,
                'answer_id' => intval($answer_id),
                'user_id' => $user_id,
                'user_ip' => $user_ip,
                'user_agent' => $user_agent,
                'created_at' => current_time('mysql')
            ));
        }

        // Set cookie for guest users
        if (!is_user_logged_in()) {
            setcookie('wpsfp_poll_' . $poll_id, '1', time() + (365 * 24 * 60 * 60), '/');
        }

        wp_send_json_success(array(
            'message' => __('Thank you for voting!', 'wp-smartforms-pro'),
            'results' => $this->get_poll_results($poll_id)
        ));
    }

    public function ajax_get_results() {
        $poll_id = intval($_POST['poll_id'] ?? 0);

        if (!$poll_id) {
            wp_send_json_error(__('Invalid poll ID.', 'wp-smartforms-pro'));
        }

        $results = $this->get_poll_results($poll_id);
        wp_send_json_success($results);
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