<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPSFP_Field_Renderer {

    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function render_field($field_data, $form_id = 0, $context = 'frontend') {
        $field_type = $field_data['type'] ?? 'text';
        $field_id = $field_data['id'] ?? 'field_' . uniqid();
        $field_label = $field_data['label'] ?? '';
        $field_description = $field_data['description'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_value = $field_data['value'] ?? '';
        $field_css_class = $field_data['css_class'] ?? '';
        $field_options = $field_data['options'] ?? array();

        $wrapper_classes = array(
            'wpsfp-field-wrapper',
            'wpsfp-field-' . $field_type,
            $field_css_class
        );

        if ($field_required) {
            $wrapper_classes[] = 'wpsfp-field-required';
        }

        ob_start();
        ?>
        <div class="<?php echo esc_attr(implode(' ', array_filter($wrapper_classes))); ?>" data-field-id="<?php echo esc_attr($field_id); ?>" data-field-type="<?php echo esc_attr($field_type); ?>">
            <?php if ($field_label && $field_type !== 'html' && $field_type !== 'section'): ?>
            <label for="<?php echo esc_attr($field_id); ?>" class="wpsfp-field-label">
                <?php echo esc_html($field_label); ?>
                <?php if ($field_required): ?>
                <span class="wpsfp-required-marker">*</span>
                <?php endif; ?>
            </label>
            <?php endif; ?>

            <?php if ($field_description): ?>
            <div class="wpsfp-field-description">
                <?php echo wp_kses_post($field_description); ?>
            </div>
            <?php endif; ?>

            <div class="wpsfp-field-input-wrapper">
                <?php echo $this->render_field_input($field_data, $form_id, $context); ?>
            </div>

            <div class="wpsfp-field-error" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_field_input($field_data, $form_id = 0, $context = 'frontend') {
        $field_type = $field_data['type'];

        switch ($field_type) {
            case 'text':
            case 'email':
            case 'url':
            case 'password':
                return $this->render_text_field($field_data);

            case 'tel':
            case 'phone':
                return $this->render_phone_field($field_data);

            case 'number':
                return $this->render_number_field($field_data);

            case 'textarea':
                return $this->render_textarea_field($field_data);

            case 'select':
                return $this->render_select_field($field_data);

            case 'radio':
                return $this->render_radio_field($field_data);

            case 'checkbox':
                return $this->render_checkbox_field($field_data);

            case 'multiselect':
                return $this->render_multiselect_field($field_data);

            case 'date':
                return $this->render_date_field($field_data);

            case 'datetime':
                return $this->render_datetime_field($field_data);

            case 'time':
                return $this->render_time_field($field_data);

            case 'file':
                return $this->render_file_field($field_data);

            case 'signature':
                return $this->render_signature_field($field_data);

            case 'address':
                return $this->render_address_field($field_data);

            case 'currency':
                return $this->render_currency_field($field_data);

            case 'rating':
                return $this->render_rating_field($field_data);

            case 'range':
            case 'slider':
                return $this->render_range_field($field_data);

            case 'color':
                return $this->render_color_field($field_data);

            case 'hidden':
                return $this->render_hidden_field($field_data);

            case 'name':
                return $this->render_name_field($field_data);

            case 'calculation':
                return $this->render_calculation_field($field_data);

            case 'html':
                return $this->render_html_field($field_data);

            case 'section':
                return $this->render_section_field($field_data);

            case 'image':
                return $this->render_image_field($field_data);

            case 'pagination':
            case 'page_break':
                return $this->render_page_break_field($field_data);

            case 'payment':
                return $this->render_payment_field($field_data);

            case 'stripe':
                return $this->render_stripe_field($field_data);

            case 'paypal':
                return $this->render_paypal_field($field_data);

            case 'captcha':
                return $this->render_captcha_field($field_data);

            case 'recaptcha':
                return $this->render_recaptcha_field($field_data);

            case 'gdpr':
                return $this->render_gdpr_field($field_data);

            case 'consent':
                return $this->render_consent_field($field_data);

            case 'postdata':
                return $this->render_postdata_field($field_data);

            case 'toggle':
                return $this->render_toggle_field($field_data);

            case 'quiz':
                return $this->render_quiz_field($field_data);

            case 'poll':
                return $this->render_poll_field($field_data);

            default:
                return $this->render_text_field($field_data);
        }
    }

    private function render_text_field($field_data) {
        $field_id = $field_data['id'];
        $field_type = $field_data['type'];
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_value = $field_data['value'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_maxlength = $field_data['maxlength'] ?? '';
        $field_minlength = $field_data['minlength'] ?? '';

        $attributes = array(
            'type' => $field_type,
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input',
        );

        if ($field_required) $attributes['required'] = 'required';
        if ($field_maxlength) $attributes['maxlength'] = $field_maxlength;
        if ($field_minlength) $attributes['minlength'] = $field_minlength;

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_phone_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? __('Enter phone number', 'wp-smartforms-pro');
        $field_required = $field_data['required'] ?? false;
        $phone_format = $field_data['phone_format'] ?? 'international';

        $attributes = array(
            'type' => 'tel',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input wpsfp-phone-field',
            'data-phone-format' => $phone_format
        );

        if ($field_required) $attributes['required'] = 'required';

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_number_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_min = $field_data['min'] ?? '';
        $field_max = $field_data['max'] ?? '';
        $field_step = $field_data['step'] ?? '';

        $attributes = array(
            'type' => 'number',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input',
        );

        if ($field_required) $attributes['required'] = 'required';
        if ($field_min !== '') $attributes['min'] = $field_min;
        if ($field_max !== '') $attributes['max'] = $field_max;
        if ($field_step !== '') $attributes['step'] = $field_step;

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_textarea_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_rows = $field_data['rows'] ?? 4;
        $field_cols = $field_data['cols'] ?? 50;

        $attributes = array(
            'id' => $field_id,
            'name' => $field_id,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input',
            'rows' => $field_rows,
            'cols' => $field_cols
        );

        if ($field_required) $attributes['required'] = 'required';

        return '<textarea ' . $this->build_attributes($attributes) . '>' . esc_textarea($field_value) . '</textarea>';
    }

    private function render_select_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_options = $field_data['options'] ?? array();
        $field_placeholder = $field_data['placeholder'] ?? __('Select an option', 'wp-smartforms-pro');

        $attributes = array(
            'id' => $field_id,
            'name' => $field_id,
            'class' => 'wpsfp-field-input'
        );

        if ($field_required) $attributes['required'] = 'required';

        $output = '<select ' . $this->build_attributes($attributes) . '>';

        if ($field_placeholder) {
            $output .= '<option value="">' . esc_html($field_placeholder) . '</option>';
        }

        foreach ($field_options as $option) {
            $option_value = $option['value'] ?? '';
            $option_label = $option['label'] ?? $option_value;
            $selected = ($option_value == $field_value) ? ' selected' : '';
            $output .= '<option value="' . esc_attr($option_value) . '"' . $selected . '>' . esc_html($option_label) . '</option>';
        }

        $output .= '</select>';
        return $output;
    }

    private function render_radio_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_options = $field_data['options'] ?? array();

        $output = '<div class="wpsfp-radio-group">';

        foreach ($field_options as $index => $option) {
            $option_value = $option['value'] ?? '';
            $option_label = $option['label'] ?? $option_value;
            $option_id = $field_id . '_' . $index;
            $checked = ($option_value == $field_value) ? ' checked' : '';

            $output .= '<label class="wpsfp-radio-option" for="' . esc_attr($option_id) . '">';
            $output .= '<input type="radio" id="' . esc_attr($option_id) . '" name="' . esc_attr($field_id) . '" value="' . esc_attr($option_value) . '"' . $checked;
            if ($field_required) $output .= ' required';
            $output .= '>';
            $output .= '<span>' . esc_html($option_label) . '</span>';
            $output .= '</label>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_checkbox_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? array();
        $field_required = $field_data['required'] ?? false;
        $field_options = $field_data['options'] ?? array();

        if (!is_array($field_value)) {
            $field_value = array($field_value);
        }

        $output = '<div class="wpsfp-checkbox-group">';

        foreach ($field_options as $index => $option) {
            $option_value = $option['value'] ?? '';
            $option_label = $option['label'] ?? $option_value;
            $option_id = $field_id . '_' . $index;
            $checked = in_array($option_value, $field_value) ? ' checked' : '';

            $output .= '<label class="wpsfp-checkbox-option" for="' . esc_attr($option_id) . '">';
            $output .= '<input type="checkbox" id="' . esc_attr($option_id) . '" name="' . esc_attr($field_id) . '[]" value="' . esc_attr($option_value) . '"' . $checked;
            if ($field_required) $output .= ' required';
            $output .= '>';
            $output .= '<span>' . esc_html($option_label) . '</span>';
            $output .= '</label>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_date_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $field_min = $field_data['min_date'] ?? '';
        $field_max = $field_data['max_date'] ?? '';

        $attributes = array(
            'type' => 'date',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input wpsfp-date-field',
        );

        if ($field_required) $attributes['required'] = 'required';
        if ($field_min) $attributes['min'] = $field_min;
        if ($field_max) $attributes['max'] = $field_max;

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_datetime_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;

        $attributes = array(
            'type' => 'datetime-local',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input wpsfp-datetime-field',
        );

        if ($field_required) $attributes['required'] = 'required';

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_time_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;

        $attributes = array(
            'type' => 'time',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input wpsfp-time-field',
        );

        if ($field_required) $attributes['required'] = 'required';

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_file_field($field_data) {
        $field_id = $field_data['id'];
        $field_required = $field_data['required'] ?? false;
        $allowed_types = $field_data['allowed_types'] ?? 'image/*';
        $max_size = $field_data['max_size'] ?? '5MB';
        $multiple = $field_data['multiple'] ?? false;

        $attributes = array(
            'type' => 'file',
            'id' => $field_id,
            'name' => $field_id . ($multiple ? '[]' : ''),
            'class' => 'wpsfp-field-input wpsfp-file-field',
            'accept' => $allowed_types,
            'data-max-size' => $max_size
        );

        if ($field_required) $attributes['required'] = 'required';
        if ($multiple) $attributes['multiple'] = 'multiple';

        $output = '<div class="wpsfp-file-upload-wrapper">';
        $output .= '<input ' . $this->build_attributes($attributes) . '>';
        $output .= '<div class="wpsfp-file-upload-info">';
        $output .= '<p>' . sprintf(__('Max file size: %s', 'wp-smartforms-pro'), $max_size) . '</p>';
        $output .= '<p>' . sprintf(__('Allowed types: %s', 'wp-smartforms-pro'), $allowed_types) . '</p>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    private function render_signature_field($field_data) {
        $field_id = $field_data['id'];
        $field_required = $field_data['required'] ?? false;
        $signature_width = $field_data['width'] ?? 400;
        $signature_height = $field_data['height'] ?? 200;

        $output = '<div class="wpsfp-signature-wrapper">';
        $output .= '<canvas id="' . esc_attr($field_id) . '" class="wpsfp-signature-canvas" width="' . esc_attr($signature_width) . '" height="' . esc_attr($signature_height) . '"></canvas>';
        $output .= '<input type="hidden" name="' . esc_attr($field_id) . '" class="wpsfp-signature-data"';
        if ($field_required) $output .= ' required';
        $output .= '>';
        $output .= '<div class="wpsfp-signature-controls">';
        $output .= '<button type="button" class="wpsfp-signature-clear">' . __('Clear', 'wp-smartforms-pro') . '</button>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    private function render_address_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? array();
        $field_required = $field_data['required'] ?? false;
        $address_format = $field_data['address_format'] ?? 'full';

        $output = '<div class="wpsfp-address-wrapper">';

        if ($address_format === 'full' || $address_format === 'street') {
            $output .= '<div class="wpsfp-address-row">';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[street]" placeholder="' . __('Street Address', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['street'] ?? '') . '" class="wpsfp-field-input"';
            if ($field_required) $output .= ' required';
            $output .= '>';
            $output .= '</div>';
        }

        if ($address_format === 'full') {
            $output .= '<div class="wpsfp-address-row wpsfp-address-row-2">';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[city]" placeholder="' . __('City', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['city'] ?? '') . '" class="wpsfp-field-input wpsfp-address-city">';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[state]" placeholder="' . __('State/Province', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['state'] ?? '') . '" class="wpsfp-field-input wpsfp-address-state">';
            $output .= '</div>';

            $output .= '<div class="wpsfp-address-row wpsfp-address-row-3">';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[zip]" placeholder="' . __('ZIP/Postal Code', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['zip'] ?? '') . '" class="wpsfp-field-input wpsfp-address-zip">';
            $output .= '<select name="' . esc_attr($field_id) . '[country]" class="wpsfp-field-input wpsfp-address-country">';
            $output .= '<option value="">' . __('Select Country', 'wp-smartforms-pro') . '</option>';
            $output .= '<option value="US"' . selected($field_value['country'] ?? '', 'US', false) . '>' . __('United States', 'wp-smartforms-pro') . '</option>';
            $output .= '<option value="CA"' . selected($field_value['country'] ?? '', 'CA', false) . '>' . __('Canada', 'wp-smartforms-pro') . '</option>';
            $output .= '<option value="GB"' . selected($field_value['country'] ?? '', 'GB', false) . '>' . __('United Kingdom', 'wp-smartforms-pro') . '</option>';
            $output .= '</select>';
            $output .= '</div>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_currency_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_placeholder = $field_data['placeholder'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $currency_symbol = $field_data['currency_symbol'] ?? '$';
        $currency_position = $field_data['currency_position'] ?? 'before';

        $output = '<div class="wpsfp-currency-wrapper">';

        if ($currency_position === 'before') {
            $output .= '<span class="wpsfp-currency-symbol wpsfp-currency-before">' . esc_html($currency_symbol) . '</span>';
        }

        $attributes = array(
            'type' => 'number',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'placeholder' => $field_placeholder,
            'class' => 'wpsfp-field-input wpsfp-currency-field',
            'step' => '0.01',
            'min' => '0'
        );

        if ($field_required) $attributes['required'] = 'required';

        $output .= '<input ' . $this->build_attributes($attributes) . '>';

        if ($currency_position === 'after') {
            $output .= '<span class="wpsfp-currency-symbol wpsfp-currency-after">' . esc_html($currency_symbol) . '</span>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_rating_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $rating_max = $field_data['rating_max'] ?? 5;
        $rating_style = $field_data['rating_style'] ?? 'stars';

        $output = '<div class="wpsfp-rating-wrapper wpsfp-rating-' . esc_attr($rating_style) . '">';
        $output .= '<input type="hidden" name="' . esc_attr($field_id) . '" value="' . esc_attr($field_value) . '" class="wpsfp-rating-value"';
        if ($field_required) $output .= ' required';
        $output .= '>';

        for ($i = 1; $i <= $rating_max; $i++) {
            $selected = ($i <= $field_value) ? ' wpsfp-rating-selected' : '';
            $output .= '<span class="wpsfp-rating-item' . $selected . '" data-rating="' . $i . '">';

            if ($rating_style === 'stars') {
                $output .= '★';
            } elseif ($rating_style === 'hearts') {
                $output .= '♥';
            } else {
                $output .= $i;
            }

            $output .= '</span>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_range_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? 50;
        $field_required = $field_data['required'] ?? false;
        $field_min = $field_data['min'] ?? 0;
        $field_max = $field_data['max'] ?? 100;
        $field_step = $field_data['step'] ?? 1;

        $attributes = array(
            'type' => 'range',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'min' => $field_min,
            'max' => $field_max,
            'step' => $field_step,
            'class' => 'wpsfp-field-input wpsfp-range-field'
        );

        if ($field_required) $attributes['required'] = 'required';

        $output = '<div class="wpsfp-range-wrapper">';
        $output .= '<input ' . $this->build_attributes($attributes) . '>';
        $output .= '<div class="wpsfp-range-display">';
        $output .= '<span class="wpsfp-range-min">' . esc_html($field_min) . '</span>';
        $output .= '<span class="wpsfp-range-value">' . esc_html($field_value) . '</span>';
        $output .= '<span class="wpsfp-range-max">' . esc_html($field_max) . '</span>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    private function render_color_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '#000000';
        $field_required = $field_data['required'] ?? false;

        $attributes = array(
            'type' => 'color',
            'id' => $field_id,
            'name' => $field_id,
            'value' => $field_value,
            'class' => 'wpsfp-field-input wpsfp-color-field'
        );

        if ($field_required) $attributes['required'] = 'required';

        return '<input ' . $this->build_attributes($attributes) . '>';
    }

    private function render_hidden_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';

        return '<input type="hidden" id="' . esc_attr($field_id) . '" name="' . esc_attr($field_id) . '" value="' . esc_attr($field_value) . '">';
    }

    private function render_name_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? array();
        $field_required = $field_data['required'] ?? false;
        $name_format = $field_data['name_format'] ?? 'first_last';

        $output = '<div class="wpsfp-name-wrapper wpsfp-name-' . esc_attr($name_format) . '">';

        if ($name_format === 'first_last' || $name_format === 'full') {
            $output .= '<div class="wpsfp-name-row">';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[first]" placeholder="' . __('First Name', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['first'] ?? '') . '" class="wpsfp-field-input wpsfp-name-first"';
            if ($field_required) $output .= ' required';
            $output .= '>';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[last]" placeholder="' . __('Last Name', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['last'] ?? '') . '" class="wpsfp-field-input wpsfp-name-last"';
            if ($field_required) $output .= ' required';
            $output .= '>';
            $output .= '</div>';
        }

        if ($name_format === 'full') {
            $output .= '<div class="wpsfp-name-row">';
            $output .= '<input type="text" name="' . esc_attr($field_id) . '[middle]" placeholder="' . __('Middle Name', 'wp-smartforms-pro') . '" value="' . esc_attr($field_value['middle'] ?? '') . '" class="wpsfp-field-input wpsfp-name-middle">';
            $output .= '</div>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_html_field($field_data) {
        $content = $field_data['content'] ?? '';
        return '<div class="wpsfp-html-field">' . wp_kses_post($content) . '</div>';
    }

    private function render_section_field($field_data) {
        $title = $field_data['title'] ?? '';
        $description = $field_data['description'] ?? '';

        $output = '<div class="wpsfp-section-field">';
        if ($title) {
            $output .= '<h3 class="wpsfp-section-title">' . esc_html($title) . '</h3>';
        }
        if ($description) {
            $output .= '<div class="wpsfp-section-description">' . wp_kses_post($description) . '</div>';
        }
        $output .= '</div>';

        return $output;
    }

    private function render_image_field($field_data) {
        $image_url = $field_data['image_url'] ?? '';
        $image_alt = $field_data['image_alt'] ?? '';
        $image_width = $field_data['image_width'] ?? '';
        $image_height = $field_data['image_height'] ?? '';

        if (!$image_url) {
            return '';
        }

        $style = '';
        if ($image_width) $style .= 'width: ' . esc_attr($image_width) . 'px; ';
        if ($image_height) $style .= 'height: ' . esc_attr($image_height) . 'px; ';

        return '<div class="wpsfp-image-field"><img src="' . esc_url($image_url) . '" alt="' . esc_attr($image_alt) . '" style="' . $style . '"></div>';
    }

    private function render_page_break_field($field_data) {
        return '<div class="wpsfp-page-break" data-page-break="true"></div>';
    }

    private function render_calculation_field($field_data) {
        $field_id = $field_data['id'];
        $calculation_formula = $field_data['formula'] ?? '';

        return '<div class="wpsfp-calculation-field" data-field-id="' . esc_attr($field_id) . '" data-formula="' . esc_attr($calculation_formula) . '">
                    <input type="hidden" name="' . esc_attr($field_id) . '" class="wpsfp-calculation-result">
                    <div class="wpsfp-calculation-display">0</div>
                </div>';
    }

    private function render_payment_field($field_data) {
        return '<div class="wpsfp-payment-field">' . __('Payment integration coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_stripe_field($field_data) {
        return '<div class="wpsfp-stripe-field">' . __('Stripe payment integration coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_paypal_field($field_data) {
        return '<div class="wpsfp-paypal-field">' . __('PayPal payment integration coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_captcha_field($field_data) {
        return '<div class="wpsfp-captcha-field">' . __('Simple CAPTCHA coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_recaptcha_field($field_data) {
        return '<div class="wpsfp-recaptcha-field">' . __('reCAPTCHA integration coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_gdpr_field($field_data) {
        $field_id = $field_data['id'];
        $field_required = $field_data['required'] ?? false;
        $gdpr_text = $field_data['gdpr_text'] ?? __('I consent to the processing of my personal data', 'wp-smartforms-pro');

        $output = '<div class="wpsfp-gdpr-field">';
        $output .= '<label class="wpsfp-gdpr-label">';
        $output .= '<input type="checkbox" name="' . esc_attr($field_id) . '" value="1" class="wpsfp-field-input"';
        if ($field_required) $output .= ' required';
        $output .= '>';
        $output .= '<span>' . wp_kses_post($gdpr_text) . '</span>';
        $output .= '</label>';
        $output .= '</div>';

        return $output;
    }

    private function render_consent_field($field_data) {
        $field_id = $field_data['id'];
        $field_required = $field_data['required'] ?? false;
        $consent_text = $field_data['consent_text'] ?? __('I agree to the terms and conditions', 'wp-smartforms-pro');

        $output = '<div class="wpsfp-consent-field">';
        $output .= '<label class="wpsfp-consent-label">';
        $output .= '<input type="checkbox" name="' . esc_attr($field_id) . '" value="1" class="wpsfp-field-input"';
        if ($field_required) $output .= ' required';
        $output .= '>';
        $output .= '<span>' . wp_kses_post($consent_text) . '</span>';
        $output .= '</label>';
        $output .= '</div>';

        return $output;
    }

    private function render_postdata_field($field_data) {
        $field_id = $field_data['id'];
        $data_type = $field_data['data_type'] ?? 'post_title';

        $value = '';
        switch ($data_type) {
            case 'post_title':
                $value = get_the_title();
                break;
            case 'post_url':
                $value = get_permalink();
                break;
            case 'user_id':
                $value = get_current_user_id();
                break;
            case 'user_email':
                $user = wp_get_current_user();
                $value = $user->user_email;
                break;
            case 'current_date':
                $value = current_time('Y-m-d');
                break;
            case 'current_time':
                $value = current_time('H:i:s');
                break;
        }

        return '<input type="hidden" name="' . esc_attr($field_id) . '" value="' . esc_attr($value) . '">';
    }

    private function render_toggle_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? '';
        $field_required = $field_data['required'] ?? false;
        $toggle_label_on = $field_data['label_on'] ?? __('On', 'wp-smartforms-pro');
        $toggle_label_off = $field_data['label_off'] ?? __('Off', 'wp-smartforms-pro');

        $output = '<div class="wpsfp-toggle-wrapper">';
        $output .= '<input type="hidden" name="' . esc_attr($field_id) . '" value="' . esc_attr($field_value) . '" class="wpsfp-toggle-value"';
        if ($field_required) $output .= ' required';
        $output .= '>';
        $output .= '<div class="wpsfp-toggle-switch' . ($field_value ? ' wpsfp-toggle-on' : '') . '">';
        $output .= '<span class="wpsfp-toggle-label-off">' . esc_html($toggle_label_off) . '</span>';
        $output .= '<div class="wpsfp-toggle-slider"></div>';
        $output .= '<span class="wpsfp-toggle-label-on">' . esc_html($toggle_label_on) . '</span>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    private function render_quiz_field($field_data) {
        return '<div class="wpsfp-quiz-field">' . __('Quiz integration coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_poll_field($field_data) {
        return '<div class="wpsfp-poll-field">' . __('Poll integration coming soon', 'wp-smartforms-pro') . '</div>';
    }

    private function render_multiselect_field($field_data) {
        $field_id = $field_data['id'];
        $field_value = $field_data['value'] ?? array();
        $field_required = $field_data['required'] ?? false;
        $field_options = $field_data['options'] ?? array();

        if (!is_array($field_value)) {
            $field_value = array($field_value);
        }

        $attributes = array(
            'id' => $field_id,
            'name' => $field_id . '[]',
            'class' => 'wpsfp-field-input wpsfp-multiselect',
            'multiple' => 'multiple'
        );

        if ($field_required) $attributes['required'] = 'required';

        $output = '<select ' . $this->build_attributes($attributes) . '>';

        foreach ($field_options as $option) {
            $option_value = $option['value'] ?? '';
            $option_label = $option['label'] ?? $option_value;
            $selected = in_array($option_value, $field_value) ? ' selected' : '';
            $output .= '<option value="' . esc_attr($option_value) . '"' . $selected . '>' . esc_html($option_label) . '</option>';
        }

        $output .= '</select>';
        return $output;
    }

    private function build_attributes($attributes) {
        $output = '';
        foreach ($attributes as $key => $value) {
            if ($value !== '' && $value !== null) {
                $output .= ' ' . esc_attr($key) . '="' . esc_attr($value) . '"';
            }
        }
        return trim($output);
    }
}