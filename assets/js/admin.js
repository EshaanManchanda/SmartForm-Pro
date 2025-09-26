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

        // Render enhanced field types sidebar
        renderFieldTypesSidebar: function() {
            var $sidebar = this.$fieldSidebar;
            if (!$sidebar.length) return;

            // Group field types by category
            var categories = this.groupFieldTypesByCategory();

            var sidebarHtml = '<div class="wpsfp-sidebar-header">' +
                '<h3 class="wpsfp-sidebar-title">' + wpsfp_admin.strings.field_types + '</h3>' +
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
                    ...field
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
                'layout': 'Layout & Design'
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

        // Enhanced drag and drop functionality
        initDragAndDrop: function() {
            var self = this;

            // Initialize drag and drop with enhanced features
            this.initFieldTypesDraggable();
            this.initFormPreviewSortable();
            this.initDragVisualFeedback();
        },

        // Initialize draggable field types
        initFieldTypesDraggable: function() {
            var self = this;

            $(document).on('dragstart', '.wpsfp-field-type', function(e) {
                self.isDragging = true;
                var fieldType = $(this).data('type');

                // Set drag data
                e.originalEvent.dataTransfer.setData('text/plain', fieldType);
                e.originalEvent.dataTransfer.effectAllowed = 'copy';

                // Add visual feedback
                $(this).addClass('wpsfp-dragging');
                self.$formPreview.addClass('wpsfp-drag-active');

                // Create custom drag image
                var dragImage = this.cloneNode(true);
                dragImage.style.transform = 'rotate(5deg)';
                dragImage.style.opacity = '0.8';
                document.body.appendChild(dragImage);
                e.originalEvent.dataTransfer.setDragImage(dragImage, 50, 25);
                setTimeout(function() {
                    document.body.removeChild(dragImage);
                }, 0);
            });

            $(document).on('dragend', '.wpsfp-field-type', function(e) {
                self.isDragging = false;
                $(this).removeClass('wpsfp-dragging');
                self.$formPreview.removeClass('wpsfp-drag-active wpsfp-dragover');
            });
        },

        // Initialize sortable form preview
        initFormPreviewSortable: function() {
            var self = this;

            this.$formPreview.on('dragover', function(e) {
                e.preventDefault();
                e.originalEvent.dataTransfer.dropEffect = 'copy';
                $(this).addClass('wpsfp-dragover');
            });

            this.$formPreview.on('dragleave', function(e) {
                if (!self.$formPreview[0].contains(e.relatedTarget)) {
                    $(this).removeClass('wpsfp-dragover');
                }
            });

            this.$formPreview.on('drop', function(e) {
                e.preventDefault();
                var fieldType = e.originalEvent.dataTransfer.getData('text/plain');

                if (fieldType && self.fieldTypes[fieldType]) {
                    // Calculate drop position
                    var dropPosition = self.calculateDropPosition(e.originalEvent.clientY);
                    self.addField(fieldType, dropPosition);

                    // Visual feedback
                    self.showNotification('Field added successfully!', 'success');
                }

                $(this).removeClass('wpsfp-dragover');
            });

            // Make existing fields sortable
            if ($.fn.sortable) {
                this.$formPreview.sortable({
                    items: '.wpsfp-form-field',
                    placeholder: 'wpsfp-field-placeholder',
                    handle: '.wpsfp-field-drag-handle',
                    tolerance: 'pointer',
                    update: function(event, ui) {
                        self.updateFieldOrder();
                    },
                    start: function(event, ui) {
                        ui.placeholder.height(ui.item.height());
                    }
                });
            }
        },

        // Calculate drop position based on mouse Y coordinate
        calculateDropPosition: function(clientY) {
            var fields = this.$formPreview.find('.wpsfp-form-field');
            var dropIndex = fields.length; // Default to end

            fields.each(function(index) {
                var rect = this.getBoundingClientRect();
                if (clientY < rect.top + rect.height / 2) {
                    dropIndex = index;
                    return false; // Break the loop
                }
            });

            return dropIndex;
        },

        // Initialize drag visual feedback
        initDragVisualFeedback: function() {
            // Add CSS for drag placeholder if not already present
            if (!$('#wpsfp-drag-styles').length) {
                $('<style id="wpsfp-drag-styles">' +
                    '.wpsfp-field-placeholder {' +
                    'height: 60px;' +
                    'background: var(--wpsfp-blue-light);' +
                    'border: 2px dashed var(--wpsfp-blue);' +
                    'border-radius: var(--wpsfp-radius-md);' +
                    'margin: var(--wpsfp-spacing-md) 0;' +
                    'position: relative;' +
                    '}' +
                    '.wpsfp-field-placeholder::before {' +
                    'content: "Drop field here";' +
                    'position: absolute;' +
                    'top: 50%;' +
                    'left: 50%;' +
                    'transform: translate(-50%, -50%);' +
                    'color: var(--wpsfp-blue);' +
                    'font-size: var(--wpsfp-font-size-sm);' +
                    'font-weight: var(--wpsfp-font-weight-medium);' +
                    '}' +
                    '</style>').appendTo('head');
            }
        },

        // Enhanced field addition with position support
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
            var config = $.extend(true, {}, fieldTypeConfig.config);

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
                created_at: new Date().toISOString(),
                ...config
            };

            return fieldConfig;
        },

        // Enhanced form preview rendering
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
            var html = '';

            fields.forEach(function(field, index) {
                html += self.renderFieldPreview(field, index);
            });

            this.$formPreview.html(html);

            // Re-apply event handlers
            this.bindFieldEvents();
        },

        // Render individual field preview
        renderFieldPreview: function(field, index) {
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
                        { label: 'Option 1', value: 'option1' },
                        { label: 'Option 2', value: 'option2' }
                    ];
                    break;
                case 'number':
                    baseConfig.min = '';
                    baseConfig.max = '';
                    baseConfig.step = '';
                    break;
                case 'file':
                    baseConfig.allowed_types = 'jpg,jpeg,png,pdf,doc,docx';
                    baseConfig.max_size = '5';
                    break;
                case 'payment':
                    baseConfig.amount = '';
                    baseConfig.currency = 'USD';
                    baseConfig.description = 'Payment';
                    break;
            }

            return baseConfig;
        },

        getFieldTypeLabel: function(fieldType) {
            var labels = {
                text: 'Text Field',
                email: 'Email Field',
                number: 'Number Field',
                select: 'Dropdown',
                radio: 'Radio Buttons',
                checkbox: 'Checkboxes',
                textarea: 'Textarea',
                file: 'File Upload',
                payment: 'Payment Field'
            };
            return labels[fieldType] || 'Field';
        },

        renderFormPreview: function() {
            var $preview = $('#wpsfp-form-preview');
            var self = this;

            if (!this.currentFormConfig.fields || this.currentFormConfig.fields.length === 0) {
                $preview.addClass('empty').html('');
                return;
            }

            $preview.removeClass('empty');
            var html = '';

            $.each(this.currentFormConfig.fields, function(index, field) {
                html += self.renderFieldHTML(field, index);
            });

            $preview.html(html);
        },

        renderFieldHTML: function(field, index) {
            var requiredMark = field.required ? '<span class="required">*</span>' : '';
            var fieldInput = this.getFieldInputHTML(field);

            return `
                <div class="wpsfp-form-field" data-field-id="${field.id}" data-field-index="${index}">
                    <div class="wpsfp-field-controls">
                        <button type="button" class="wpsfp-field-control edit" data-action="edit">Edit</button>
                        <button type="button" class="wpsfp-field-control duplicate" data-action="duplicate">Duplicate</button>
                        <button type="button" class="wpsfp-field-control delete" data-action="delete">Delete</button>
                    </div>
                    <label for="${field.id}">
                        ${field.label} ${requiredMark}
                    </label>
                    ${fieldInput}
                    ${field.description ? `<p class="description">${field.description}</p>` : ''}
                </div>
            `;
        },

        getFieldInputHTML: function(field) {
            switch (field.type) {
                case 'text':
                case 'email':
                case 'number':
                    return `<input type="${field.type}" id="${field.id}" name="${field.name}" placeholder="${field.placeholder}" ${field.required ? 'required' : ''} disabled>`;

                case 'textarea':
                    return `<textarea id="${field.id}" name="${field.name}" placeholder="${field.placeholder}" ${field.required ? 'required' : ''} disabled>${field.default_value || ''}</textarea>`;

                case 'select':
                    var options = '';
                    if (field.options) {
                        options = field.options.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('');
                    }
                    return `<select id="${field.id}" name="${field.name}" ${field.required ? 'required' : ''} disabled><option value="">Choose an option</option>${options}</select>`;

                case 'radio':
                case 'checkbox':
                    var inputs = '';
                    if (field.options) {
                        inputs = field.options.map((opt, i) =>
                            `<label><input type="${field.type}" name="${field.name}" value="${opt.value}" disabled> ${opt.label}</label>`
                        ).join('<br>');
                    }
                    return inputs;

                case 'file':
                    return `<input type="file" id="${field.id}" name="${field.name}" ${field.required ? 'required' : ''} disabled>`;

                case 'payment':
                    return `<div class="wpsfp-payment-field">
                        <p><strong>Amount:</strong> ${field.currency} ${field.amount}</p>
                        <p>${field.description}</p>
                    </div>`;

                default:
                    return `<input type="text" id="${field.id}" name="${field.name}" placeholder="${field.placeholder}" disabled>`;
            }
        },

        initFieldPropertyPanel: function() {
            var self = this;

            // Create property panel if it doesn't exist
            if ($('.wpsfp-field-properties').length === 0) {
                $('body').append(`
                    <div class="wpsfp-field-properties">
                        <h3>Field Properties</h3>
                        <div class="wpsfp-property-content"></div>
                        <div class="wpsfp-property-actions">
                            <button type="button" class="button button-primary wpsfp-save-field">Save</button>
                            <button type="button" class="button wpsfp-cancel-field">Cancel</button>
                        </div>
                    </div>
                `);
            }

            // Bind property panel events
            $(document).on('click', '.wpsfp-save-field', function() {
                self.saveFieldProperties();
            });

            $(document).on('click', '.wpsfp-cancel-field', function() {
                self.closeFieldProperties();
            });
        },

        editField: function(fieldIndex) {
            var field = this.currentFormConfig.fields[fieldIndex];
            if (!field) return;

            this.selectedField = fieldIndex;
            this.renderFieldProperties(field);
            $('.wpsfp-field-properties').addClass('open');
        },

        renderFieldProperties: function(field) {
            var html = `
                <div class="wpsfp-property-group">
                    <label>Field Label</label>
                    <input type="text" name="label" value="${field.label}" class="wpsfp-field-label">
                </div>
                <div class="wpsfp-property-group">
                    <label>Field Name</label>
                    <input type="text" name="name" value="${field.name}" class="wpsfp-field-name">
                </div>
                <div class="wpsfp-property-group">
                    <label>Placeholder</label>
                    <input type="text" name="placeholder" value="${field.placeholder}" class="wpsfp-field-placeholder">
                </div>
                <div class="wpsfp-property-group">
                    <label>Description</label>
                    <textarea name="description" class="wpsfp-field-description">${field.description}</textarea>
                </div>
                <div class="wpsfp-property-group">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" name="required" class="wpsfp-field-required" ${field.required ? 'checked' : ''}>
                        <label>Required Field</label>
                    </div>
                </div>
            `;

            // Add field-specific properties
            if (field.type === 'select' || field.type === 'radio' || field.type === 'checkbox') {
                html += this.renderOptionsProperty(field);
            } else if (field.type === 'number') {
                html += this.renderNumberProperty(field);
            } else if (field.type === 'file') {
                html += this.renderFileProperty(field);
            } else if (field.type === 'payment') {
                html += this.renderPaymentProperty(field);
            }

            $('.wpsfp-property-content').html(html);
        },

        renderOptionsProperty: function(field) {
            var optionsHtml = '';
            if (field.options) {
                field.options.forEach((option, index) => {
                    optionsHtml += `
                        <div class="wpsfp-option-row">
                            <input type="text" placeholder="Label" value="${option.label}" class="option-label">
                            <input type="text" placeholder="Value" value="${option.value}" class="option-value">
                            <button type="button" class="button wpsfp-remove-option">Remove</button>
                        </div>
                    `;
                });
            }

            return `
                <div class="wpsfp-property-group">
                    <label>Options</label>
                    <div class="wpsfp-options-container">${optionsHtml}</div>
                    <button type="button" class="button wpsfp-add-option">Add Option</button>
                </div>
            `;
        },

        renderNumberProperty: function(field) {
            return `
                <div class="wpsfp-property-group">
                    <label>Minimum Value</label>
                    <input type="number" name="min" value="${field.min || ''}" class="wpsfp-field-min">
                </div>
                <div class="wpsfp-property-group">
                    <label>Maximum Value</label>
                    <input type="number" name="max" value="${field.max || ''}" class="wpsfp-field-max">
                </div>
                <div class="wpsfp-property-group">
                    <label>Step</label>
                    <input type="number" name="step" value="${field.step || ''}" class="wpsfp-field-step" step="0.01">
                </div>
            `;
        },

        renderFileProperty: function(field) {
            return `
                <div class="wpsfp-property-group">
                    <label>Allowed File Types</label>
                    <input type="text" name="allowed_types" value="${field.allowed_types || ''}" class="wpsfp-field-allowed-types" placeholder="jpg,png,pdf">
                </div>
                <div class="wpsfp-property-group">
                    <label>Max File Size (MB)</label>
                    <input type="number" name="max_size" value="${field.max_size || ''}" class="wpsfp-field-max-size">
                </div>
            `;
        },

        renderPaymentProperty: function(field) {
            return `
                <div class="wpsfp-property-group">
                    <label>Payment Amount</label>
                    <input type="number" name="amount" value="${field.amount || ''}" class="wpsfp-field-amount" step="0.01">
                </div>
                <div class="wpsfp-property-group">
                    <label>Currency</label>
                    <select name="currency" class="wpsfp-field-currency">
                        <option value="USD" ${field.currency === 'USD' ? 'selected' : ''}>USD</option>
                        <option value="EUR" ${field.currency === 'EUR' ? 'selected' : ''}>EUR</option>
                        <option value="GBP" ${field.currency === 'GBP' ? 'selected' : ''}>GBP</option>
                        <option value="INR" ${field.currency === 'INR' ? 'selected' : ''}>INR</option>
                    </select>
                </div>
                <div class="wpsfp-property-group">
                    <label>Payment Description</label>
                    <textarea name="description" class="wpsfp-field-payment-description">${field.description || ''}</textarea>
                </div>
            `;
        },

        saveFieldProperties: function() {
            if (this.selectedField === null) return;

            var field = this.currentFormConfig.fields[this.selectedField];
            var $properties = $('.wpsfp-field-properties');

            // Update basic properties
            field.label = $properties.find('.wpsfp-field-label').val();
            field.name = $properties.find('.wpsfp-field-name').val();
            field.placeholder = $properties.find('.wpsfp-field-placeholder').val();
            field.description = $properties.find('.wpsfp-field-description').val();
            field.required = $properties.find('.wpsfp-field-required').is(':checked');

            // Update field-specific properties
            if (field.type === 'select' || field.type === 'radio' || field.type === 'checkbox') {
                field.options = [];
                $properties.find('.wpsfp-option-row').each(function() {
                    var label = $(this).find('.option-label').val();
                    var value = $(this).find('.option-value').val();
                    if (label && value) {
                        field.options.push({ label: label, value: value });
                    }
                });
            }

            this.renderFormPreview();
            this.saveFormConfig();
            this.closeFieldProperties();
        },

        closeFieldProperties: function() {
            $('.wpsfp-field-properties').removeClass('open');
            this.selectedField = null;
        },

        deleteField: function(fieldIndex) {
            if (confirm(wpsfp_admin.strings.confirm_delete)) {
                this.currentFormConfig.fields.splice(fieldIndex, 1);
                this.renderFormPreview();
                this.saveFormConfig();
            }
        },

        duplicateField: function(fieldIndex) {
            var field = this.currentFormConfig.fields[fieldIndex];
            var duplicatedField = JSON.parse(JSON.stringify(field));
            duplicatedField.id = 'field_' + Date.now();
            duplicatedField.name = duplicatedField.id;
            duplicatedField.label += ' (Copy)';

            this.currentFormConfig.fields.splice(fieldIndex + 1, 0, duplicatedField);
            this.renderFormPreview();
            this.saveFormConfig();
        },

        updateFieldOrder: function() {
            var newOrder = [];
            var self = this;

            $('#wpsfp-form-preview .wpsfp-form-field').each(function() {
                var fieldId = $(this).data('field-id');
                var field = self.currentFormConfig.fields.find(f => f.id === fieldId);
                if (field) {
                    newOrder.push(field);
                }
            });

            this.currentFormConfig.fields = newOrder;
            this.saveFormConfig();
        },

        saveFormConfig: function() {
            $('#wpsfp_form_config').val(JSON.stringify(this.currentFormConfig));
        },

        initSettingsTabs: function() {
            $('.nav-tab').on('click', function(e) {
                e.preventDefault();
                var target = $(this).attr('href');

                $('.nav-tab').removeClass('nav-tab-active');
                $(this).addClass('nav-tab-active');

                $('.tab-content').removeClass('active');
                $(target).addClass('active');
            });
        },

        initPaymentSettings: function() {
            $('#wpsfp_enable_payment').on('change', function() {
                $('.wpsfp-payment-setting').toggle($(this).is(':checked'));
            });
        },

        initSubmissionsTable: function() {
            // Add any submission table specific functionality here
        },

        bindEvents: function() {
            var self = this;

            // Field control events
            $(document).on('click', '.wpsfp-field-control', function(e) {
                e.preventDefault();
                var action = $(this).data('action');
                var $field = $(this).closest('.wpsfp-form-field');
                var fieldIndex = parseInt($field.data('field-index'));

                switch (action) {
                    case 'edit':
                        self.editField(fieldIndex);
                        break;
                    case 'duplicate':
                        self.duplicateField(fieldIndex);
                        break;
                    case 'delete':
                        self.deleteField(fieldIndex);
                        break;
                }
            });

            // Option management
            $(document).on('click', '.wpsfp-add-option', function() {
                var optionHtml = `
                    <div class="wpsfp-option-row">
                        <input type="text" placeholder="Label" class="option-label">
                        <input type="text" placeholder="Value" class="option-value">
                        <button type="button" class="button wpsfp-remove-option">Remove</button>
                    </div>
                `;
                $('.wpsfp-options-container').append(optionHtml);
            });

            $(document).on('click', '.wpsfp-remove-option', function() {
                $(this).closest('.wpsfp-option-row').remove();
            });

            // Auto-generate field name from label
            $(document).on('input', '.wpsfp-field-label', function() {
                var label = $(this).val();
                var name = label.toLowerCase()
                    .replace(/[^a-z0-9\s]/gi, '')
                    .replace(/\s+/g, '_');
                $('.wpsfp-field-name').val(name);
            });

            // Close property panel on escape
            $(document).on('keydown', function(e) {
                if (e.keyCode === 27) { // Escape key
                    self.closeFieldProperties();
                }
            });
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        WPSFP_Admin.init();
    });

})(jQuery);