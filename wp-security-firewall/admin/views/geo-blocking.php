<?php
/**
 * Geo Blocking View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$countries = $this->geo_blocker->get_countries_list();
$blocked_countries = get_option('wpsf_blocked_countries', array());
$country_mode = get_option('wpsf_country_mode', 'blacklist');
$enable_geo_blocking = get_option('wpsf_enable_geo_blocking', '0');
$geoip_service = get_option('wpsf_geoip_service', 'ip-api');
$maxmind_key = get_option('wpsf_maxmind_license_key', '');

settings_errors('wpsf_messages');
?>

<div class="wrap wpsf-geo-blocking">
    <h1><?php esc_html_e('Country Blocking', 'wp-security-firewall'); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('wpsf-geo-settings'); ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="enable_geo_blocking">
                        <?php esc_html_e('Enable Geographic Blocking', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="enable_geo_blocking" id="enable_geo_blocking" value="1" <?php checked($enable_geo_blocking, '1'); ?>>
                        <?php esc_html_e('Enable blocking based on country', 'wp-security-firewall'); ?>
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="country_mode">
                        <?php esc_html_e('Blocking Mode', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <select name="country_mode" id="country_mode">
                        <option value="blacklist" <?php selected($country_mode, 'blacklist'); ?>>
                            <?php esc_html_e('Blacklist (Block selected countries)', 'wp-security-firewall'); ?>
                        </option>
                        <option value="whitelist" <?php selected($country_mode, 'whitelist'); ?>>
                            <?php esc_html_e('Whitelist (Allow only selected countries)', 'wp-security-firewall'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Blacklist: Block access from selected countries. Whitelist: Allow only selected countries.', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="blocked_countries">
                        <?php esc_html_e('Select Countries', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <select name="blocked_countries[]" id="blocked_countries" multiple size="10" style="min-width: 300px;">
                        <?php foreach ($countries as $code => $name): ?>
                            <option value="<?php echo esc_attr($code); ?>" <?php echo in_array($code, $blocked_countries) ? 'selected' : ''; ?>>
                                <?php echo esc_html($name); ?> (<?php echo esc_html($code); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Hold Ctrl (Windows) or Cmd (Mac) to select multiple countries.', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="geoip_service">
                        <?php esc_html_e('GeoIP Service', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <select name="geoip_service" id="geoip_service">
                        <option value="ip-api" <?php selected($geoip_service, 'ip-api'); ?>>
                            IP-API.com (<?php esc_html_e('Free, no API key required', 'wp-security-firewall'); ?>)
                        </option>
                        <option value="ipapi" <?php selected($geoip_service, 'ipapi'); ?>>
                            IPapi.co (<?php esc_html_e('Free tier available', 'wp-security-firewall'); ?>)
                        </option>
                        <option value="maxmind" <?php selected($geoip_service, 'maxmind'); ?>>
                            MaxMind GeoLite2 (<?php esc_html_e('Requires API key', 'wp-security-firewall'); ?>)
                        </option>
                    </select>
                </td>
            </tr>

            <tr id="maxmind_key_row" style="<?php echo $geoip_service !== 'maxmind' ? 'display:none;' : ''; ?>">
                <th scope="row">
                    <label for="maxmind_license_key">
                        <?php esc_html_e('MaxMind License Key', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <input type="text" name="maxmind_license_key" id="maxmind_license_key"
                           value="<?php echo esc_attr($maxmind_key); ?>" class="regular-text">
                    <p class="description">
                        <?php esc_html_e('Enter your MaxMind license key. Get one at maxmind.com', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Test IP Address', 'wp-security-firewall'); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="test_ip">
                        <?php esc_html_e('IP Address', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <input type="text" id="test_ip" class="regular-text"
                           placeholder="<?php esc_attr_e('Enter IP address to test', 'wp-security-firewall'); ?>">
                    <button type="button" id="test_ip_btn" class="button">
                        <?php esc_html_e('Test IP', 'wp-security-firewall'); ?>
                    </button>
                    <div id="test_ip_result" style="margin-top: 10px;"></div>
                </td>
            </tr>
        </table>

        <p class="submit">
            <input type="submit" name="wpsf_save_geo_settings" class="button-primary"
                   value="<?php esc_attr_e('Save Settings', 'wp-security-firewall'); ?>">
        </p>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Toggle MaxMind key field
    $('#geoip_service').on('change', function() {
        if ($(this).val() === 'maxmind') {
            $('#maxmind_key_row').show();
        } else {
            $('#maxmind_key_row').hide();
        }
    });

    // Test IP button
    $('#test_ip_btn').on('click', function() {
        var ip = $('#test_ip').val();
        var resultDiv = $('#test_ip_result');

        if (!ip) {
            resultDiv.html('<p class="notice notice-error inline"><?php esc_html_e('Please enter an IP address', 'wp-security-firewall'); ?></p>');
            return;
        }

        resultDiv.html('<p><?php esc_html_e('Testing...', 'wp-security-firewall'); ?></p>');

        $.post(wpsfAdmin.ajaxUrl, {
            action: 'wpsf_test_ip',
            nonce: wpsfAdmin.nonce,
            ip: ip
        }, function(response) {
            if (response.success) {
                resultDiv.html(
                    '<p class="notice notice-success inline">' +
                    '<?php esc_html_e('Country:', 'wp-security-firewall'); ?> ' + response.data.country_name +
                    ' (' + response.data.country_code + ')' +
                    '</p>'
                );
            } else {
                resultDiv.html('<p class="notice notice-error inline">' + response.data + '</p>');
            }
        });
    });
});
</script>
