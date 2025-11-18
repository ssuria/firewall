<?php
/**
 * IP Blocking View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$blocked_ips = get_option('wpsf_blocked_ips', array());
$allowed_ips = get_option('wpsf_allowed_ips', array());
$enable_login_protection = get_option('wpsf_enable_login_protection', '1');

settings_errors('wpsf_messages');
?>

<div class="wrap wpsf-ip-blocking">
    <h1><?php esc_html_e('IP Blocking', 'wp-security-firewall'); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('wpsf-ip-settings'); ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="enable_login_protection">
                        <?php esc_html_e('Enable Login Protection', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="enable_login_protection" id="enable_login_protection"
                               value="1" <?php checked($enable_login_protection, '1'); ?>>
                        <?php esc_html_e('Enable IP-based login protection', 'wp-security-firewall'); ?>
                    </label>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Blocked IPs (Blacklist)', 'wp-security-firewall'); ?></h2>
        <p><?php esc_html_e('Enter one IP address or CIDR range per line. These IPs will be blocked from accessing login pages.', 'wp-security-firewall'); ?></p>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="blocked_ips">
                        <?php esc_html_e('Blocked IPs', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <textarea name="blocked_ips" id="blocked_ips" rows="10" class="large-text code"><?php echo esc_textarea(implode("\n", $blocked_ips)); ?></textarea>
                    <p class="description">
                        <?php esc_html_e('Examples: 192.168.1.1 or 192.168.1.0/24', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Allowed IPs (Whitelist)', 'wp-security-firewall'); ?></h2>
        <p><?php esc_html_e('IPs in the whitelist will always be allowed, even if they match other blocking rules.', 'wp-security-firewall'); ?></p>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="allowed_ips">
                        <?php esc_html_e('Allowed IPs', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <textarea name="allowed_ips" id="allowed_ips" rows="10" class="large-text code"><?php echo esc_textarea(implode("\n", $allowed_ips)); ?></textarea>
                    <p class="description">
                        <?php esc_html_e('Examples: 192.168.1.1 or 192.168.1.0/24', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Current IP Information', 'wp-security-firewall'); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e('Your Current IP', 'wp-security-firewall'); ?></th>
                <td>
                    <strong><?php echo esc_html($_SERVER['REMOTE_ADDR']); ?></strong>
                    <button type="button" id="add_current_ip_whitelist" class="button" style="margin-left: 10px;">
                        <?php esc_html_e('Add to Whitelist', 'wp-security-firewall'); ?>
                    </button>
                    <p class="description">
                        <?php esc_html_e('Be careful not to block your own IP address!', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <p class="submit">
            <input type="submit" name="wpsf_save_ip_settings" class="button-primary"
                   value="<?php esc_attr_e('Save Settings', 'wp-security-firewall'); ?>">
        </p>
    </form>

    <div class="wpsf-card">
        <h2><?php esc_html_e('Import/Export', 'wp-security-firewall'); ?></h2>
        <p>
            <button type="button" id="export_ip_lists" class="button">
                <?php esc_html_e('Export IP Lists', 'wp-security-firewall'); ?>
            </button>
            <button type="button" id="import_ip_lists" class="button">
                <?php esc_html_e('Import IP Lists', 'wp-security-firewall'); ?>
            </button>
        </p>
        <input type="file" id="import_file" style="display:none;" accept=".txt,.json">
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Add current IP to whitelist
    $('#add_current_ip_whitelist').on('click', function() {
        var currentIp = '<?php echo esc_js($_SERVER['REMOTE_ADDR']); ?>';
        var allowedIps = $('#allowed_ips').val();

        if (allowedIps.indexOf(currentIp) === -1) {
            if (allowedIps) {
                allowedIps += "\n";
            }
            allowedIps += currentIp;
            $('#allowed_ips').val(allowedIps);
            alert('<?php esc_html_e('Your IP has been added to the whitelist. Don\'t forget to save!', 'wp-security-firewall'); ?>');
        } else {
            alert('<?php esc_html_e('Your IP is already in the whitelist.', 'wp-security-firewall'); ?>');
        }
    });

    // Export IP lists
    $('#export_ip_lists').on('click', function() {
        var data = {
            blocked: $('#blocked_ips').val().split("\n"),
            allowed: $('#allowed_ips').val().split("\n")
        };

        var dataStr = JSON.stringify(data, null, 2);
        var dataUri = 'data:application/json;charset=utf-8,' + encodeURIComponent(dataStr);

        var exportFileDefaultName = 'wpsf-ip-lists-' + Date.now() + '.json';

        var linkElement = document.createElement('a');
        linkElement.setAttribute('href', dataUri);
        linkElement.setAttribute('download', exportFileDefaultName);
        linkElement.click();
    });

    // Import IP lists
    $('#import_ip_lists').on('click', function() {
        $('#import_file').click();
    });

    $('#import_file').on('change', function(e) {
        var file = e.target.files[0];
        if (!file) return;

        var reader = new FileReader();
        reader.onload = function(e) {
            try {
                var data = JSON.parse(e.target.result);
                if (data.blocked) {
                    $('#blocked_ips').val(data.blocked.join("\n"));
                }
                if (data.allowed) {
                    $('#allowed_ips').val(data.allowed.join("\n"));
                }
                alert('<?php esc_html_e('IP lists imported successfully. Don\'t forget to save!', 'wp-security-firewall'); ?>');
            } catch (err) {
                alert('<?php esc_html_e('Error importing file. Please check the file format.', 'wp-security-firewall'); ?>');
            }
        };
        reader.readAsText(file);
    });
});
</script>
