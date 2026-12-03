/**
 * DP Product Data Admin JavaScript
 *
 * Handles conditional field display and interactions
 *
 * @package DP_Product_Data
 */

(function($) {
    'use strict';

    var DPProductData = {
        
        init: function() {
            this.bindEvents();
            this.initializeFields();
            this.placeFieldUI();
        },

        bindEvents: function() {
            // Systems removed; always show size selects now
            
            // Handle conditional fields
            $(document).on('change', 'select[data-conditional]', this.handleConditionalFieldChange);
            
            // Handle multiselect fields
            $(document).on('change', 'select[multiple]', this.handleMultiselectChange);

            // Clear multiselect values
            $(document).on('click', '.dp-clear-multiselect', function() {
                var target = $(this).data('target');
                var $select = $(target);
                $select.val([]).trigger('change');
            });

            // Clear any select/text field
            $(document).on('click', '.dp-clear-field', function() {
                var target = $(this).data('target');
                var $el = $(target);
                if ($el.is('select')) {
                    $el.val('').trigger('change');
                } else if ($el.is('input[type="text"]')) {
                    $el.val('');
                }
            });

            // Suggestion chips
            $(document).on('click', '.dp-suggest-btn', function() {
                var $btn = $(this);
                var target = $btn.data('target');
                var mode = $btn.data('mode') || 'append';
                var value = $btn.data('value') || '';
                var $input = $(target);
                if (!$input.length) return;
                if (mode === 'append') {
                    var current = ($input.val() || '').trim();
                    if (!current) {
                        $input.val(value);
                    } else {
                        // Avoid duplicate tokens (case-insensitive)
                        var tokens = current.split(',').map(function(s){return s.trim();}).filter(Boolean);
                        var lower = String(value).toLowerCase();
                        var idx = -1;
                        for (var i=0;i<tokens.length;i++){ if (tokens[i].toLowerCase() === lower) { idx = i; break; } }
                        if (idx === -1) { tokens.push(value); } else { tokens.splice(idx,1); }
                        $input.val(tokens.join(', '));
                    }
                } else {
                    // not used now, kept for compatibility
                    $input.val(value);
                }
                $input.trigger('change');
            });
            
            // Handle variation fields
            $(document).on('woocommerce_variations_loaded', this.initializeVariationFields);
            // Re-place UI when switching tabs in the product data box
            $(document).on('woocommerce_tab_switch', this.placeFieldUI.bind(this));
        },

        initializeFields: function() {
            // No systems to toggle; ensure size selects are enabled
            $('select[id*="_dp_shoe_size_"]').prop('disabled', false).closest('.dp-field').show();
            
            // Initialize conditional fields
            $('select[data-conditional]').each(function() {
                DPProductData.handleConditionalFieldChange.call(this);
            });
        },

        initializeVariationFields: function() {
            // Re-initialize fields after variations are loaded or added
            setTimeout(function() { DPProductData.initializeFields(); }, 100);
            setTimeout(function() { DPProductData.placeFieldUI(); }, 120);
        },

        // Move clear buttons and chips inside the field row for a cleaner layout
        placeFieldUI: function() {
            $('.dp-clear-field').each(function(){
                var $btn = $(this);
                if ($btn.hasClass('dp-clear-inside')) return;
                var $prev = $btn.prev('.form-field');
                if ($prev.length) {
                    $btn.appendTo($prev).addClass('dp-clear-inside');
                }
            });
            $('.dp-suggestions').each(function(){
                var $chips = $(this);
                if ($chips.hasClass('dp-suggestions-inside')) return;
                var $prev = $chips.prev('.form-field');
                if ($prev.length) {
                    $chips.appendTo($prev).addClass('dp-suggestions-inside');
                }
            });
        },

        // When adding a new variation row dynamically
        onVariationAdded: function() {
            setTimeout(function() { DPProductData.initializeFields(); }, 100);
        },

        handleShoeSizeSystemChange: function() {},

        handleConditionalFieldChange: function() {
            var $select = $(this);
            var conditionalField = $select.data('conditional');
            var conditionalValue = $select.data('conditional-value');
            var currentValue = $select.val();
            
            // Find the conditional field
            var $conditionalField = $('input[name*="' + conditionalField + '"]').closest('.dp-field');
            
            if (currentValue === conditionalValue) {
                $conditionalField.show();
            } else {
                $conditionalField.hide();
                // Clear the conditional field value
                $conditionalField.find('input, select').val('');
            }
        },

        handleMultiselectChange: function() {
            var $select = $(this);
            var selectedValues = $select.val() || [];
            
            // Update hidden input for form submission
            var $hiddenInput = $select.siblings('input[type="hidden"]');
            if ($hiddenInput.length) {
                $hiddenInput.val(selectedValues.join(','));
            }
        },

        loadShoeSizes: function(system, $select) {
            // Show loading state
            $select.html('<option value="">' + dpProductData.selectSize + '...</option>');
            
            // Make AJAX request to get shoe sizes
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'dp_get_shoe_sizes',
                    system: system,
                    nonce: dpProductData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        var options = '<option value="">' + dpProductData.selectSize + '</option>';
                        
                        $.each(response.data, function(value, label) {
                            options += '<option value="' + value + '">' + label + '</option>';
                        });
                        
                        $select.html(options);
                        // If select had a value stored via HTML, keep it
                        var preset = $select.data('preset');
                        if (preset) {
                            $select.val(preset);
                        }
                    } else {
                        console.error('Failed to load shoe sizes:', response.data);
                        $select.html('<option value="">' + dpProductData.selectSize + '</option>');
                    }
                },
                error: function() {
                    console.error('AJAX error loading shoe sizes');
                    $select.html('<option value="">' + dpProductData.selectSize + '</option>');
                }
            });
        },

        // Utility function to get field value
        getFieldValue: function(fieldKey, productId) {
            var $field = $('#' + fieldKey + (productId ? '_' + productId : ''));
            
            if ($field.is('select[multiple]')) {
                return $field.val() || [];
            } else if ($field.is('input[type="checkbox"]')) {
                return $field.is(':checked');
            } else {
                return $field.val();
            }
        },

        // Utility function to set field value
        setFieldValue: function(fieldKey, value, productId) {
            var $field = $('#' + fieldKey + (productId ? '_' + productId : ''));
            
            if ($field.is('select[multiple]')) {
                $field.val(value);
            } else if ($field.is('input[type="checkbox"]')) {
                $field.prop('checked', value);
            } else {
                $field.val(value);
            }
            
            // Trigger change event
            $field.trigger('change');
        },

        // Validate required fields
        validateFields: function() {
            var errors = [];
            var $requiredFields = $('.dp-field[data-required="true"]');
            
            $requiredFields.each(function() {
                var $field = $(this);
                var $input = $field.find('input, select, textarea');
                var fieldName = $field.find('label').text();
                
                if ($input.is('select[multiple]')) {
                    if (!$input.val() || $input.val().length === 0) {
                        errors.push(fieldName + ' is required');
                    }
                } else if ($input.is('input[type="checkbox"]')) {
                    if (!$input.is(':checked')) {
                        errors.push(fieldName + ' is required');
                    }
                } else {
                    if (!$input.val()) {
                        errors.push(fieldName + ' is required');
                    }
                }
            });
            
            return errors;
        },

        // Show validation errors
        showValidationErrors: function(errors) {
            var $errorContainer = $('.dp-validation-errors');
            
            if ($errorContainer.length === 0) {
                $errorContainer = $('<div class="dp-validation-errors notice notice-error"><p><strong>Please fix the following errors:</strong></p><ul></ul></div>');
                $('.dp-product-data-fields').prepend($errorContainer);
            }
            
            var $errorList = $errorContainer.find('ul');
            $errorList.empty();
            
            $.each(errors, function(index, error) {
                $errorList.append('<li>' + error + '</li>');
            });
            
            $errorContainer.show();
        },

        // Clear validation errors
        clearValidationErrors: function() {
            $('.dp-validation-errors').hide();
        },

        // Copy field values from parent to variation
        copyParentToVariation: function(variationId) {
            var $variationFields = $('.variation-' + variationId + ' .dp-field');
            
            $variationFields.each(function() {
                var $variationField = $(this);
                var fieldKey = $variationField.data('field');
                var $parentField = $('.dp-field[data-field="' + fieldKey + '"]');
                
                if ($parentField.length) {
                    var parentValue = DPProductData.getFieldValue(fieldKey);
                    DPProductData.setFieldValue(fieldKey, parentValue, variationId);
                }
            });
        },

        // Reset field to default
        resetField: function(fieldKey, productId) {
            var fieldConfig = dpProductData.fieldConfigs[fieldKey];
            if (fieldConfig) {
                DPProductData.setFieldValue(fieldKey, fieldConfig.default, productId);
            }
        },

        // Get all field values for a product
        getAllFieldValues: function(productId) {
            var values = {};
            var $fields = $('.dp-field' + (productId ? '.variation-' + productId : ''));
            
            $fields.each(function() {
                var $field = $(this);
                var fieldKey = $field.data('field');
                values[fieldKey] = DPProductData.getFieldValue(fieldKey, productId);
            });
            
            return values;
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        DPProductData.init();
    });

    // Re-run when WooCommerce adds a new variation via AJAX
    $(document).on('woocommerce_variations_added', function(){
        DPProductData.onVariationAdded();
    });

    // Make DPProductData globally available
    window.DPProductData = DPProductData;

})(jQuery);
