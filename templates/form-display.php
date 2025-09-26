<?php

if (!defined('ABSPATH')) {
    exit;
}

?>

<div class="wpsfp-form-container" id="wpsfp-form-<?php echo esc_attr($form_id); ?>">
    <?php if (!empty($form_title) && $show_title): ?>
        <h3 class="wpsfp-form-title"><?php echo esc_html($form_title); ?></h3>
    <?php endif; ?>

    <?php if (!empty($form_description) && $show_description): ?>
        <div class="wpsfp-form-description">
            <?php echo wp_kses_post($form_description); ?>
        </div>
    <?php endif; ?>

    <form method="post" class="wpsfp-form" data-form-id="<?php echo esc_attr($form_id); ?>">
        <?php wp_nonce_field('wpsfp_submit_form_' . $form_id, 'wpsfp_nonce'); ?>
        <input type="hidden" name="action" value="wpsfp_submit_form">
        <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">

        <div class="wpsfp-form-fields">
            <?php
            if (!empty($form_fields)) {
                foreach ($form_fields as $field) {
                    echo $this->render_field($field);
                }
            }
            ?>
        </div>

        <div class="wpsfp-form-actions">
            <button type="submit" class="wpsfp-submit-button">
                <?php echo esc_html($submit_text ?: __('Submit', 'wp-smartforms-pro')); ?>
            </button>
        </div>
    </form>

    <div class="wpsfp-form-messages" style="display: none;"></div>
</div>