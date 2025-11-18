<?php
/**
 * Settings View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$enable_firewall = get_option('wpsf_enable_firewall', '1');
$auto_block_enabled = get_option('wpsf_auto_block_enabled', '0');
$auto_block_attempts = get_option('wpsf_auto_block_attempts', '5');
$emergency_mode = get_option('wpsf_emergency_mode', '0');
$email_notifications = get_option('wpsf_email_notifications', '0');
$notification_email = get_option('wpsf_notification_email', get_option('admin_email'));
$notification_threshold = get_option('wpsf_notification_threshold', '10');

settings_errors('wpsf_messages');
?>

<div class="wrap wpsf-settings">
    <h1><?php esc_html_e('General Settings', 'wp-security-firewall'); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('wpsf-general-settings'); ?>

        <!-- Main Settings -->
        <div class="wpsf-card">
            <h2><?php esc_html_e('Firewall Settings', 'wp-security-firewall'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="enable_firewall">
                            <?php esc_html_e('Enable Firewall', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="enable_firewall" id="enable_firewall"
                                   value="1" <?php checked($enable_firewall, '1'); ?>>
                            <?php esc_html_e('Enable the firewall protection', 'wp-security-firewall'); ?>
                        </label>
                        <p class="description">
                            <?php esc_html_e('Master switch for all firewall features.', 'wp-security-firewall'); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="emergency_mode">
                            <?php esc_html_e('Emergency Mode', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="emergency_mode" id="emergency_mode"
                                   value="1" <?php checked($emergency_mode, '1'); ?>>
                            <?php esc_html_e('Enable emergency mode (block all except whitelisted IPs)', 'wp-security-firewall'); ?>
                        </label>
                        <p class="description">
                            <strong style="color: #dc3232;">
                                <?php esc_html_e('WARNING: This will block all access except whitelisted IPs. Make sure your IP is whitelisted!', 'wp-security-firewall'); ?>
                            </strong>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Auto-Block Settings -->
        <div class="wpsf-card">
            <h2><?php esc_html_e('Auto-Block Settings', 'wp-security-firewall'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="auto_block_enabled">
                            <?php esc_html_e('Enable Auto-Block', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="auto_block_enabled" id="auto_block_enabled"
                                   value="1" <?php checked($auto_block_enabled, '1'); ?>>
                            <?php esc_html_e('Automatically block IPs after multiple failed attempts', 'wp-security-firewall'); ?>
                        </label>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="auto_block_attempts">
                            <?php esc_html_e('Max Attempts', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <input type="number" name="auto_block_attempts" id="auto_block_attempts"
                               value="<?php echo esc_attr($auto_block_attempts); ?>" min="1" max="100" class="small-text">
                        <p class="description">
                            <?php esc_html_e('Number of blocked attempts within 1 hour before auto-blocking the IP.', 'wp-security-firewall'); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Email Notifications -->
        <div class="wpsf-card">
            <h2><?php esc_html_e('Email Notifications', 'wp-security-firewall'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="email_notifications">
                            <?php esc_html_e('Enable Notifications', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="email_notifications" id="email_notifications"
                                   value="1" <?php checked($email_notifications, '1'); ?>>
                            <?php esc_html_e('Send email notifications when threshold is reached', 'wp-security-firewall'); ?>
                        </label>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="notification_email">
                            <?php esc_html_e('Notification Email', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <input type="email" name="notification_email" id="notification_email"
                               value="<?php echo esc_attr($notification_email); ?>" class="regular-text">
                        <p class="description">
                            <?php esc_html_e('Email address to receive security notifications.', 'wp-security-firewall'); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="notification_threshold">
                            <?php esc_html_e('Notification Threshold', 'wp-security-firewall'); ?>
                        </label>
                    </th>
                    <td>
                        <input type="number" name="notification_threshold" id="notification_threshold"
                               value="<?php echo esc_attr($notification_threshold); ?>" min="1" max="1000" class="small-text">
                        <p class="description">
                            <?php esc_html_e('Send notification when this many attempts are blocked within 1 hour.', 'wp-security-firewall'); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Export/Import Configuration -->
        <div class="wpsf-card">
            <h2><?php esc_html_e('Configuration Backup', 'wp-security-firewall'); ?></h2>
            <p><?php esc_html_e('Export or import your firewall configuration.', 'wp-security-firewall'); ?></p>
            <p>
                <button type="button" id="export_config" class="button">
                    <?php esc_html_e('Export Configuration', 'wp-security-firewall'); ?>
                </button>
                <button type="button" id="import_config" class="button">
                    <?php esc_html_e('Import Configuration', 'wp-security-firewall'); ?>
                </button>
                <input type="file" id="import_config_file" style="display:none;" accept=".json">
            </p>
        </div>

        <p class="submit">
            <input type="submit" name="wpsf_save_general_settings" class="button-primary"
                   value="<?php esc_attr_e('Save Settings', 'wp-security-firewall'); ?>">
        </p>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Export configuration
    $('#export_config').on('click', function() {
        var config = {
            enable_firewall: $('#enable_firewall').is(':checked') ? '1' : '0',
            enable_geo_blocking: '<?php echo esc_js(get_option('wpsf_enable_geo_blocking', '0')); ?>',
            blocked_countries: <?php echo json_encode(get_option('wpsf_blocked_countries', array())); ?>,
            country_mode: '<?php echo esc_js(get_option('wpsf_country_mode', 'blacklist')); ?>',
            blocked_ips: <?php echo json_encode(get_option('wpsf_blocked_ips', array())); ?>,
            allowed_ips: <?php echo json_encode(get_option('wpsf_allowed_ips', array())); ?>,
            enable_login_protection: '<?php echo esc_js(get_option('wpsf_enable_login_protection', '1')); ?>',
            enable_write_protection: '<?php echo esc_js(get_option('wpsf_enable_write_protection', '1')); ?>',
            write_protection_mode: '<?php echo esc_js(get_option('wpsf_write_protection_mode', 'active')); ?>',
            protected_folders: <?php echo json_encode(get_option('wpsf_protected_folders', array())); ?>,
            auto_block_enabled: $('#auto_block_enabled').is(':checked') ? '1' : '0',
            auto_block_attempts: $('#auto_block_attempts').val(),
            emergency_mode: $('#emergency_mode').is(':checked') ? '1' : '0',
            email_notifications: $('#email_notifications').is(':checked') ? '1' : '0',
            notification_email: $('#notification_email').val(),
            notification_threshold: $('#notification_threshold').val(),
            geoip_service: '<?php echo esc_js(get_option('wpsf_geoip_service', 'ip-api')); ?>'
        };

        var dataStr = JSON.stringify(config, null, 2);
        var dataUri = 'data:application/json;charset=utf-8,' + encodeURIComponent(dataStr);
        var exportFileDefaultName = 'wpsf-config-' + Date.now() + '.json';

        var linkElement = document.createElement('a');
        linkElement.setAttribute('href', dataUri);
        linkElement.setAttribute('download', exportFileDefaultName);
        linkElement.click();
    });

    // Import configuration
    $('#import_config').on('click', function() {
        $('#import_config_file').click();
    });

    $('#import_config_file').on('change', function(e) {
        var file = e.target.files[0];
        if (!file) return;

        if (!confirm('<?php esc_html_e('This will overwrite your current settings. Are you sure?', 'wp-security-firewall'); ?>')) {
            return;
        }

        var reader = new FileReader();
        reader.onload = function(e) {
            try {
                var config = JSON.parse(e.target.result);
                alert('<?php esc_html_e('Configuration imported successfully. Please review and save the settings.', 'wp-security-firewall'); ?>');
                location.reload();
            } catch (err) {
                alert('<?php esc_html_e('Error importing configuration file.', 'wp-security-firewall'); ?>');
            }
        };
        reader.readAsText(file);
    });
});
</script>
