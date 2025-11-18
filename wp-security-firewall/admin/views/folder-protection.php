<?php
/**
 * Folder Protection View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$protected_folders = get_option('wpsf_protected_folders', array());
$enable_write_protection = get_option('wpsf_enable_write_protection', '1');
$protection_mode = get_option('wpsf_write_protection_mode', 'active');

$default_folders = array(
    'wp-content/uploads',
    'wp-content/themes',
    'wp-content/plugins'
);

settings_errors('wpsf_messages');
?>

<div class="wrap wpsf-folder-protection">
    <h1><?php esc_html_e('Folder Protection', 'wp-security-firewall'); ?></h1>

    <p><?php esc_html_e('Protect critical folders from unauthorized write attempts (POST/PUT/DELETE) by non-authenticated users.', 'wp-security-firewall'); ?></p>

    <form method="post" action="">
        <?php wp_nonce_field('wpsf-folder-settings'); ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="enable_write_protection">
                        <?php esc_html_e('Enable Write Protection', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="enable_write_protection" id="enable_write_protection"
                               value="1" <?php checked($enable_write_protection, '1'); ?>>
                        <?php esc_html_e('Enable folder write protection', 'wp-security-firewall'); ?>
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="write_protection_mode">
                        <?php esc_html_e('Protection Mode', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <select name="write_protection_mode" id="write_protection_mode">
                        <option value="monitoring" <?php selected($protection_mode, 'monitoring'); ?>>
                            <?php esc_html_e('Monitoring (Log only)', 'wp-security-firewall'); ?>
                        </option>
                        <option value="active" <?php selected($protection_mode, 'active'); ?>>
                            <?php esc_html_e('Active (Block and Log)', 'wp-security-firewall'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Monitoring mode will only log attempts. Active mode will block them.', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Protected Folders', 'wp-security-firewall'); ?></h2>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th width="50"><?php esc_html_e('Protect', 'wp-security-firewall'); ?></th>
                    <th><?php esc_html_e('Folder Path', 'wp-security-firewall'); ?></th>
                    <th><?php esc_html_e('Type', 'wp-security-firewall'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($default_folders as $folder): ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="folders[]" value="<?php echo esc_attr($folder); ?>"
                                   <?php checked(in_array($folder, $protected_folders)); ?>>
                        </td>
                        <td><code><?php echo esc_html($folder); ?></code></td>
                        <td><?php esc_html_e('Default', 'wp-security-firewall'); ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php
                // Show custom folders
                $custom_folders = array_diff($protected_folders, $default_folders);
                foreach ($custom_folders as $folder):
                ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="folders[]" value="<?php echo esc_attr($folder); ?>" checked>
                        </td>
                        <td><code><?php echo esc_html($folder); ?></code></td>
                        <td><?php esc_html_e('Custom', 'wp-security-firewall'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3><?php esc_html_e('Add Custom Folder', 'wp-security-firewall'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="custom_folder">
                        <?php esc_html_e('Folder Path', 'wp-security-firewall'); ?>
                    </label>
                </th>
                <td>
                    <input type="text" name="custom_folder" id="custom_folder" class="regular-text"
                           placeholder="wp-content/custom-folder">
                    <p class="description">
                        <?php esc_html_e('Enter the folder path relative to WordPress root (e.g., wp-content/custom-folder)', 'wp-security-firewall'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <p class="submit">
            <input type="submit" name="wpsf_save_folder_settings" class="button-primary"
                   value="<?php esc_attr_e('Save Settings', 'wp-security-firewall'); ?>">
        </p>
    </form>

    <div class="wpsf-card">
        <h2><?php esc_html_e('How It Works', 'wp-security-firewall'); ?></h2>
        <ul>
            <li><?php esc_html_e('The plugin monitors HTTP requests to protected folders.', 'wp-security-firewall'); ?></li>
            <li><?php esc_html_e('POST, PUT, and DELETE requests from non-authenticated users are detected.', 'wp-security-firewall'); ?></li>
            <li><?php esc_html_e('In monitoring mode, attempts are logged but not blocked.', 'wp-security-firewall'); ?></li>
            <li><?php esc_html_e('In active mode, attempts are blocked and logged.', 'wp-security-firewall'); ?></li>
            <li><?php esc_html_e('Logged-in users are not affected by this protection.', 'wp-security-firewall'); ?></li>
        </ul>
    </div>
</div>
