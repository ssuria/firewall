<?php
/**
 * Logs View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get filters
$current_page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
$filter_ip = isset($_GET['filter_ip']) ? sanitize_text_field($_GET['filter_ip']) : '';
$filter_country = isset($_GET['filter_country']) ? sanitize_text_field($_GET['filter_country']) : '';
$filter_type = isset($_GET['filter_type']) ? sanitize_text_field($_GET['filter_type']) : '';
$filter_date_from = isset($_GET['filter_date_from']) ? sanitize_text_field($_GET['filter_date_from']) : '';
$filter_date_to = isset($_GET['filter_date_to']) ? sanitize_text_field($_GET['filter_date_to']) : '';

// Get logs
$args = array(
    'page' => $current_page,
    'per_page' => 20,
    'ip_address' => $filter_ip,
    'country_code' => $filter_country,
    'block_type' => $filter_type,
    'date_from' => $filter_date_from,
    'date_to' => $filter_date_to,
);

$logs_data = $this->logger->get_logs($args);
$logs = $logs_data['items'];
$total_pages = $logs_data['pages'];
?>

<div class="wrap wpsf-logs">
    <h1><?php esc_html_e('Firewall Logs', 'wp-security-firewall'); ?></h1>

    <!-- Filters -->
    <div class="wpsf-card">
        <h2><?php esc_html_e('Filters', 'wp-security-firewall'); ?></h2>
        <form method="get" action="">
            <input type="hidden" name="page" value="wpsf-logs">

            <table class="form-table">
                <tr>
                    <th><label for="filter_ip"><?php esc_html_e('IP Address', 'wp-security-firewall'); ?></label></th>
                    <td><input type="text" id="filter_ip" name="filter_ip" value="<?php echo esc_attr($filter_ip); ?>" class="regular-text"></td>

                    <th><label for="filter_country"><?php esc_html_e('Country Code', 'wp-security-firewall'); ?></label></th>
                    <td><input type="text" id="filter_country" name="filter_country" value="<?php echo esc_attr($filter_country); ?>" placeholder="US" maxlength="2"></td>
                </tr>
                <tr>
                    <th><label for="filter_type"><?php esc_html_e('Block Type', 'wp-security-firewall'); ?></label></th>
                    <td>
                        <select id="filter_type" name="filter_type">
                            <option value=""><?php esc_html_e('All Types', 'wp-security-firewall'); ?></option>
                            <option value="geo_block" <?php selected($filter_type, 'geo_block'); ?>><?php esc_html_e('Geographic Block', 'wp-security-firewall'); ?></option>
                            <option value="ip_blacklist" <?php selected($filter_type, 'ip_blacklist'); ?>><?php esc_html_e('IP Blacklist', 'wp-security-firewall'); ?></option>
                            <option value="write_protection" <?php selected($filter_type, 'write_protection'); ?>><?php esc_html_e('Write Protection', 'wp-security-firewall'); ?></option>
                            <option value="emergency_mode" <?php selected($filter_type, 'emergency_mode'); ?>><?php esc_html_e('Emergency Mode', 'wp-security-firewall'); ?></option>
                        </select>
                    </td>

                    <th><label for="filter_date_from"><?php esc_html_e('Date Range', 'wp-security-firewall'); ?></label></th>
                    <td>
                        <input type="text" id="filter_date_from" name="filter_date_from" value="<?php echo esc_attr($filter_date_from); ?>"
                               placeholder="<?php esc_attr_e('From', 'wp-security-firewall'); ?>" class="wpsf-datepicker">
                        <input type="text" id="filter_date_to" name="filter_date_to" value="<?php echo esc_attr($filter_date_to); ?>"
                               placeholder="<?php esc_attr_e('To', 'wp-security-firewall'); ?>" class="wpsf-datepicker">
                    </td>
                </tr>
            </table>

            <p>
                <button type="submit" class="button"><?php esc_html_e('Apply Filters', 'wp-security-firewall'); ?></button>
                <a href="<?php echo admin_url('admin.php?page=wpsf-logs'); ?>" class="button"><?php esc_html_e('Clear Filters', 'wp-security-firewall'); ?></a>
                <button type="button" id="export_logs" class="button"><?php esc_html_e('Export to CSV', 'wp-security-firewall'); ?></button>
                <button type="button" id="clear_logs" class="button button-secondary" style="float:right;">
                    <?php esc_html_e('Clear All Logs', 'wp-security-firewall'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- Logs Table -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th width="60"><?php esc_html_e('ID', 'wp-security-firewall'); ?></th>
                <th><?php esc_html_e('Date/Time', 'wp-security-firewall'); ?></th>
                <th><?php esc_html_e('IP Address', 'wp-security-firewall'); ?></th>
                <th><?php esc_html_e('Country', 'wp-security-firewall'); ?></th>
                <th><?php esc_html_e('Block Type', 'wp-security-firewall'); ?></th>
                <th><?php esc_html_e('URL', 'wp-security-firewall'); ?></th>
                <th><?php esc_html_e('User Agent', 'wp-security-firewall'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($logs)): ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log->id); ?></td>
                        <td><?php echo esc_html($log->timestamp); ?></td>
                        <td><code><?php echo esc_html($log->ip_address); ?></code></td>
                        <td>
                            <?php if ($log->country_code): ?>
                                <?php echo esc_html($log->country_name); ?>
                                (<strong><?php echo esc_html($log->country_code); ?></strong>)
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $badge_class = 'wpsf-badge';
                            switch ($log->block_type) {
                                case 'geo_block':
                                    $badge_class .= ' wpsf-badge-geo';
                                    $label = __('Geo Block', 'wp-security-firewall');
                                    break;
                                case 'ip_blacklist':
                                    $badge_class .= ' wpsf-badge-ip';
                                    $label = __('IP Block', 'wp-security-firewall');
                                    break;
                                case 'write_protection':
                                    $badge_class .= ' wpsf-badge-write';
                                    $label = __('Write Protection', 'wp-security-firewall');
                                    break;
                                case 'emergency_mode':
                                    $badge_class .= ' wpsf-badge-emergency';
                                    $label = __('Emergency', 'wp-security-firewall');
                                    break;
                                default:
                                    $label = esc_html($log->block_type);
                            }
                            ?>
                            <span class="<?php echo esc_attr($badge_class); ?>"><?php echo esc_html($label); ?></span>
                        </td>
                        <td><small><?php echo esc_html($log->blocked_url); ?></small></td>
                        <td><small><?php echo esc_html(substr($log->user_agent, 0, 50)); ?><?php echo strlen($log->user_agent) > 50 ? '...' : ''; ?></small></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7"><?php esc_html_e('No logs found.', 'wp-security-firewall'); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="tablenav">
            <div class="tablenav-pages">
                <?php
                $page_links = paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo;', 'wp-security-firewall'),
                    'next_text' => __('&raquo;', 'wp-security-firewall'),
                    'total' => $total_pages,
                    'current' => $current_page,
                    'add_args' => array(
                        'filter_ip' => $filter_ip,
                        'filter_country' => $filter_country,
                        'filter_type' => $filter_type,
                        'filter_date_from' => $filter_date_from,
                        'filter_date_to' => $filter_date_to,
                    )
                ));

                echo $page_links;
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    // Datepicker
    $('.wpsf-datepicker').datepicker({
        dateFormat: 'yy-mm-dd'
    });

    // Export logs
    $('#export_logs').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).text('<?php esc_html_e('Exporting...', 'wp-security-firewall'); ?>');

        $.post(wpsfAdmin.ajaxUrl, {
            action: 'wpsf_export_logs',
            nonce: wpsfAdmin.nonce,
            ip_address: '<?php echo esc_js($filter_ip); ?>',
            country_code: '<?php echo esc_js($filter_country); ?>',
            block_type: '<?php echo esc_js($filter_type); ?>',
            date_from: '<?php echo esc_js($filter_date_from); ?>',
            date_to: '<?php echo esc_js($filter_date_to); ?>'
        }, function(response) {
            btn.prop('disabled', false).text('<?php esc_html_e('Export to CSV', 'wp-security-firewall'); ?>');

            if (response.success) {
                var dataUri = 'data:text/csv;charset=utf-8,' + encodeURIComponent(response.data.csv);
                var exportFileDefaultName = 'wpsf-logs-' + Date.now() + '.csv';

                var linkElement = document.createElement('a');
                linkElement.setAttribute('href', dataUri);
                linkElement.setAttribute('download', exportFileDefaultName);
                linkElement.click();
            } else {
                alert('<?php esc_html_e('Error exporting logs', 'wp-security-firewall'); ?>');
            }
        });
    });

    // Clear logs
    $('#clear_logs').on('click', function() {
        if (!confirm(wpsfAdmin.strings.confirmClearLogs)) {
            return;
        }

        var btn = $(this);
        btn.prop('disabled', true).text('<?php esc_html_e('Clearing...', 'wp-security-firewall'); ?>');

        $.post(wpsfAdmin.ajaxUrl, {
            action: 'wpsf_clear_logs',
            nonce: wpsfAdmin.nonce,
            days: 0
        }, function(response) {
            btn.prop('disabled', false).text('<?php esc_html_e('Clear All Logs', 'wp-security-firewall'); ?>');

            if (response.success) {
                alert('<?php esc_html_e('Logs cleared successfully', 'wp-security-firewall'); ?>');
                location.reload();
            } else {
                alert('<?php esc_html_e('Error clearing logs', 'wp-security-firewall'); ?>');
            }
        });
    });
});
</script>
