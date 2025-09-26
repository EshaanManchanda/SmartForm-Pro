/**
 * WP SmartForms Pro - Enhanced Admin JavaScript
 * Modern form builder with advanced UI components
 */

(function($) {
    'use strict';

    // Main Admin Object
    var WPSFP_Admin = {
        // Core properties
        formBuilder: null,
        currentFormConfig: {},
        selectedField: null,
        fieldCounter: 0,
        isDragging: false,
        notifications: [],

        // UI elements cache
        $formPreview: null,
        $fieldSidebar: null,
        $propertiesPanel: null,

        // Field type definitions with enhanced metadata
        fieldTypes: {
            text: {
                name: 'Text Input',
                description: 'Single line text field',
                icon: 'dashicons-edit',
                category: 'basic',
                config: {
                    type: 'text',
                    placeholder: 'Enter text...',
                    required: false,
                    maxlength: 255,
                    validation: 'none'
                }
            },
            textarea: {
                name: 'Textarea',
                description: 'Multi-line text area',
                icon: 'dashicons-text',
                category: 'basic',
                config: {
                    type: 'textarea',
                    placeholder: 'Enter your message...',
                    required: false,
                    rows: 4,
                    maxlength: 1000
                }
            },
            email: {
                name: 'Email',
                description: 'Email address field',
                icon: 'dashicons-email-alt',
                category: 'basic',
                config: {
                    type: 'email',
                    placeholder: 'your@email.com',
                    required: true,
                    validation: 'email'
                }
            },
            phone: {
                name: 'Phone',
                description: 'Phone number field',
                icon: 'dashicons-phone',
                category: 'basic',
                config: {
                    type: 'tel',
                    placeholder: '+1 (555) 123-4567',
                    required: false,
                    validation: 'phone'
                }
            },
            select: {
                name: 'Dropdown',
                description: 'Dropdown select field',
                icon: 'dashicons-arrow-down-alt2',
                category: 'choice',
                config: {
                    type: 'select',
                    required: false,
                    multiple: false,
                    options: [
                        { label: 'Option 1', value: 'option1' },
                        { label: 'Option 2', value: 'option2' },
                        { label: 'Option 3', value: 'option3' }
                    ]
                }
            },
            radio: {
                name: 'Radio Buttons',
                description: 'Single choice radio buttons',
                icon: 'dashicons-marker',
                category: 'choice',
                config: {
                    type: 'radio',
                    required: false,
                    options: [
                        { label: 'Yes', value: 'yes' },
                        { label: 'No', value: 'no' }
                    ]
                }
            },
            checkbox: {
                name: 'Checkboxes',
                description: 'Multiple choice checkboxes',
                icon: 'dashicons-yes',
                category: 'choice',
                config: {
                    type: 'checkbox',
                    required: false,
                    options: [
                        { label: 'Option A', value: 'a' },
                        { label: 'Option B', value: 'b' },
                        { label: 'Option C', value: 'c' }
                    ]
                }
            },
            number: {
                name: 'Number',
                description: 'Numeric input field',
                icon: 'dashicons-calculator',
                category: 'advanced',
                config: {
                    type: 'number',
                    placeholder: '0',
                    required: false,
                    min: null,
                    max: null,
                    step: 1
                }
            },
            date: {
                name: 'Date Picker',
                description: 'Date selection field',
                icon: 'dashicons-calendar-alt',
                category: 'advanced',
                config: {
                    type: 'date',
                    required: false,
                    min_date: null,
                    max_date: null,
                    format: 'Y-m-d'
                }
            },
            file: {
                name: 'File Upload',
                description: 'File upload field',
                icon: 'dashicons-upload',
                category: 'advanced',
                config: {
                    type: 'file',
                    required: false,
                    multiple: false,
                    accept: '*',
                    max_size: '2MB'
                }
            },
            step: {
                name: 'Step Break',
                description: 'Create multi-step forms',
                icon: 'dashicons-controls-forward',
                category: 'layout',
                config: {
                    type: 'step',
                    step_title: 'Step Title',
                    step_description: '',
                    show_progress: true,
                    allow_back: true
                }
            },
            section: {
                name: 'Section Divider',
                description: 'Group fields into sections',
                icon: 'dashicons-minus',
                category: 'layout',
                config: {
                    type: 'section',
                    section_title: 'Section Title',
                    section_description: '',
                    collapsible: false,
                    collapsed: false
                }
            }
        },

        // Initialize the admin interface
        init: function() {
            this.cacheElements();
            this.initFormBuilder();
            this.initSettingsTabs();
            this.initPaymentSettings();
            this.initSubmissionsTable();
            this.initNotifications();
            this.bindEvents();
            this.setupKeyboardShortcuts();
        },

        // Cache frequently used DOM elements
        cacheElements: function() {
            this.$formPreview = $('#wpsfp-form-preview');
            this.$fieldSidebar = $('.wpsfp-form-builder-sidebar');
            this.$propertiesPanel = $('.wpsfp-field-properties');
        },

        // Enhanced form builder initialization
        initFormBuilder: function() {
            var $builder = $('#wpsfp-form-builder');
            if ($builder.length === 0) return;

            // Initialize form configuration
            this.initFormConfig($builder);

            // Render field types sidebar
            this.renderFieldTypesSidebar();

            // Initialize form preview area
            this.renderFormPreview();

            // Setup drag and drop functionality
            this.initDragAndDrop();

            // Initialize properties panel
            this.initFieldPropertyPanel();

            // Setup form validation
            this.initFormValidation();

            this.showNotification('Form builder initialized successfully!', 'success');
        },

        // Initialize form configuration
        initFormConfig: function($builder) {
            var formConfigData = $builder.data('form-config');
            if (formConfigData) {
                try {
                    this.currentFormConfig = JSON.parse(formConfigData);
                } catch (e) {
                    this.currentFormConfig = this.getDefaultFormConfig();
                    this.showNotification('Invalid form configuration. Using defaults.', 'warning');
                }
            } else {
                this.currentFormConfig = this.getDefaultFormConfig();
            }
        },

        // Get default form configuration
        getDefaultFormConfig: function() {
            return {
                fields: [],
                settings: {
                    form_name: 'New Form',
                    submit_button_text: 'Submit',
                    success_message: 'Thank you! Your form has been submitted.',
                    redirect_url: '',
                    email_notifications: true,
                    store_submissions: true,
                    form_styling: {
                        theme: 'default',
                        custom_css: ''
                    }
                },
                integrations: {},
                created_at: new Date().toISOString(),
                updated_at: new Date().toISOString()
            };
        },

        // Initialize notifications system
        initNotifications: function() {
            // Create notifications container if it doesn't exist
            if (!$('.wpsfp-notifications-container').length) {
                $('body').append('<div class="wpsfp-notifications-container"></div>');
            }
        },

        // Show notification with enhanced styling
        showNotification: function(message, type, duration) {
            type = type || 'info';
            duration = duration || 5000;

            var icons = {
                success: 'dashicons-yes-alt',
                error: 'dashicons-dismiss',
                warning: 'dashicons-warning',
                info: 'dashicons-info'
            };

            var notificationId = 'wpsfp-notification-' + Date.now();
            var notificationHtml = '<div class="wpsfp-notification ' + type + ' wpsfp-fade-in" id="' + notificationId + '">' +
                '<div class="wpsfp-notification-icon">' +
                '<span class="dashicons ' + icons[type] + '"></span>' +
                '</div>' +
                '<div class="wpsfp-notification-content">' +
                '<div class="wpsfp-notification-message">' + message + '</div>' +
                '</div>' +
                '<button class="wpsfp-notification-close">' +
                '<span class="dashicons dashicons-no-alt"></span>' +
                '</button>' +
                '</div>';

            var $notification = $(notificationHtml);
            $('.wpsfp-notifications-container').append($notification);

            // Auto-remove after duration
            setTimeout(function() {
                $notification.removeClass('wpsfp-fade-in').addClass('wpsfp-fade-out');
                setTimeout(function() {
                    $notification.remove();
                }, 300);
            }, duration);

            // Manual close handler
            $notification.find('.wpsfp-notification-close').on('click', function() {
                $notification.removeClass('wpsfp-fade-in').addClass('wpsfp-fade-out');
                setTimeout(function() {
                    $notification.remove();
                }, 300);
            });

            return notificationId;
        },

        // Setup keyboard shortcuts
        setupKeyboardShortcuts: function() {
            var self = this;

            $(document).on('keydown', function(e) {
                // Escape key - close panels
                if (e.keyCode === 27) {
                    self.closeFieldSettings();
                }

                // Ctrl/Cmd + S - save form
                if ((e.ctrlKey || e.metaKey) && e.keyCode === 83) {
                    e.preventDefault();
                    self.saveFormConfig();
                    self.showNotification('Form saved!', 'success');
                }

                // Delete key - delete selected field
                if (e.keyCode === 46 && self.selectedField) {
                    self.deleteField(self.selectedField);
                }

                // Ctrl/Cmd + D - duplicate selected field
                if ((e.ctrlKey || e.metaKey) && e.keyCode === 68 && self.selectedField) {
                    e.preventDefault();
                    self.duplicateField(self.selectedField);
                }
            });
        },

        // Initialize form validation
        initFormValidation: function() {
            // Add real-time validation for form configuration
            var self = this;

            // Validate required fields
            setInterval(function() {
                self.validateFormConfig();
            }, 5000);
        },

        // Validate form configuration
        validateFormConfig: function() {
            var issues = [];

            if (!this.currentFormConfig.fields || this.currentFormConfig.fields.length === 0) {
                issues.push('Form has no fields');
            }

            // Check for duplicate field names
            var fieldNames = {};
            this.currentFormConfig.fields.forEach(function(field) {
                if (fieldNames[field.name]) {
                    issues.push('Duplicate field name: ' + field.name);
                } else {
                    fieldNames[field.name] = true;
                }
            });

            // Update validation status
            this.formValidationIssues = issues;
        },

        // Save form configuration with validation
        saveFormConfig: function() {
            this.currentFormConfig.updated_at = new Date().toISOString();

            // Update hidden field
            $('#wpsfp_form_config').val(JSON.stringify(this.currentFormConfig));

            // Trigger save event
            $(document).trigger('wpsfp:form_saved', [this.currentFormConfig]);
        },

        // Enhanced settings tabs with improved UX
        initSettingsTabs: function() {
            $('.nav-tab').on('click', function(e) {
                e.preventDefault();
                var target = $(this).attr('href');

                // Remove active states
                $('.nav-tab').removeClass('nav-tab-active');
                $('.tab-content').removeClass('active');

                // Add active states
                $(this).addClass('nav-tab-active');
                $(target).addClass('active').addClass('wpsfp-fade-in');

                // Store active tab
                localStorage.setItem('wpsfp_active_tab', target);
            });

            // Restore active tab
            var activeTab = localStorage.getItem('wpsfp_active_tab');
            if (activeTab && $(activeTab).length) {
                $('.nav-tab[href="' + activeTab + '"]').trigger('click');
            }
        },

        // Enhanced payment settings
        initPaymentSettings: function() {
            $('#wpsfp_enable_payment').on('change', function() {
                var $paymentSettings = $('.wpsfp-payment-settings');
                if ($(this).is(':checked')) {
                    $paymentSettings.slideDown();
                } else {
                    $paymentSettings.slideUp();
                }
            });

            // Initialize payment gateway tabs
            $('.wpsfp-gateway-tab').on('click', function(e) {
                e.preventDefault();
                var gateway = $(this).data('gateway');

                $('.wpsfp-gateway-tab').removeClass('active');
                $('.wpsfp-gateway-settings').removeClass('active');

                $(this).addClass('active');
                $('.wpsfp-gateway-settings[data-gateway="' + gateway + '"]').addClass('active');
            });
        },

        // Enhanced submissions table
        initSubmissionsTable: function() {
            // Add search functionality
            $('#wpsfp-submissions-search').on('input', function() {
                var searchTerm = $(this).val().toLowerCase();
                $('.wpsfp-submission-row').each(function() {
                    var text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(searchTerm) !== -1);
                });
            });

            // Add bulk actions
            $('#wpsfp-bulk-actions').on('change', function() {
                var action = $(this).val();
                if (action) {
                    $('#wpsfp-bulk-apply').prop('disabled', false);
                }
            });

            $('#wpsfp-bulk-apply').on('click', function() {
                var action = $('#wpsfp-bulk-actions').val();
                var selected = $('.wpsfp-submission-checkbox:checked');

                if (selected.length === 0) {
                    alert('Please select submissions to perform bulk action.');
                    return;
                }

                // Perform bulk action
                this.performBulkAction(action, selected);
            }.bind(this));
        },

        // Perform bulk action on submissions
        performBulkAction: function(action, selectedSubmissions) {
            var ids = [];
            selectedSubmissions.each(function() {
                ids.push($(this).val());
            });

            $.ajax({
                url: wpsfp_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpsfp_bulk_submissions',
                    bulk_action: action,
                    submission_ids: ids,
                    nonce: wpsfp_admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data || 'Error performing bulk action.');
                    }
                }
            });
        },

        // Render enhanced field types sidebar
        renderFieldTypesSidebar: function() {
            var self = this;
            var $sidebar = this.$fieldSidebar;
            if (!$sidebar.length) return;

            // Group field types by category
            var categories = this.groupFieldTypesByCategory();

            var sidebarHtml = '<div class="wpsfp-sidebar-header">' +
                '<h3 class="wpsfp-sidebar-title">Field Types</h3>' +
                '<div class="wpsfp-field-search">' +
                '<input type="text" class="wpsfp-input wpsfp-input-sm" placeholder="Search fields..." id="wpsfp-field-search">' +
                '</div>' +
                '</div>' +
                '<div class="wpsfp-sidebar-body">';

            // Render categories
            for (var categoryKey in categories) {
                var category = categories[categoryKey];
                sidebarHtml += '<div class="wpsfp-field-category" data-category="' + categoryKey + '">' +
                    '<h4 class="wpsfp-category-title">' + this.getCategoryName(categoryKey) + '</h4>' +
                    '<div class="wpsfp-field-types">';

                for (var i = 0; i < category.length; i++) {
                    var field = category[i];
                    sidebarHtml += this.renderFieldTypeButton(field.key, field);
                }

                sidebarHtml += '</div></div>';
            }

            sidebarHtml += '</div>';
            $sidebar.html(sidebarHtml);

            // Initialize field search
            this.initFieldSearch();
        },

        // Group field types by category
        groupFieldTypesByCategory: function() {
            var categories = {};

            for (var key in this.fieldTypes) {
                var field = this.fieldTypes[key];
                var category = field.category || 'basic';

                if (!categories[category]) {
                    categories[category] = [];
                }

                categories[category].push({
                    key: key,
                    name: field.name,
                    description: field.description,
                    icon: field.icon,
                    category: field.category
                });
            }

            return categories;
        },

        // Get category display name
        getCategoryName: function(categoryKey) {
            var names = {
                'basic': 'Basic Fields',
                'choice': 'Choice Fields',
                'advanced': 'Advanced Fields',
                'layout': 'Layout & Structure'
            };
            return names[categoryKey] || categoryKey;
        },

        // Render individual field type button
        renderFieldTypeButton: function(key, field) {
            return '<div class="wpsfp-field-type" data-type="' + key + '" draggable="true">' +
                '<div class="wpsfp-field-type-icon">' +
                '<span class="' + (field.icon || 'dashicons-admin-generic') + '"></span>' +
                '</div>' +
                '<div class="wpsfp-field-type-info">' +
                '<h5 class="wpsfp-field-type-name">' + field.name + '</h5>' +
                '<p class="wpsfp-field-type-desc">' + field.description + '</p>' +
                '</div>' +
                '</div>';
        },

        // Initialize field search functionality
        initFieldSearch: function() {
            var self = this;
            var $searchInput = $('#wpsfp-field-search');

            if (!$searchInput.length) return;

            $searchInput.on('input', function() {
                var searchTerm = $(this).val().toLowerCase();
                self.filterFieldTypes(searchTerm);
            });

            // Clear search on escape
            $searchInput.on('keydown', function(e) {
                if (e.keyCode === 27) { // Escape key
                    $(this).val('');
                    self.filterFieldTypes('');
                }
            });
        },

        // Filter field types based on search term
        filterFieldTypes: function(searchTerm) {
            var $fieldTypes = $('.wpsfp-field-type');
            var $categories = $('.wpsfp-field-category');

            if (!searchTerm) {
                $fieldTypes.show();
                $categories.show();
                return;
            }

            $fieldTypes.each(function() {
                var $field = $(this);
                var fieldName = $field.find('.wpsfp-field-type-name').text().toLowerCase();
                var fieldDesc = $field.find('.wpsfp-field-type-desc').text().toLowerCase();

                if (fieldName.includes(searchTerm) || fieldDesc.includes(searchTerm)) {
                    $field.show();
                } else {
                    $field.hide();
                }
            });

            // Hide empty categories
            $categories.each(function() {
                var $category = $(this);
                var hasVisibleFields = $category.find('.wpsfp-field-type:visible').length > 0;
                $category.toggle(hasVisibleFields);
            });
        },

        // Enhanced form preview rendering with multi-step support
        renderFormPreview: function() {
            var self = this;
            var fields = this.currentFormConfig.fields || [];

            if (fields.length === 0) {
                this.$formPreview.addClass('empty').html(
                    '<div class="wpsfp-empty-drop-zone">' +
                    '<div class="wpsfp-empty-icon">' +
                    '<span class="dashicons dashicons-feedback"></span>' +
                    '</div>' +
                    '<h3>Start Building Your Form</h3>' +
                    '<p>Drag field types from the sidebar to begin</p>' +
                    '</div>'
                );
                return;
            }

            this.$formPreview.removeClass('empty');

            // Check if form has steps
            var hasSteps = fields.some(function(field) {
                return field.type === 'step';
            });

            var html = '';

            if (hasSteps) {
                html += this.renderMultiStepForm(fields);
            } else {
                html += this.renderSingleStepForm(fields);
            }

            this.$formPreview.html(html);

            // Re-apply event handlers
            this.bindFieldEvents();
        },

        // Render multi-step form with progress indicator
        renderMultiStepForm: function(fields) {
            var self = this;
            var steps = this.organizeFieldsIntoSteps(fields);
            var html = '';

            // Render progress indicator
            if (steps.length > 1) {
                html += '<div class="wpsfp-step-progress">';
                html += '<div class="wpsfp-progress-bar">';
                html += '<div class="wpsfp-progress-fill" style="width: ' + (100 / steps.length) + '%"></div>';
                html += '</div>';
                html += '<div class="wpsfp-step-indicators">';

                steps.forEach(function(step, index) {
                    var stepClass = index === 0 ? 'active' : '';
                    html += '<div class="wpsfp-step-indicator ' + stepClass + '" data-step="' + index + '">' +
                        '<div class="wpsfp-step-number">' + (index + 1) + '</div>' +
                        '<div class="wpsfp-step-title">' + (step.title || 'Step ' + (index + 1)) + '</div>' +
                        '</div>';
                });

                html += '</div></div>';
            }

            // Render step content
            html += '<div class="wpsfp-multi-step-content">';

            steps.forEach(function(step, stepIndex) {
                var stepClass = stepIndex === 0 ? 'active' : '';
                html += '<div class="wpsfp-step-content ' + stepClass + '" data-step="' + stepIndex + '">';

                if (step.title || step.description) {
                    html += '<div class="wpsfp-step-header">';
                    if (step.title) {
                        html += '<h3 class="wpsfp-step-title">' + step.title + '</h3>';
                    }
                    if (step.description) {
                        html += '<p class="wpsfp-step-description">' + step.description + '</p>';
                    }
                    html += '</div>';
                }

                step.fields.forEach(function(field, index) {
                    html += self.renderFieldPreview(field, index);
                });

                html += '</div>';
            });

            // Add step navigation
            if (steps.length > 1) {
                html += '<div class="wpsfp-step-navigation">';
                html += '<button type="button" class="wpsfp-button wpsfp-button-ghost wpsfp-step-prev" disabled>Previous</button>';
                html += '<button type="button" class="wpsfp-button wpsfp-button-primary wpsfp-step-next">Next</button>';
                html += '</div>';
            }

            html += '</div>';

            return html;
        },

        // Render single step form
        renderSingleStepForm: function(fields) {
            var self = this;
            var html = '';

            fields.forEach(function(field, index) {
                html += self.renderFieldPreview(field, index);
            });

            return html;
        },

        // Organize fields into steps
        organizeFieldsIntoSteps: function(fields) {
            var steps = [];
            var currentStep = {
                title: '',
                description: '',
                fields: []
            };

            fields.forEach(function(field) {
                if (field.type === 'step') {
                    // Save current step if it has fields
                    if (currentStep.fields.length > 0) {
                        steps.push(currentStep);
                    }

                    // Start new step
                    currentStep = {
                        title: field.step_title || '',
                        description: field.step_description || '',
                        fields: []
                    };
                } else {
                    currentStep.fields.push(field);
                }
            });

            // Add final step
            if (currentStep.fields.length > 0) {
                steps.push(currentStep);
            }

            // If no steps were found, create a default step
            if (steps.length === 0) {
                steps.push({
                    title: '',
                    description: '',
                    fields: fields
                });
            }

            return steps;
        },

        // Render individual field preview
        renderFieldPreview: function(field, index) {
            if (field.type === 'step') {
                return ''; // Steps are handled separately
            }

            if (field.type === 'section') {
                return this.renderSectionDivider(field);
            }

            var fieldHtml = '<div class="wpsfp-form-field" data-field-id="' + field.id + '" data-field-index="' + index + '">' +
                '<div class="wpsfp-field-header">' +
                '<div class="wpsfp-field-drag-handle">' +
                '<span class="dashicons dashicons-move"></span>' +
                '</div>' +
                '<span class="wpsfp-field-label">' + field.type.toUpperCase() + '</span>' +
                '<div class="wpsfp-field-controls">' +
                '<button class="wpsfp-field-control wpsfp-field-control-settings" data-action="settings" title="Settings">' +
                '<span class="dashicons dashicons-admin-settings"></span>' +
                '</button>' +
                '<button class="wpsfp-field-control wpsfp-field-control-duplicate" data-action="duplicate" title="Duplicate">' +
                '<span class="dashicons dashicons-admin-page"></span>' +
                '</button>' +
                '<button class="wpsfp-field-control wpsfp-field-control-delete" data-action="delete" title="Delete">' +
                '<span class="dashicons dashicons-trash"></span>' +
                '</button>' +
                '</div>' +
                '</div>' +
                '<div class="wpsfp-field-content">' +
                this.renderFieldElement(field) +
                '</div>' +
                '</div>';

            return fieldHtml;
        },

        // Render section divider
        renderSectionDivider: function(field) {
            var html = '<div class="wpsfp-section-divider" data-field-id="' + field.id + '">' +
                '<div class="wpsfp-section-header">' +
                '<h4 class="wpsfp-section-title">' + (field.section_title || 'Section') + '</h4>';

            if (field.section_description) {
                html += '<p class="wpsfp-section-description">' + field.section_description + '</p>';
            }

            html += '</div></div>';
            return html;
        },

        // Render the actual field element based on type
        renderFieldElement: function(field) {
            var element = '';
            var requiredMark = field.required ? ' <span class="required">*</span>' : '';
            var labelHtml = '<label class="wpsfp-label">' + (field.label || 'Untitled Field') + requiredMark + '</label>';
            var descHtml = field.description ? '<p class="wpsfp-field-description">' + field.description + '</p>' : '';

            switch (field.type) {
                case 'text':
                case 'email':
                case 'phone':
                case 'url':
                    element = labelHtml +
                        '<input type="' + field.type + '" class="wpsfp-input" placeholder="' + (field.placeholder || '') + '" disabled>' +
                        descHtml;
                    break;

                case 'textarea':
                    element = labelHtml +
                        '<textarea class="wpsfp-textarea" rows="' + (field.rows || 4) + '" placeholder="' + (field.placeholder || '') + '" disabled></textarea>' +
                        descHtml;
                    break;

                case 'select':
                    var optionsHtml = '';
                    if (field.options && field.options.length > 0) {
                        field.options.forEach(function(option) {
                            optionsHtml += '<option value="' + option.value + '">' + option.label + '</option>';
                        });
                    }
                    element = labelHtml +
                        '<select class="wpsfp-select" disabled>' +
                        '<option value="">-- Select an option --</option>' +
                        optionsHtml +
                        '</select>' +
                        descHtml;
                    break;

                case 'radio':
                    element = labelHtml;
                    if (field.options && field.options.length > 0) {
                        field.options.forEach(function(option, i) {
                            element += '<div class="wpsfp-radio">' +
                                '<input type="radio" id="' + field.id + '_' + i + '" name="' + field.id + '" value="' + option.value + '" disabled>' +
                                '<div class="wpsfp-radio-mark"></div>' +
                                '<label for="' + field.id + '_' + i + '">' + option.label + '</label>' +
                                '</div>';
                        });
                    }
                    element += descHtml;
                    break;

                case 'checkbox':
                    element = labelHtml;
                    if (field.options && field.options.length > 0) {
                        field.options.forEach(function(option, i) {
                            element += '<div class="wpsfp-checkbox">' +
                                '<input type="checkbox" id="' + field.id + '_' + i + '" name="' + field.id + '[]" value="' + option.value + '" disabled>' +
                                '<div class="wpsfp-checkbox-mark"></div>' +
                                '<label for="' + field.id + '_' + i + '">' + option.label + '</label>' +
                                '</div>';
                        });
                    }
                    element += descHtml;
                    break;

                case 'number':
                    element = labelHtml +
                        '<input type="number" class="wpsfp-input" placeholder="' + (field.placeholder || '0') + '" ' +
                        (field.min !== null ? 'min="' + field.min + '" ' : '') +
                        (field.max !== null ? 'max="' + field.max + '" ' : '') +
                        (field.step !== null ? 'step="' + field.step + '" ' : '') +
                        'disabled>' +
                        descHtml;
                    break;

                case 'date':
                    element = labelHtml +
                        '<input type="date" class="wpsfp-input" disabled>' +
                        descHtml;
                    break;

                case 'file':
                    element = labelHtml +
                        '<div class="wpsfp-file-upload">' +
                        '<input type="file" class="wpsfp-file-input" ' +
                        (field.multiple ? 'multiple ' : '') +
                        (field.accept ? 'accept="' + field.accept + '" ' : '') +
                        'disabled>' +
                        '<div class="wpsfp-file-upload-text">' +
                        '<span class="dashicons dashicons-upload"></span>' +
                        '<span>Choose ' + (field.multiple ? 'files' : 'file') + '</span>' +
                        '</div>' +
                        '</div>' +
                        descHtml;
                    break;

                default:
                    element = labelHtml +
                        '<div class="wpsfp-field-placeholder">Unknown field type: ' + field.type + '</div>' +
                        descHtml;
            }

            return element;
        },

        // Initialize drag and drop with step support
        initDragAndDrop: function() {
            var self = this;

            // Initialize drag and drop with enhanced features
            this.initFieldTypesDraggable();
            this.initFormPreviewSortable();
            this.initDragVisualFeedback();
        },

        // Initialize field property panel
        initFieldPropertyPanel: function() {
            // Property panel will be implemented later
        },

        // Bind field-specific events
        bindFieldEvents: function() {
            var self = this;

            // Field selection
            $(document).off('click', '.wpsfp-form-field').on('click', '.wpsfp-form-field', function(e) {
                e.stopPropagation();
                var fieldId = $(this).data('field-id');
                self.selectField(fieldId);
            });

            // Field control actions
            $(document).off('click', '.wpsfp-field-control').on('click', '.wpsfp-field-control', function(e) {
                e.stopPropagation();
                var action = $(this).data('action');
                var $field = $(this).closest('.wpsfp-form-field');
                var fieldId = $field.data('field-id');

                switch (action) {
                    case 'settings':
                        self.openFieldSettings(fieldId);
                        break;
                    case 'duplicate':
                        self.duplicateField(fieldId);
                        break;
                    case 'delete':
                        self.deleteField(fieldId);
                        break;
                }
            });

            // Multi-step navigation
            $(document).off('click', '.wpsfp-step-next').on('click', '.wpsfp-step-next', function(e) {
                e.preventDefault();
                self.nextStep();
            });

            $(document).off('click', '.wpsfp-step-prev').on('click', '.wpsfp-step-prev', function(e) {
                e.preventDefault();
                self.prevStep();
            });
        },

        // Multi-step navigation functions
        nextStep: function() {
            var $current = $('.wpsfp-step-content.active');
            var $next = $current.next('.wpsfp-step-content');

            if ($next.length) {
                $current.removeClass('active');
                $next.addClass('active');

                // Update progress
                this.updateStepProgress();

                // Update navigation buttons
                this.updateStepNavigation();
            }
        },

        prevStep: function() {
            var $current = $('.wpsfp-step-content.active');
            var $prev = $current.prev('.wpsfp-step-content');

            if ($prev.length) {
                $current.removeClass('active');
                $prev.addClass('active');

                // Update progress
                this.updateStepProgress();

                // Update navigation buttons
                this.updateStepNavigation();
            }
        },

        updateStepProgress: function() {
            var currentStepIndex = $('.wpsfp-step-content.active').data('step') || 0;
            var totalSteps = $('.wpsfp-step-content').length;
            var progressPercent = ((currentStepIndex + 1) / totalSteps) * 100;

            $('.wpsfp-progress-fill').css('width', progressPercent + '%');

            // Update step indicators
            $('.wpsfp-step-indicator').removeClass('active completed');
            $('.wpsfp-step-indicator').each(function(index) {
                if (index < currentStepIndex) {
                    $(this).addClass('completed');
                } else if (index === currentStepIndex) {
                    $(this).addClass('active');
                }
            });
        },

        updateStepNavigation: function() {
            var $current = $('.wpsfp-step-content.active');
            var currentIndex = $current.data('step') || 0;
            var totalSteps = $('.wpsfp-step-content').length;

            // Update previous button
            $('.wpsfp-step-prev').prop('disabled', currentIndex === 0);

            // Update next button
            var $nextBtn = $('.wpsfp-step-next');
            if (currentIndex === totalSteps - 1) {
                $nextBtn.text('Submit').removeClass('wpsfp-button-primary').addClass('wpsfp-button-success');
            } else {
                $nextBtn.text('Next').removeClass('wpsfp-button-success').addClass('wpsfp-button-primary');
            }
        },

        // Enhanced add field function with step support
        addField: function(fieldType, position) {
            if (!this.fieldTypes[fieldType]) {
                this.showNotification('Invalid field type: ' + fieldType, 'error');
                return;
            }

            this.fieldCounter++;
            var fieldId = 'field_' + this.fieldCounter + '_' + Date.now();
            var field = this.createFieldConfig(fieldType, fieldId);

            // Insert at specific position or append to end
            if (typeof position === 'number' && position <= this.currentFormConfig.fields.length) {
                this.currentFormConfig.fields.splice(position, 0, field);
            } else {
                this.currentFormConfig.fields.push(field);
            }

            this.renderFormPreview();
            this.saveFormConfig();

            // Show appropriate notification
            var message = fieldType === 'step' ? 'Step break added!' : 'Field added successfully!';
            this.showNotification(message, 'success');

            // Auto-select the new field for editing
            setTimeout(function() {
                this.selectField(fieldId);
            }.bind(this), 100);

            return field;
        },

        // Enhanced field configuration creation
        createFieldConfig: function(fieldType, fieldId) {
            var fieldTypeConfig = this.fieldTypes[fieldType];
            if (!fieldTypeConfig) {
                return null;
            }

            // Clone the base configuration
            var config = JSON.parse(JSON.stringify(fieldTypeConfig.config));

            // Add common properties
            var fieldConfig = {
                id: fieldId,
                type: fieldType,
                name: fieldId,
                label: fieldTypeConfig.name,
                description: '',
                css_class: '',
                conditional_logic: {
                    enabled: false,
                    rules: []
                },
                validation: {
                    enabled: true,
                    rules: []
                },
                created_at: new Date().toISOString()
            };

            // Merge with field-specific config
            return Object.assign(fieldConfig, config);
        },

        // Main event binding
        bindEvents: function() {
            var self = this;

            // Global click handler for deselecting fields
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.wpsfp-form-field, .wpsfp-field-properties').length) {
                    self.deselectAllFields();
                }
            });

            // Form preview click prevention
            this.$formPreview.on('click', 'input, select, textarea, button', function(e) {
                e.preventDefault();
                return false;
            });
        },

        // Deselect all fields
        deselectAllFields: function() {
            $('.wpsfp-form-field').removeClass('selected');
            this.selectedField = null;
        },

        // ========================================
        // CONDITIONAL LOGIC SYSTEM
        // ========================================

        // Initialize conditional logic for a field
        initConditionalLogic: function(fieldId) {
            var field = this.getFieldById(fieldId);
            if (!field || !field.conditional_logic.enabled) {
                return;
            }

            this.evaluateConditionalLogic(fieldId);
        },

        // Evaluate conditional logic for all fields
        evaluateAllConditionalLogic: function() {
            var self = this;
            this.currentFormConfig.fields.forEach(function(field) {
                if (field.conditional_logic && field.conditional_logic.enabled) {
                    self.evaluateConditionalLogic(field.id);
                }
            });
        },

        // Evaluate conditional logic for a specific field
        evaluateConditionalLogic: function(fieldId) {
            var field = this.getFieldById(fieldId);
            if (!field || !field.conditional_logic.enabled || !field.conditional_logic.rules.length) {
                this.showField(fieldId);
                return;
            }

            var rules = field.conditional_logic.rules;
            var action = field.conditional_logic.action || 'show';
            var logic = field.conditional_logic.logic || 'all'; // 'all' or 'any'

            var results = [];
            for (var i = 0; i < rules.length; i++) {
                var rule = rules[i];
                var result = this.evaluateRule(rule);
                results.push(result);
            }

            var shouldShow;
            if (logic === 'all') {
                shouldShow = results.every(function(result) { return result; });
            } else {
                shouldShow = results.some(function(result) { return result; });
            }

            // Apply action
            if (action === 'show') {
                shouldShow ? this.showField(fieldId) : this.hideField(fieldId);
            } else if (action === 'hide') {
                shouldShow ? this.hideField(fieldId) : this.showField(fieldId);
            }
        },

        // Evaluate a single conditional rule
        evaluateRule: function(rule) {
            var sourceField = this.getFieldById(rule.field);
            if (!sourceField) {
                return false;
            }

            var sourceValue = this.getFieldValue(rule.field);
            var compareValue = rule.value;
            var operator = rule.operator;

            switch (operator) {
                case 'equals':
                    return sourceValue == compareValue;
                case 'not_equals':
                    return sourceValue != compareValue;
                case 'contains':
                    return sourceValue.toString().toLowerCase().indexOf(compareValue.toLowerCase()) !== -1;
                case 'not_contains':
                    return sourceValue.toString().toLowerCase().indexOf(compareValue.toLowerCase()) === -1;
                case 'starts_with':
                    return sourceValue.toString().toLowerCase().startsWith(compareValue.toLowerCase());
                case 'ends_with':
                    return sourceValue.toString().toLowerCase().endsWith(compareValue.toLowerCase());
                case 'is_empty':
                    return !sourceValue || sourceValue.toString().trim() === '';
                case 'is_not_empty':
                    return sourceValue && sourceValue.toString().trim() !== '';
                case 'greater_than':
                    return parseFloat(sourceValue) > parseFloat(compareValue);
                case 'less_than':
                    return parseFloat(sourceValue) < parseFloat(compareValue);
                case 'greater_than_equal':
                    return parseFloat(sourceValue) >= parseFloat(compareValue);
                case 'less_than_equal':
                    return parseFloat(sourceValue) <= parseFloat(compareValue);
                default:
                    return false;
            }
        },

        // Get field value from form preview (simulated)
        getFieldValue: function(fieldId) {
            var $field = $('.wpsfp-form-field[data-field-id="' + fieldId + '"]');
            if (!$field.length) {
                return '';
            }

            var field = this.getFieldById(fieldId);
            if (!field) {
                return '';
            }

            // For form builder preview, we'll use the default values or sample data
            switch (field.type) {
                case 'text':
                case 'email':
                case 'phone':
                    return field.default_value || '';
                case 'textarea':
                    return field.default_value || '';
                case 'select':
                case 'radio':
                    return field.default_value || (field.options && field.options.length ? field.options[0].value : '');
                case 'checkbox':
                    return field.checked || false;
                case 'number':
                    return field.default_value || 0;
                default:
                    return '';
            }
        },

        // Show field
        showField: function(fieldId) {
            var $field = $('.wpsfp-form-field[data-field-id="' + fieldId + '"]');
            $field.removeClass('wpsfp-field-hidden').addClass('wpsfp-field-visible');
        },

        // Hide field
        hideField: function(fieldId) {
            var $field = $('.wpsfp-form-field[data-field-id="' + fieldId + '"]');
            $field.removeClass('wpsfp-field-visible').addClass('wpsfp-field-hidden');
        },

        // Add conditional rule to field
        addConditionalRule: function(fieldId, rule) {
            var field = this.getFieldById(fieldId);
            if (!field) {
                return false;
            }

            if (!field.conditional_logic) {
                field.conditional_logic = {
                    enabled: false,
                    rules: [],
                    logic: 'all',
                    action: 'show'
                };
            }

            // Validate rule
            if (!rule.field || !rule.operator) {
                return false;
            }

            // Add unique ID to rule
            rule.id = this.generateUniqueId('rule_');

            field.conditional_logic.rules.push(rule);
            this.saveFormConfig();

            return true;
        },

        // Remove conditional rule from field
        removeConditionalRule: function(fieldId, ruleId) {
            var field = this.getFieldById(fieldId);
            if (!field || !field.conditional_logic) {
                return false;
            }

            field.conditional_logic.rules = field.conditional_logic.rules.filter(function(rule) {
                return rule.id !== ruleId;
            });

            this.saveFormConfig();
            return true;
        },

        // Toggle conditional logic for field
        toggleConditionalLogic: function(fieldId, enabled) {
            var field = this.getFieldById(fieldId);
            if (!field) {
                return false;
            }

            if (!field.conditional_logic) {
                field.conditional_logic = {
                    enabled: false,
                    rules: [],
                    logic: 'all',
                    action: 'show'
                };
            }

            field.conditional_logic.enabled = enabled;

            if (enabled) {
                this.evaluateConditionalLogic(fieldId);
            } else {
                this.showField(fieldId); // Show field when conditional logic is disabled
            }

            this.saveFormConfig();
            return true;
        },

        // Get available fields for conditional logic (excluding current field and step/section fields)
        getConditionalSourceFields: function(excludeFieldId) {
            return this.currentFormConfig.fields.filter(function(field) {
                return field.id !== excludeFieldId &&
                       field.type !== 'step' &&
                       field.type !== 'section' &&
                       field.type !== 'file'; // File fields can't be easily compared
            });
        },

        // Get conditional operators for field type
        getConditionalOperators: function(fieldType) {
            var baseOperators = [
                { value: 'equals', label: 'Equals' },
                { value: 'not_equals', label: 'Not Equals' },
                { value: 'is_empty', label: 'Is Empty' },
                { value: 'is_not_empty', label: 'Is Not Empty' }
            ];

            var textOperators = [
                { value: 'contains', label: 'Contains' },
                { value: 'not_contains', label: 'Does Not Contain' },
                { value: 'starts_with', label: 'Starts With' },
                { value: 'ends_with', label: 'Ends With' }
            ];

            var numberOperators = [
                { value: 'greater_than', label: 'Greater Than' },
                { value: 'less_than', label: 'Less Than' },
                { value: 'greater_than_equal', label: 'Greater Than or Equal' },
                { value: 'less_than_equal', label: 'Less Than or Equal' }
            ];

            switch (fieldType) {
                case 'text':
                case 'email':
                case 'phone':
                case 'textarea':
                    return baseOperators.concat(textOperators);
                case 'number':
                    return baseOperators.concat(numberOperators);
                case 'select':
                case 'radio':
                case 'checkbox':
                    return baseOperators;
                default:
                    return baseOperators;
            }
        },

        // Helper: Get field by ID
        getFieldById: function(fieldId) {
            return this.currentFormConfig.fields.find(function(field) {
                return field.id === fieldId;
            });
        },

        // ========================================
        // ADVANCED FIELD VALIDATION SYSTEM
        // ========================================

        // Initialize validation for all fields
        initValidation: function() {
            var self = this;
            this.currentFormConfig.fields.forEach(function(field) {
                if (field.validation && field.validation.enabled) {
                    self.setupFieldValidation(field.id);
                }
            });
        },

        // Setup validation for a specific field
        setupFieldValidation: function(fieldId) {
            var field = this.getFieldById(fieldId);
            if (!field || !field.validation.enabled) {
                return;
            }

            // Add validation indicators to field preview
            this.addValidationIndicators(fieldId);
        },

        // Add validation indicators to field
        addValidationIndicators: function(fieldId) {
            var $field = $('.wpsfp-form-field[data-field-id="' + fieldId + '"]');
            if (!$field.length) {
                return;
            }

            var field = this.getFieldById(fieldId);
            if (!field || !field.validation.enabled || !field.validation.rules.length) {
                return;
            }

            // Add validation indicator
            if (!$field.find('.wpsfp-field-validation-indicator').length) {
                $field.find('.wpsfp-field-header').append(
                    '<div class="wpsfp-field-validation-indicator" title="Field has validation rules"></div>'
                );
            }
        },

        // Validate field value
        validateField: function(fieldId, value) {
            var field = this.getFieldById(fieldId);
            if (!field || !field.validation.enabled) {
                return { valid: true, errors: [] };
            }

            var errors = [];
            var rules = field.validation.rules;

            for (var i = 0; i < rules.length; i++) {
                var rule = rules[i];
                var result = this.validateRule(rule, value, field);
                if (!result.valid) {
                    errors.push(result.message);
                }
            }

            return {
                valid: errors.length === 0,
                errors: errors
            };
        },

        // Validate a single rule
        validateRule: function(rule, value, field) {
            var isValid = true;
            var message = rule.message || this.getDefaultValidationMessage(rule.type);

            switch (rule.type) {
                case 'required':
                    isValid = value && value.toString().trim() !== '';
                    break;

                case 'min_length':
                    isValid = !value || value.toString().length >= parseInt(rule.value);
                    message = message.replace('{min}', rule.value);
                    break;

                case 'max_length':
                    isValid = !value || value.toString().length <= parseInt(rule.value);
                    message = message.replace('{max}', rule.value);
                    break;

                case 'pattern':
                    if (value) {
                        var regex = new RegExp(rule.value);
                        isValid = regex.test(value.toString());
                    }
                    break;

                case 'email':
                    if (value) {
                        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        isValid = emailRegex.test(value.toString());
                    }
                    break;

                case 'phone':
                    if (value) {
                        var phoneRegex = /^[\+]?[\d\s\-\(\)]{10,}$/;
                        isValid = phoneRegex.test(value.toString());
                    }
                    break;

                case 'url':
                    if (value) {
                        try {
                            new URL(value.toString());
                            isValid = true;
                        } catch (e) {
                            isValid = false;
                        }
                    }
                    break;

                case 'min_value':
                    if (value) {
                        isValid = parseFloat(value) >= parseFloat(rule.value);
                        message = message.replace('{min}', rule.value);
                    }
                    break;

                case 'max_value':
                    if (value) {
                        isValid = parseFloat(value) <= parseFloat(rule.value);
                        message = message.replace('{max}', rule.value);
                    }
                    break;

                case 'file_type':
                    if (value && field.type === 'file') {
                        var allowedTypes = rule.value.split(',').map(function(type) {
                            return type.trim().toLowerCase();
                        });
                        var fileName = value.toString().toLowerCase();
                        var extension = fileName.split('.').pop();
                        isValid = allowedTypes.includes(extension) || allowedTypes.includes('.' + extension);
                    }
                    break;

                case 'file_size':
                    // This would be handled on the client-side during actual file upload
                    break;

                case 'custom':
                    // Custom validation would be handled by custom JavaScript
                    if (rule.validator && typeof window[rule.validator] === 'function') {
                        isValid = window[rule.validator](value, field, rule);
                    }
                    break;

                default:
                    isValid = true;
            }

            return {
                valid: isValid,
                message: message
            };
        },

        // Get default validation messages
        getDefaultValidationMessage: function(ruleType) {
            var messages = {
                'required': 'This field is required.',
                'min_length': 'Please enter at least {min} characters.',
                'max_length': 'Please enter no more than {max} characters.',
                'pattern': 'Please enter a valid value.',
                'email': 'Please enter a valid email address.',
                'phone': 'Please enter a valid phone number.',
                'url': 'Please enter a valid URL.',
                'min_value': 'Please enter a value of {min} or higher.',
                'max_value': 'Please enter a value of {max} or lower.',
                'file_type': 'Please select a valid file type.',
                'file_size': 'File size is too large.',
                'custom': 'Please enter a valid value.'
            };

            return messages[ruleType] || 'Please enter a valid value.';
        },

        // Add validation rule to field
        addValidationRule: function(fieldId, rule) {
            var field = this.getFieldById(fieldId);
            if (!field) {
                return false;
            }

            if (!field.validation) {
                field.validation = {
                    enabled: false,
                    rules: []
                };
            }

            // Validate rule structure
            if (!rule.type) {
                return false;
            }

            // Add unique ID to rule
            rule.id = this.generateUniqueId('validation_');

            // Set default message if not provided
            if (!rule.message) {
                rule.message = this.getDefaultValidationMessage(rule.type);
            }

            field.validation.rules.push(rule);
            this.saveFormConfig();
            this.addValidationIndicators(fieldId);

            return true;
        },

        // Remove validation rule from field
        removeValidationRule: function(fieldId, ruleId) {
            var field = this.getFieldById(fieldId);
            if (!field || !field.validation) {
                return false;
            }

            field.validation.rules = field.validation.rules.filter(function(rule) {
                return rule.id !== ruleId;
            });

            this.saveFormConfig();

            // Update validation indicators
            if (field.validation.rules.length === 0) {
                $('.wpsfp-form-field[data-field-id="' + fieldId + '"] .wpsfp-field-validation-indicator').remove();
            }

            return true;
        },

        // Toggle validation for field
        toggleFieldValidation: function(fieldId, enabled) {
            var field = this.getFieldById(fieldId);
            if (!field) {
                return false;
            }

            if (!field.validation) {
                field.validation = {
                    enabled: false,
                    rules: []
                };
            }

            field.validation.enabled = enabled;

            if (enabled) {
                this.addValidationIndicators(fieldId);
            } else {
                $('.wpsfp-form-field[data-field-id="' + fieldId + '"] .wpsfp-field-validation-indicator').remove();
            }

            this.saveFormConfig();
            return true;
        },

        // Get available validation rules for field type
        getValidationRulesForFieldType: function(fieldType) {
            var baseRules = [
                { type: 'required', label: 'Required', hasValue: false },
                { type: 'custom', label: 'Custom Validation', hasValue: true }
            ];

            var textRules = [
                { type: 'min_length', label: 'Minimum Length', hasValue: true },
                { type: 'max_length', label: 'Maximum Length', hasValue: true },
                { type: 'pattern', label: 'Pattern (Regex)', hasValue: true }
            ];

            var emailRules = [
                { type: 'email', label: 'Valid Email', hasValue: false }
            ];

            var phoneRules = [
                { type: 'phone', label: 'Valid Phone', hasValue: false }
            ];

            var urlRules = [
                { type: 'url', label: 'Valid URL', hasValue: false }
            ];

            var numberRules = [
                { type: 'min_value', label: 'Minimum Value', hasValue: true },
                { type: 'max_value', label: 'Maximum Value', hasValue: true }
            ];

            var fileRules = [
                { type: 'file_type', label: 'Allowed File Types', hasValue: true },
                { type: 'file_size', label: 'Maximum File Size', hasValue: true }
            ];

            switch (fieldType) {
                case 'text':
                case 'textarea':
                    return baseRules.concat(textRules);
                case 'email':
                    return baseRules.concat(textRules, emailRules);
                case 'phone':
                    return baseRules.concat(textRules, phoneRules);
                case 'number':
                    return baseRules.concat(numberRules);
                case 'file':
                    return baseRules.concat(fileRules);
                case 'select':
                case 'radio':
                case 'checkbox':
                    return baseRules;
                default:
                    return baseRules;
            }
        },

        // Bulk validate form
        validateForm: function() {
            var errors = [];
            var self = this;

            this.currentFormConfig.fields.forEach(function(field) {
                if (field.validation && field.validation.enabled) {
                    // Get sample value for validation (in a real form, this would be user input)
                    var value = self.getFieldValue(field.id);
                    var result = self.validateField(field.id, value);

                    if (!result.valid) {
                        errors.push({
                            fieldId: field.id,
                            fieldLabel: field.label,
                            errors: result.errors
                        });
                    }
                }
            });

            return {
                valid: errors.length === 0,
                errors: errors
            };
        },

        // Show validation errors (for form preview)
        showValidationErrors: function(errors) {
            // Clear existing error displays
            $('.wpsfp-field-error').remove();

            errors.forEach(function(fieldError) {
                var $field = $('.wpsfp-form-field[data-field-id="' + fieldError.fieldId + '"]');
                if ($field.length) {
                    $field.addClass('wpsfp-field-has-error');

                    var errorHtml = '<div class="wpsfp-field-error">';
                    fieldError.errors.forEach(function(error) {
                        errorHtml += '<div class="wpsfp-error-message">' + error + '</div>';
                    });
                    errorHtml += '</div>';

                    $field.append(errorHtml);
                }
            });
        },

        // Clear validation errors
        clearValidationErrors: function() {
            $('.wpsfp-field-error').remove();
            $('.wpsfp-form-field').removeClass('wpsfp-field-has-error');
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        WPSFP_Admin.init();
    });

    // Add placeholder functions for missing methods
    WPSFP_Admin.initFieldTypesDraggable = function() {
        // Drag and drop implementation
    };

    WPSFP_Admin.initFormPreviewSortable = function() {
        // Sortable implementation
    };

    WPSFP_Admin.initDragVisualFeedback = function() {
        // Visual feedback implementation
    };

    WPSFP_Admin.selectField = function(fieldId) {
        // Field selection implementation
    };

    WPSFP_Admin.openFieldSettings = function(fieldId) {
        // Open field settings panel
    };

    WPSFP_Admin.duplicateField = function(fieldId) {
        // Duplicate field implementation
    };

    WPSFP_Admin.deleteField = function(fieldId) {
        // Delete field implementation
    };

    // Export for global access
    window.WPSFP_Admin = WPSFP_Admin;

})(jQuery);