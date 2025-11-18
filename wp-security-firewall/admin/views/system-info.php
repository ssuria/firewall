<?php
/**
 * System Info View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$system_info = $this->get_system_info();
$plugins = get_plugins();
$active_plugins = get_option('active_plugins', array());
?>

<div class="wrap wpsf-system-info">
    <h1><?php esc_html_e('System Information', 'wp-security-firewall'); ?></h1>

    <!-- WordPress & Server Info -->
    <div class="wpsf-card">
        <h2><?php esc_html_e('WordPress & Server Information', 'wp-security-firewall'); ?></h2>
        <table class="wp-list-table widefat fixed striped">
            <tbody>
                <tr>
                    <th><?php esc_html_e('WordPress Version', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['wordpress_version']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('PHP Version', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['php_version']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('MySQL Version', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['mysql_version']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Server Software', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['server_software']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Max Upload Size', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['max_upload_size']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('PHP Memory Limit', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['memory_limit']); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('PHP Time Limit', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($system_info['time_limit']); ?> <?php esc_html_e('seconds', 'wp-security-firewall'); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Your Current IP', 'wp-security-firewall'); ?></th>
                    <td><strong><?php echo esc_html($system_info['current_ip']); ?></strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Installed Plugins -->
    <div class="wpsf-card">
        <h2><?php esc_html_e('Installed Plugins', 'wp-security-firewall'); ?></h2>
        <p>
            <button type="button" id="export_plugins_csv" class="button">
                <?php esc_html_e('Export to CSV', 'wp-security-firewall'); ?>
            </button>
        </p>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Plugin Name', 'wp-security-firewall'); ?></th>
                    <th><?php esc_html_e('Version', 'wp-security-firewall'); ?></th>
                    <th><?php esc_html_e('Author', 'wp-security-firewall'); ?></th>
                    <th><?php esc_html_e('Status', 'wp-security-firewall'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plugins as $plugin_path => $plugin_data): ?>
                    <tr>
                        <td><strong><?php echo esc_html($plugin_data['Name']); ?></strong></td>
                        <td><?php echo esc_html($plugin_data['Version']); ?></td>
                        <td><?php echo esc_html($plugin_data['Author']); ?></td>
                        <td>
                            <?php if (in_array($plugin_path, $active_plugins)): ?>
                                <span class="wpsf-status-active"><?php esc_html_e('Active', 'wp-security-firewall'); ?></span>
                            <?php else: ?>
                                <span class="wpsf-status-inactive"><?php esc_html_e('Inactive', 'wp-security-firewall'); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Active Theme -->
    <div class="wpsf-card">
        <h2><?php esc_html_e('Active Theme', 'wp-security-firewall'); ?></h2>
        <?php $theme = wp_get_theme(); ?>
        <table class="wp-list-table widefat fixed striped">
            <tbody>
                <tr>
                    <th><?php esc_html_e('Theme Name', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($theme->get('Name')); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Version', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($theme->get('Version')); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Author', 'wp-security-firewall'); ?></th>
                    <td><?php echo esc_html($theme->get('Author')); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Export plugins to CSV
    $('#export_plugins_csv').on('click', function() {
        var csv = 'Plugin Name,Version,Author,Status\n';

        <?php foreach ($plugins as $plugin_path => $plugin_data): ?>
            csv += '<?php echo addslashes($plugin_data['Name']); ?>,' +
                   '<?php echo esc_js($plugin_data['Version']); ?>,' +
                   '<?php echo addslashes(strip_tags($plugin_data['Author'])); ?>,' +
                   '<?php echo in_array($plugin_path, $active_plugins) ? 'Active' : 'Inactive'; ?>\n';
        <?php endforeach; ?>

        var dataUri = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
        var exportFileDefaultName = 'wordpress-plugins-' + Date.now() + '.csv';

        var linkElement = document.createElement('a');
        linkElement.setAttribute('href', dataUri);
        linkElement.setAttribute('download', exportFileDefaultName);
        linkElement.click();
    });
});
</script>
