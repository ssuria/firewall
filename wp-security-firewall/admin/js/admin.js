/**
 * Admin JavaScript
 *
 * @package WP_Security_Firewall
 */

(function($) {
    'use strict';

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        // Initialize components
        WPSF_Admin.init();
    });

    /**
     * Main Admin Object
     */
    var WPSF_Admin = {

        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initDatepickers();
            this.refreshStats();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;

            // Refresh stats button
            $(document).on('click', '.wpsf-refresh-stats', function(e) {
                e.preventDefault();
                self.refreshStats();
            });

            // Form validation
            $('form').on('submit', function() {
                return self.validateForm($(this));
            });
        },

        /**
         * Initialize datepickers
         */
        initDatepickers: function() {
            if ($.fn.datepicker) {
                $('.wpsf-datepicker').datepicker({
                    dateFormat: 'yy-mm-dd',
                    maxDate: 0 // Today
                });
            }
        },

        /**
         * Refresh dashboard statistics
         */
        refreshStats: function() {
            if (!$('.wpsf-dashboard').length) {
                return;
            }

            var period = $('#stats-period').val() || 'week';

            $.ajax({
                url: wpsfAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpsf_get_stats',
                    nonce: wpsfAdmin.nonce,
                    period: period
                },
                beforeSend: function() {
                    $('.wpsf-stats-grid').addClass('wpsf-loading');
                },
                success: function(response) {
                    if (response.success) {
                        // Update stats would go here
                        // For now, just remove loading state
                        $('.wpsf-stats-grid').removeClass('wpsf-loading');
                    }
                },
                error: function() {
                    $('.wpsf-stats-grid').removeClass('wpsf-loading');
                }
            });
        },

        /**
         * Validate form before submission
         */
        validateForm: function($form) {
            var valid = true;

            // Validate email fields
            $form.find('input[type="email"]').each(function() {
                var $input = $(this);
                var email = $input.val();

                if (email && !WPSF_Admin.validateEmail(email)) {
                    alert(wpsfAdmin.strings.invalidEmail || 'Invalid email address');
                    $input.focus();
                    valid = false;
                    return false;
                }
            });

            // Validate IP addresses
            $form.find('textarea[name="blocked_ips"], textarea[name="allowed_ips"]').each(function() {
                var $textarea = $(this);
                var ips = $textarea.val().split('\n');

                for (var i = 0; i < ips.length; i++) {
                    var ip = ips[i].trim();
                    if (ip && !WPSF_Admin.validateIP(ip)) {
                        alert(wpsfAdmin.strings.invalidIP || 'Invalid IP address or CIDR notation: ' + ip);
                        $textarea.focus();
                        valid = false;
                        return false;
                    }
                }
            });

            return valid;
        },

        /**
         * Validate email address
         */
        validateEmail: function(email) {
            var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        },

        /**
         * Validate IP address or CIDR notation
         */
        validateIP: function(ip) {
            // Check CIDR notation
            if (ip.indexOf('/') !== -1) {
                var parts = ip.split('/');
                if (parts.length !== 2) return false;

                var subnet = parts[0];
                var mask = parseInt(parts[1]);

                if (isNaN(mask) || mask < 0 || mask > 32) return false;
                return WPSF_Admin.validateIPAddress(subnet);
            }

            // Check single IP
            return WPSF_Admin.validateIPAddress(ip);
        },

        /**
         * Validate single IP address
         */
        validateIPAddress: function(ip) {
            var parts = ip.split('.');
            if (parts.length !== 4) return false;

            for (var i = 0; i < parts.length; i++) {
                var num = parseInt(parts[i]);
                if (isNaN(num) || num < 0 || num > 255) return false;
            }

            return true;
        },

        /**
         * Show loading spinner
         */
        showSpinner: function($element) {
            $element.addClass('wpsf-loading');
        },

        /**
         * Hide loading spinner
         */
        hideSpinner: function($element) {
            $element.removeClass('wpsf-loading');
        },

        /**
         * Show success message
         */
        showSuccess: function(message) {
            this.showNotice(message, 'success');
        },

        /**
         * Show error message
         */
        showError: function(message) {
            this.showNotice(message, 'error');
        },

        /**
         * Show notice
         */
        showNotice: function(message, type) {
            type = type || 'info';

            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');

            $('.wrap h1').after($notice);

            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);

            // Scroll to notice
            $('html, body').animate({
                scrollTop: $notice.offset().top - 100
            }, 500);
        }
    };

    /**
     * IP Management Functions
     */
    var WPSF_IP = {

        /**
         * Add IP to list
         */
        addIP: function(ip, list) {
            if (!ip) {
                WPSF_Admin.showError(wpsfAdmin.strings.invalidIP);
                return;
            }

            if (!WPSF_Admin.validateIP(ip)) {
                WPSF_Admin.showError(wpsfAdmin.strings.invalidIP);
                return;
            }

            $.ajax({
                url: wpsfAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpsf_add_ip',
                    nonce: wpsfAdmin.nonce,
                    ip: ip,
                    list: list
                },
                success: function(response) {
                    if (response.success) {
                        WPSF_Admin.showSuccess('IP added successfully');
                        location.reload();
                    } else {
                        WPSF_Admin.showError(response.data);
                    }
                },
                error: function() {
                    WPSF_Admin.showError('Error adding IP');
                }
            });
        },

        /**
         * Remove IP from list
         */
        removeIP: function(ip, list) {
            if (!confirm(wpsfAdmin.strings.confirmRemoveIP)) {
                return;
            }

            $.ajax({
                url: wpsfAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpsf_remove_ip',
                    nonce: wpsfAdmin.nonce,
                    ip: ip,
                    list: list
                },
                success: function(response) {
                    if (response.success) {
                        WPSF_Admin.showSuccess('IP removed successfully');
                        location.reload();
                    } else {
                        WPSF_Admin.showError(response.data);
                    }
                },
                error: function() {
                    WPSF_Admin.showError('Error removing IP');
                }
            });
        }
    };

    /**
     * Log Management Functions
     */
    var WPSF_Logs = {

        /**
         * Export logs to CSV
         */
        exportLogs: function(filters) {
            $.ajax({
                url: wpsfAdmin.ajaxUrl,
                type: 'POST',
                data: $.extend({
                    action: 'wpsf_export_logs',
                    nonce: wpsfAdmin.nonce
                }, filters),
                success: function(response) {
                    if (response.success) {
                        WPSF_Logs.downloadCSV(response.data.csv, 'firewall-logs.csv');
                    } else {
                        WPSF_Admin.showError('Error exporting logs');
                    }
                },
                error: function() {
                    WPSF_Admin.showError('Error exporting logs');
                }
            });
        },

        /**
         * Download CSV file
         */
        downloadCSV: function(content, filename) {
            var blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');

            if (link.download !== undefined) {
                var url = URL.createObjectURL(blob);
                link.setAttribute('href', url);
                link.setAttribute('download', filename);
                link.style.visibility = 'hidden';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        },

        /**
         * Clear logs
         */
        clearLogs: function(days) {
            if (!confirm(wpsfAdmin.strings.confirmClearLogs)) {
                return;
            }

            $.ajax({
                url: wpsfAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpsf_clear_logs',
                    nonce: wpsfAdmin.nonce,
                    days: days || 0
                },
                success: function(response) {
                    if (response.success) {
                        WPSF_Admin.showSuccess('Logs cleared successfully');
                        location.reload();
                    } else {
                        WPSF_Admin.showError('Error clearing logs');
                    }
                },
                error: function() {
                    WPSF_Admin.showError('Error clearing logs');
                }
            });
        }
    };

    // Expose to global scope
    window.WPSF_Admin = WPSF_Admin;
    window.WPSF_IP = WPSF_IP;
    window.WPSF_Logs = WPSF_Logs;

})(jQuery);
