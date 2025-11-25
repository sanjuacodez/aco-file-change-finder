/**
 * Admin JavaScript for File Change Finder plugin
 *
 * @package AcoFileChangeFinder
 * @since   1.0.0
 */

(function ($) {
    'use strict';

    /**
     * Initialize admin functionality
     */
    function init() {
        bindEvents();
        initTabs();
    }

    /**
     * Bind event handlers
     */
    function bindEvents() {
        // Manual scan button
        $('#afcf-manual-scan').on('click', handleManualScan);

        // Test email button
        $('#afcf-test-email').on('click', handleTestEmail);

        // Settings form validation
        $('form[action="options.php"]').on('submit', validateSettings);

        // Tab switching
        $('.afcf-nav-tab-wrapper .nav-tab').on('click', handleTabSwitch);

        // View details button
        $('.afcf-view-details').on('click', function (e) {
            e.preventDefault();
            $('.afcf-nav-tab-wrapper .nav-tab[data-tab="scan-results"]').click();
        });

        // Results filter
        $('.afcf-results-filter .button').on('click', handleResultsFilter);

        // Dismiss button
        $(document).on('click', '.afcf-dismiss-btn', handleDismissChange);

        // Exclude button
        $(document).on('click', '.afcf-exclude-btn', handleExcludeFile);

        // History Accordion
        $(document).on('click', '.afcf-history-header', toggleHistoryAccordion);
    }

    /**
     * Initialize tabs
     */
    function initTabs() {
        // Check for hash in URL
        var hash = window.location.hash;
        if (hash) {
            var $tab = $('.afcf-nav-tab-wrapper .nav-tab[href="' + hash + '"]');
            if ($tab.length) {
                $tab.click();
            }
        }
    }

    /**
     * Handle tab switching
     */
    function handleTabSwitch(e) {
        e.preventDefault();
        var $tab = $(this);
        var target = $tab.data('tab');

        // Update active tab
        $('.afcf-nav-tab-wrapper .nav-tab').removeClass('nav-tab-active');
        $tab.addClass('nav-tab-active');

        // Show target content
        $('.afcf-tab-content').removeClass('active');
        $('#' + target).addClass('active');

        // Update URL hash
        window.location.hash = target;
    }

    /**
     * Handle results filter
     */
    function handleResultsFilter(e) {
        e.preventDefault();
        var $btn = $(this);
        var filter = $btn.data('filter');

        // Update active button
        $('.afcf-results-filter .button').removeClass('active');
        $btn.addClass('active');

        // Filter rows
        if (filter === 'all') {
            $('.afcf-results-table tbody tr').show();
        } else {
            $('.afcf-results-table tbody tr').hide();
            $('.afcf-results-table tbody tr.afcf-row-' + filter).show();
        }
    }

    /**
     * Toggle History Accordion
     */
    function toggleHistoryAccordion(e) {
        var $header = $(this);
        var $item = $header.parent();
        var $content = $item.find('.afcf-history-content');

        if ($item.hasClass('open')) {
            $content.slideUp();
            $item.removeClass('open');
        } else {
            // Close others if needed (optional, keeping multiple open is fine)
            // $('.afcf-history-item.open').removeClass('open').find('.afcf-history-content').slideUp();

            $content.slideDown();
            $item.addClass('open');
        }
    }

    /**
     * Handle manual scan request
     */
    function handleManualScan(e) {
        e.preventDefault();

        const $button = $(this);
        const $result = $('#afcf-scan-result');
        const $content = $result.find('.afcf-result-content');

        // Disable button and show loading state
        $button.prop('disabled', true).addClass('afcf-loading');
        $button.find('span').text(afcf_ajax_object.strings.scanning);

        // Show result container
        $result.removeClass('success error').addClass('loading').show();
        $content.html('<p>' + afcf_ajax_object.strings.scanning + '</p>');

        // Make AJAX request
        $.ajax({
            url: afcf_ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'afcf_manual_scan',
                nonce: afcf_ajax_object.nonce
            },
            timeout: 300000, // 5 minutes timeout
            success: function (response) {
                handleScanResponse(response, $button, $result, $content);
            },
            error: function (xhr, status, error) {
                handleScanError(error, $button, $result, $content);
            }
        });
    }

    /**
     * Handle scan response
     */
    function handleScanResponse(response, $button, $result, $content) {
        $button.prop('disabled', false).removeClass('afcf-loading');
        $button.find('span').text($button.data('original-text') || 'Run Manual Scan');

        if (response.success) {
            $result.removeClass('loading error').addClass('success');
            let html = '<p><strong>' + response.message + '</strong></p>';

            $content.html(html);

            // Refresh the page to show updated changes
            setTimeout(function () {
                location.reload();
            }, 2000);
        } else {
            $result.removeClass('loading success').addClass('error');
            let html = '<p><strong>' + (response.message || afcf_ajax_object.strings.scan_failed) + '</strong></p>';

            // Show debug information if available
            if (response.debug_info) {
                html += '<details style=\"margin-top: 10px;\"><summary>Debug Information</summary>';
                html += '<pre style=\"background: #f0f0f0; padding: 10px; margin-top: 5px; font-size: 11px; overflow-x: auto;\">';
                if (response.debug_info.error) {
                    html += 'Error: ' + response.debug_info.error + '\\n';
                }
                html += '</pre></details>';
            }

            $content.html(html);
        }
    }

    /**
     * Handle scan error
     */
    function handleScanError(error, $button, $result, $content) {
        $button.prop('disabled', false).removeClass('afcf-loading');
        $button.find('span').text($button.data('original-text') || 'Run Manual Scan');

        $result.removeClass('loading success').addClass('error');
        $content.html('<p><strong>' + afcf_ajax_object.strings.scan_failed + '</strong></p><p>Error: ' + error + '</p>');
    }

    /**
     * Handle test email request
     */
    function handleTestEmail(e) {
        e.preventDefault();

        const $button = $(this);
        const originalText = $button.text();

        // Show loading state
        $button.prop('disabled', true).addClass('afcf-loading');
        $button.text(afcf_ajax_object.strings.sending_email);

        // Make AJAX request
        $.ajax({
            url: afcf_ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'afcf_test_email',
                nonce: afcf_ajax_object.nonce
            },
            timeout: 30000, // 30 seconds timeout
            success: function (response) {
                handleEmailResponse(response, $button, originalText);
            },
            error: function (xhr, status, error) {
                handleEmailError(error, $button, originalText);
            }
        });
    }

    /**
     * Handle email response
     */
    function handleEmailResponse(response, $button, originalText) {
        $button.prop('disabled', false).removeClass('afcf-loading');

        if (response.success) {
            $button.text(afcf_ajax_object.strings.email_sent);
            $button.addClass('button-primary').removeClass('button-secondary');
            showNotice(response.data.message, 'success');
        } else {
            $button.text(afcf_ajax_object.strings.email_failed);
            showNotice(response.data.message, 'error');
        }

        // Reset button after 3 seconds
        setTimeout(function () {
            $button.text(originalText);
            $button.removeClass('button-primary').addClass('button-secondary');
        }, 3000);
    }

    /**
     * Handle email error
     */
    function handleEmailError(error, $button, originalText) {
        $button.prop('disabled', false).removeClass('afcf-loading');
        $button.text(afcf_ajax_object.strings.email_failed);

        showNotice('Failed to send test email: ' + error, 'error');

        // Reset button after 3 seconds
        setTimeout(function () {
            $button.text(originalText);
        }, 3000);
    }

    /**
     * Validate settings form
     */
    function validateSettings(e) {
        const emailField = $('#email_recipients');
        const emailValue = emailField.val().trim();

        if (emailValue) {
            const emails = emailValue.split(',');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            for (let i = 0; i < emails.length; i++) {
                const email = emails[i].trim();
                if (email && !emailRegex.test(email)) {
                    e.preventDefault();
                    showNotice('Invalid email address: ' + email, 'error');
                    emailField.focus();
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Handle dismiss change
     */
    function handleDismissChange(e) {
        e.preventDefault();
        var $btn = $(this);
        var file = $btn.data('file');
        var $row = $btn.closest('tr');

        if (!confirm('Are you sure you want to dismiss this change?')) {
            return;
        }

        $btn.prop('disabled', true);

        $.ajax({
            url: afcf_ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'afcf_dismiss_change',
                nonce: afcf_ajax_object.nonce,
                file: file
            },
            success: function (response) {
                if (response.success) {
                    $row.fadeOut(function () {
                        $(this).remove();
                        // Check if table is empty
                        if ($('.afcf-results-table tbody tr:visible').length === 0) {
                            location.reload();
                        }
                    });
                } else {
                    alert('Failed to dismiss change: ' + response.data.message);
                    $btn.prop('disabled', false);
                }
            },
            error: function () {
                alert('Ajax error');
                $btn.prop('disabled', false);
            }
        });
    }

    /**
     * Handle exclude file
     */
    function handleExcludeFile(e) {
        e.preventDefault();
        var $btn = $(this);
        var file = $btn.data('file');
        var $row = $btn.closest('tr');

        if (!confirm('Are you sure you want to exclude this file from future scans?')) {
            return;
        }

        $btn.prop('disabled', true);

        $.ajax({
            url: afcf_ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'afcf_exclude_file',
                nonce: afcf_ajax_object.nonce,
                file: file
            },
            success: function (response) {
                if (response.success) {
                    $row.fadeOut(function () {
                        $(this).remove();
                        // Check if table is empty
                        if ($('.afcf-results-table tbody tr:visible').length === 0) {
                            location.reload();
                        }
                    });
                    showNotice('File added to exclusion list.', 'success');
                } else {
                    alert('Failed to exclude file: ' + response.data.message);
                    $btn.prop('disabled', false);
                }
            },
            error: function () {
                alert('Ajax error');
                $btn.prop('disabled', false);
            }
        });
    }

    /**
     * Show admin notice
     */
    function showNotice(message, type) {
        const noticeClass = type === 'error' ? 'notice-error' : 'notice-success';
        const notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');

        $('.wrap h1').after(notice);

        // Auto-dismiss after 5 seconds
        setTimeout(function () {
            notice.fadeOut(function () {
                notice.remove();
            });
        }, 5000);
    }

    /**
     * Store original button text on page load
     */
    function storeOriginalButtonTexts() {
        $('#afcf-manual-scan').data('original-text', $('#afcf-manual-scan').text());
    }

    // Initialize when document is ready
    $(document).ready(function () {
        init();
        storeOriginalButtonTexts();
    });

})(jQuery);