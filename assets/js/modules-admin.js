/**
 * SmartForms Pro Modules Admin JavaScript
 */

(function($) {
    'use strict';

    const WPSFP_ModulesAdmin = {

        init: function() {
            this.bindEvents();
            this.initFieldBuilder();
            this.initPreview();
            this.initModuleSwitcher();
        },

        bindEvents: function() {
            // Field action buttons
            $(document).on('click', '.wpsfp-field-edit', this.editField);
            $(document).on('click', '.wpsfp-field-delete', this.deleteField);
            $(document).on('click', '.wpsfp-field-duplicate', this.duplicateField);

            // Form settings
            $(document).on('change', '.wpsfp-setting-input input, .wpsfp-setting-input select, .wpsfp-setting-input textarea', this.updatePreview);

            // Module tabs
            $(document).on('click', '.wpsfp-module-tab', this.switchModule);

            // Save functionality
            $(document).on('click', '.wpsfp-save-button', this.saveModule);

            // Preview refresh
            $(document).on('click', '.wpsfp-preview-refresh', this.refreshPreview);
        },

        initFieldBuilder: function() {
            if ($('.wpsfp-field-builder').length) {
                $('.wpsfp-field-builder').sortable({
                    handle: '.wpsfp-field-drag',
                    placeholder: 'wpsfp-field-placeholder',
                    axis: 'y',
                    opacity: 0.8,
                    cursor: 'move',
                    update: function(event, ui) {
                        WPSFP_ModulesAdmin.updateFieldOrder();
                    }
                });
            }
        },

        initPreview: function() {
            this.updatePreview();
        },

        initModuleSwitcher: function() {
            // Initialize module-specific UI elements
            const moduleType = $('.wpsfp-module-type-selector').val();
            this.loadModuleInterface(moduleType);
        },

        editField: function(e) {
            e.preventDefault();
            const $field = $(this).closest('.wpsfp-field-item');
            const $settings = $field.find('.wpsfp-field-settings');

            $settings.toggleClass('active');

            if ($settings.hasClass('active')) {
                $(this).find('.dashicons').removeClass('dashicons-edit').addClass('dashicons-arrow-up-alt2');
            } else {
                $(this).find('.dashicons').removeClass('dashicons-arrow-up-alt2').addClass('dashicons-edit');
            }
        },

        deleteField: function(e) {
            e.preventDefault();

            if (confirm(wpsfp_modules.strings.confirm_delete)) {
                $(this).closest('.wpsfp-field-item').fadeOut(300, function() {
                    $(this).remove();
                    WPSFP_ModulesAdmin.updatePreview();
                });
            }
        },

        duplicateField: function(e) {
            e.preventDefault();
            const $field = $(this).closest('.wpsfp-field-item');
            const $clone = $field.clone(true);

            // Update IDs and names in the cloned field
            $clone.find('input, select, textarea').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    const newName = name.replace(/\[(\d+)\]/, function(match, num) {
                        return '[' + (parseInt(num) + 1) + ']';
                    });
                    $(this).attr('name', newName);
                }
            });

            $field.after($clone);
            WPSFP_ModulesAdmin.updatePreview();
        },

        updateFieldOrder: function() {
            $('.wpsfp-field-item').each(function(index) {
                $(this).find('input[name*="[order]"]').val(index);
            });
            this.updatePreview();
        },

        updatePreview: function() {
            const formData = WPSFP_ModulesAdmin.collectFormData();

            $.ajax({
                url: wpsfp_modules.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpsfp_preview_module',
                    nonce: wpsfp_modules.nonce,
                    module_data: formData
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('.wpsfp-preview-content').html(response.data.html);
                    }
                },
                error: function() {
                    console.error('Preview update failed');
                }
            });
        },

        refreshPreview: function(e) {
            e.preventDefault();
            WPSFP_ModulesAdmin.updatePreview();
        },

        switchModule: function(e) {
            e.preventDefault();
            const moduleType = $(this).data('module');

            $('.wpsfp-module-tab').removeClass('active');
            $(this).addClass('active');

            WPSFP_ModulesAdmin.loadModuleInterface(moduleType);
        },

        loadModuleInterface: function(moduleType) {
            $('.wpsfp-module-interface').hide();
            $('.wpsfp-module-interface[data-module="' + moduleType + '"]').show();

            // Load module-specific JavaScript
            this.initModuleSpecificFeatures(moduleType);
        },

        initModuleSpecificFeatures: function(moduleType) {
            switch (moduleType) {
                case 'polls':
                    this.initPollsFeatures();
                    break;
                case 'quizzes':
                    this.initQuizzesFeatures();
                    break;
                case 'calculators':
                    this.initCalculatorsFeatures();
                    break;
                default:
                    this.initFormsFeatures();
            }
        },

        initFormsFeatures: function() {
            // Forms-specific functionality
            if ($('.wpsfp-conditional-logic').length) {
                this.initConditionalLogic();
            }
        },

        initPollsFeatures: function() {
            // Polls-specific functionality
            $(document).on('click', '.wpsfp-add-poll-option', this.addPollOption);
            $(document).on('click', '.wpsfp-remove-poll-option', this.removePollOption);
        },

        initQuizzesFeatures: function() {
            // Quizzes-specific functionality
            $(document).on('click', '.wpsfp-add-quiz-question', this.addQuizQuestion);
            $(document).on('click', '.wpsfp-remove-quiz-question', this.removeQuizQuestion);
            $(document).on('change', '.wpsfp-question-type', this.updateQuestionSettings);
        },

        initCalculatorsFeatures: function() {
            // Calculators-specific functionality
            this.initFormulaBuilder();
        },

        initConditionalLogic: function() {
            $('.wpsfp-conditional-logic').sortable({
                handle: '.wpsfp-condition-drag',
                axis: 'y'
            });

            $(document).on('click', '.wpsfp-add-condition', this.addCondition);
            $(document).on('click', '.wpsfp-remove-condition', this.removeCondition);
        },

        initFormulaBuilder: function() {
            // Calculator formula builder
            const $formulaBuilder = $('.wpsfp-formula-builder');
            if ($formulaBuilder.length) {
                this.setupFormulaAutocomplete($formulaBuilder);
            }
        },

        addPollOption: function(e) {
            e.preventDefault();
            const $container = $(this).closest('.wpsfp-poll-options');
            const $lastOption = $container.find('.wpsfp-poll-option:last');
            const $newOption = $lastOption.clone();

            // Clear values and update names/IDs
            $newOption.find('input').val('').each(function(index) {
                const name = $(this).attr('name');
                if (name) {
                    const newName = name.replace(/\[(\d+)\]/, function(match, num) {
                        return '[' + (parseInt(num) + 1) + ']';
                    });
                    $(this).attr('name', newName);
                }
            });

            $container.append($newOption);
        },

        removePollOption: function(e) {
            e.preventDefault();
            if ($(this).closest('.wpsfp-poll-options').find('.wpsfp-poll-option').length > 2) {
                $(this).closest('.wpsfp-poll-option').remove();
            }
        },

        collectFormData: function() {
            const formData = {};

            // Collect all form fields
            $('.wpsfp-module-editor input, .wpsfp-module-editor select, .wpsfp-module-editor textarea').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    if ($(this).is(':checkbox') || $(this).is(':radio')) {
                        if ($(this).is(':checked')) {
                            formData[name] = $(this).val();
                        }
                    } else {
                        formData[name] = $(this).val();
                    }
                }
            });

            return formData;
        },

        saveModule: function(e) {
            e.preventDefault();
            const $button = $(this);
            const originalText = $button.text();

            $button.text('Saving...').prop('disabled', true);

            const formData = WPSFP_ModulesAdmin.collectFormData();

            $.ajax({
                url: wpsfp_modules.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpsfp_save_module',
                    nonce: wpsfp_modules.nonce,
                    module_data: formData
                },
                success: function(response) {
                    if (response.success) {
                        WPSFP_ModulesAdmin.showNotice(wpsfp_modules.strings.saved, 'success');
                    } else {
                        WPSFP_ModulesAdmin.showNotice(response.data || wpsfp_modules.strings.error, 'error');
                    }
                },
                error: function() {
                    WPSFP_ModulesAdmin.showNotice(wpsfp_modules.strings.error, 'error');
                },
                complete: function() {
                    $button.text(originalText).prop('disabled', false);
                }
            });
        },

        showNotice: function(message, type) {
            const $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wpsfp-module-editor').prepend($notice);

            setTimeout(function() {
                $notice.fadeOut();
            }, 3000);
        }
    };

    // Initialize when DOM is ready
    $(document).ready(function() {
        WPSFP_ModulesAdmin.init();
    });

    // Export for external use
    window.WPSFP_ModulesAdmin = WPSFP_ModulesAdmin;

})(jQuery);