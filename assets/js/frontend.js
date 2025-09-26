/**
 * WP SmartForms Pro Frontend JavaScript
 */

(function($) {
    'use strict';

    var WPSFP_Frontend = {

        forms: {},
        stripe: null,
        razorpay: null,

        init: function() {
            this.bindEvents();
            this.initForms();
        },

        bindEvents: function() {
            var self = this;

            $(document).on('submit', '.wpsfp-form', function(e) {
                e.preventDefault();
                self.handleFormSubmission($(this));
            });

            $(document).on('change', 'input[name="payment_gateway"]', function() {
                self.handlePaymentGatewayChange($(this));
            });

            $(document).on('input change', '.wpsfp-input, .wpsfp-textarea, .wpsfp-select', function() {
                self.clearFieldError($(this));
            });
        },

        initForms: function() {
            var self = this;

            $('.wpsfp-form').each(function() {
                var $form = $(this);
                var formId = $form.data('form-id');
                var enablePayment = $form.data('enable-payment');

                self.forms[formId] = {
                    $element: $form,
                    enablePayment: enablePayment,
                    paymentAmount: $form.data('payment-amount'),
                    paymentCurrency: $form.data('payment-currency'),
                    stripeEnabled: false,
                    razorpayEnabled: false
                };

                if (enablePayment) {
                    self.initPaymentMethods($form);
                }
            });
        },

        initPaymentMethods: function($form) {
            var formId = $form.data('form-id');
            var formData = this.forms[formId];

            // Show payment section
            $form.find('.wpsfp-payment-section').show();

            // Initialize Stripe if available
            if (typeof Stripe !== 'undefined' && window.wpsfp_stripe_key) {
                formData.stripeEnabled = true;
                this.initStripe($form);
            }

            // Initialize Razorpay if available
            if (typeof Razorpay !== 'undefined' && window.wpsfp_razorpay_key) {
                formData.razorpayEnabled = true;
            }
        },

        initStripe: function($form) {
            if (this.stripe) return;

            try {
                this.stripe = Stripe(window.wpsfp_stripe_key);
                var elements = this.stripe.elements();

                var style = {
                    base: {
                        fontSize: '16px',
                        color: '#424770',
                        '::placeholder': {
                            color: '#aab7c4',
                        },
                        padding: '12px 16px',
                    },
                    invalid: {
                        color: '#9e2146',
                    },
                };

                var cardElement = elements.create('card', { style: style });
                cardElement.mount('#wpsfp-stripe-card-element');

                cardElement.on('change', function(event) {
                    var displayError = document.getElementById('wpsfp-stripe-card-errors');
                    if (event.error) {
                        displayError.textContent = event.error.message;
                    } else {
                        displayError.textContent = '';
                    }
                });

                $form.data('stripe-card-element', cardElement);

            } catch (error) {
                console.error('Stripe initialization error:', error);
            }
        },

        handleFormSubmission: function($form) {
            var formId = $form.data('form-id');
            var formData = this.forms[formId];

            if (!this.validateForm($form)) {
                return;
            }

            var enablePayment = formData.enablePayment;
            var selectedGateway = $form.find('input[name="payment_gateway"]:checked').val();

            if (enablePayment && selectedGateway) {
                this.processPayment($form, selectedGateway);
            } else {
                this.submitForm($form);
            }
        },

        validateForm: function($form) {
            var isValid = true;

            // Clear previous errors
            $form.find('.wpsfp-field-error').remove();
            $form.find('.error').removeClass('error');

            // Validate required fields
            $form.find('[required]').each(function() {
                var $field = $(this);
                var value = $field.val();

                if (!value || ($.isArray(value) && value.length === 0)) {
                    isValid = false;
                    $field.addClass('error');
                    $field.after('<span class="wpsfp-field-error">' + wpsfp_frontend.strings.error + '</span>');
                }
            });

            // Validate email fields
            $form.find('input[type="email"]').each(function() {
                var $field = $(this);
                var value = $field.val();

                if (value && !this.isValidEmail(value)) {
                    isValid = false;
                    $field.addClass('error');
                    $field.after('<span class="wpsfp-field-error">Please enter a valid email address.</span>');
                }
            }.bind(this));

            if (!isValid) {
                this.showMessage($form, 'error', 'Please correct the errors below.');
            }

            return isValid;
        },

        isValidEmail: function(email) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        },

        clearFieldError: function($field) {
            $field.removeClass('error');
            $field.siblings('.wpsfp-field-error').remove();
        },

        processPayment: function($form, gateway) {
            var formId = $form.data('form-id');
            var formData = this.forms[formId];

            this.showProcessingOverlay('Processing payment...');

            if (gateway === 'stripe') {
                this.processStripePayment($form);
            } else if (gateway === 'razorpay') {
                this.processRazorpayPayment($form);
            }
        },

        processStripePayment: function($form) {
            var self = this;
            var formId = $form.data('form-id');
            var formData = this.forms[formId];
            var cardElement = $form.data('stripe-card-element');

            // Create payment intent
            $.ajax({
                url: wpsfp_frontend.rest_url + 'payment-intent',
                method: 'POST',
                data: {
                    form_id: formId,
                    amount: formData.paymentAmount,
                    currency: formData.paymentCurrency,
                    gateway: 'stripe'
                },
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpsfp_frontend.nonce);
                }
            }).done(function(response) {
                if (response.success) {
                    self.stripe.confirmCardPayment(response.client_secret, {
                        payment_method: {
                            card: cardElement,
                            billing_details: {
                                name: $form.find('input[name*="name"]').val() || '',
                                email: $form.find('input[type="email"]').val() || ''
                            }
                        }
                    }).then(function(result) {
                        self.hideProcessingOverlay();

                        if (result.error) {
                            self.showMessage($form, 'error', result.error.message);
                        } else {
                            // Payment succeeded, submit the form
                            self.submitForm($form, {
                                payment_intent_id: result.paymentIntent.id,
                                payment_status: 'completed'
                            });
                        }
                    });
                } else {
                    self.hideProcessingOverlay();
                    self.showMessage($form, 'error', response.message || 'Payment setup failed.');
                }
            }).fail(function() {
                self.hideProcessingOverlay();
                self.showMessage($form, 'error', 'Payment setup failed. Please try again.');
            });
        },

        processRazorpayPayment: function($form) {
            var self = this;
            var formId = $form.data('form-id');
            var formData = this.forms[formId];

            // Create Razorpay order
            $.ajax({
                url: wpsfp_frontend.rest_url + 'payment-intent',
                method: 'POST',
                data: {
                    form_id: formId,
                    amount: formData.paymentAmount * 100, // Razorpay expects amount in paise
                    currency: formData.paymentCurrency,
                    gateway: 'razorpay'
                },
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpsfp_frontend.nonce);
                }
            }).done(function(response) {
                self.hideProcessingOverlay();

                if (response.success) {
                    var options = {
                        key: window.wpsfp_razorpay_key,
                        amount: formData.paymentAmount * 100,
                        currency: formData.paymentCurrency,
                        order_id: response.order_id,
                        name: $('title').text() || 'Payment',
                        description: 'Form submission payment',
                        handler: function(razorpayResponse) {
                            // Payment succeeded, submit the form
                            self.submitForm($form, {
                                razorpay_payment_id: razorpayResponse.razorpay_payment_id,
                                razorpay_order_id: razorpayResponse.razorpay_order_id,
                                razorpay_signature: razorpayResponse.razorpay_signature,
                                payment_status: 'completed'
                            });
                        },
                        prefill: {
                            name: $form.find('input[name*="name"]').val() || '',
                            email: $form.find('input[type="email"]').val() || '',
                            contact: $form.find('input[type="tel"]').val() || ''
                        },
                        theme: {
                            color: '#0073aa'
                        }
                    };

                    var rzp = new Razorpay(options);
                    rzp.on('payment.failed', function(response) {
                        self.showMessage($form, 'error', response.error.description);
                    });

                    rzp.open();
                } else {
                    self.showMessage($form, 'error', response.message || 'Payment setup failed.');
                }
            }).fail(function() {
                self.hideProcessingOverlay();
                self.showMessage($form, 'error', 'Payment setup failed. Please try again.');
            });
        },

        submitForm: function($form, paymentData) {
            var self = this;
            var formId = $form.data('form-id');

            // Collect form data
            var formData = {};
            $form.find('input, select, textarea').each(function() {
                var $field = $(this);
                var name = $field.attr('name');
                var type = $field.attr('type');

                if (!name || name === 'wpsfp_nonce' || name === 'payment_gateway') {
                    return;
                }

                if (type === 'checkbox' || type === 'radio') {
                    if ($field.is(':checked')) {
                        if (formData[name]) {
                            if (!$.isArray(formData[name])) {
                                formData[name] = [formData[name]];
                            }
                            formData[name].push($field.val());
                        } else {
                            formData[name] = $field.val();
                        }
                    }
                } else {
                    formData[name] = $field.val();
                }
            });

            // Add payment data if provided
            if (paymentData) {
                $.extend(formData, paymentData);
            }

            this.setFormLoading($form, true);

            $.ajax({
                url: wpsfp_frontend.rest_url + 'submit',
                method: 'POST',
                data: {
                    form_id: formId,
                    form_data: formData
                },
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpsfp_frontend.nonce);
                }
            }).done(function(response) {
                self.setFormLoading($form, false);

                if (response.success) {
                    self.showMessage($form, 'success', response.message);
                    self.resetForm($form);

                    // Handle redirect
                    if (response.redirect_url) {
                        setTimeout(function() {
                            window.location.href = response.redirect_url;
                        }, 2000);
                    }
                } else {
                    self.showMessage($form, 'error', response.message || wpsfp_frontend.strings.error);
                }
            }).fail(function(xhr) {
                self.setFormLoading($form, false);

                var errorMessage = wpsfp_frontend.strings.error;
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }

                self.showMessage($form, 'error', errorMessage);
            });
        },

        handlePaymentGatewayChange: function($radio) {
            var $form = $radio.closest('.wpsfp-form');
            var gateway = $radio.val();

            // Hide all payment method specific elements
            $form.find('.wpsfp-stripe-elements').hide();

            // Show selected gateway elements
            if (gateway === 'stripe') {
                $form.find('.wpsfp-stripe-elements').show();
            }
        },

        setFormLoading: function($form, loading) {
            var $submitBtn = $form.find('.wpsfp-submit-btn');

            if (loading) {
                $form.addClass('loading');
                $submitBtn.prop('disabled', true).text(wpsfp_frontend.strings.processing);
            } else {
                $form.removeClass('loading');
                $submitBtn.prop('disabled', false).text($submitBtn.data('original-text') || 'Submit');
            }
        },

        showProcessingOverlay: function(message) {
            var overlay = $('<div class="wpsfp-processing-overlay">' +
                '<div class="wpsfp-processing-content">' +
                '<div class="wpsfp-processing-spinner"></div>' +
                '<div class="wpsfp-processing-text">' + message + '</div>' +
                '</div>' +
                '</div>');

            $('body').append(overlay);
        },

        hideProcessingOverlay: function() {
            $('.wpsfp-processing-overlay').remove();
        },

        showMessage: function($form, type, message) {
            var $messages = $form.find('.wpsfp-form-messages');
            var messageHtml = '<div class="wpsfp-message ' + type + '">' + message + '</div>';

            $messages.html(messageHtml);

            // Scroll to message
            $('html, body').animate({
                scrollTop: $messages.offset().top - 100
            }, 500);

            // Auto-hide success messages
            if (type === 'success') {
                setTimeout(function() {
                    $messages.find('.wpsfp-message').fadeOut();
                }, 5000);
            }
        },

        resetForm: function($form) {
            $form[0].reset();
            $form.find('.error').removeClass('error');
            $form.find('.wpsfp-field-error').remove();

            // Reset Stripe elements if present
            var cardElement = $form.data('stripe-card-element');
            if (cardElement) {
                cardElement.clear();
            }
        }
    };

    // Global payment handler for external initialization
    window.WPSFP_Payment = {
        init: function(config) {
            if (config.stripeEnabled && config.stripeKey) {
                window.wpsfp_stripe_key = config.stripeKey;
            }
            if (config.razorpayEnabled && config.razorpayKey) {
                window.wpsfp_razorpay_key = config.razorpayKey;
            }
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        WPSFP_Frontend.init();
    });

})(jQuery);