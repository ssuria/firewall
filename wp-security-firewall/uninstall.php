<?php
/**
 * Uninstall Script
 *
 * Fired when the plugin is uninstalled.
 *
 * @package WP_Security_Firewall
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Delete plugin tables
 */
function wpsf_delete_tables() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'wpsf_logs';

    $wpdb->query("DROP TABLE IF EXISTS $table_name");
}

/**
 * Delete plugin options
 */
function wpsf_delete_options() {
    $options = array(
        'wpsf_enable_firewall',
        'wpsf_enable_geo_blocking',
        'wpsf_blocked_countries',
        'wpsf_country_mode',
        'wpsf_blocked_ips',
        'wpsf_allowed_ips',
        'wpsf_enable_login_protection',
        'wpsf_enable_write_protection',
        'wpsf_write_protection_mode',
        'wpsf_protected_folders',
        'wpsf_auto_block_attempts',
        'wpsf_auto_block_enabled',
        'wpsf_emergency_mode',
        'wpsf_email_notifications',
        'wpsf_notification_email',
        'wpsf_notification_threshold',
        'wpsf_geoip_service',
        'wpsf_maxmind_license_key',
    );

    foreach ($options as $option) {
        delete_option($option);

        // For multisite
        delete_site_option($option);
    }
}

/**
 * Delete transients
 */
function wpsf_delete_transients() {
    global $wpdb;

    // Delete all geo cache transients
    $wpdb->query(
        "DELETE FROM {$wpdb->options}
         WHERE option_name LIKE '_transient_wpsf_geo_%'
         OR option_name LIKE '_transient_timeout_wpsf_geo_%'"
    );

    // Delete notification check transient
    delete_transient('wpsf_last_notification_check');
}

/**
 * Clean up for multisite
 */
function wpsf_multisite_cleanup() {
    global $wpdb;

    if (is_multisite()) {
        $blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->blogs}");

        foreach ($blog_ids as $blog_id) {
            switch_to_blog($blog_id);

            // Delete tables and options for each site
            wpsf_delete_tables();
            wpsf_delete_options();
            wpsf_delete_transients();

            restore_current_blog();
        }
    }
}

// Execute cleanup
if (is_multisite()) {
    wpsf_multisite_cleanup();
} else {
    wpsf_delete_tables();
    wpsf_delete_options();
    wpsf_delete_transients();
}

// Clear any cached data
wp_cache_flush();
