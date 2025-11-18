<?php
/**
 * Dashboard View
 *
 * @package WP_Security_Firewall
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$stats = $this->logger->get_statistics('week');
$firewall_enabled = get_option('wpsf_enable_firewall', '1');
$emergency_mode = get_option('wpsf_emergency_mode', '0');
?>

<div class="wrap wpsf-dashboard">
    <h1><?php esc_html_e('WP Security Firewall Dashboard', 'wp-security-firewall'); ?></h1>

    <?php if ($emergency_mode): ?>
        <div class="notice notice-error">
            <p><strong><?php esc_html_e('EMERGENCY MODE ACTIVE!', 'wp-security-firewall'); ?></strong></p>
            <p><?php esc_html_e('Only whitelisted IPs can access the site.', 'wp-security-firewall'); ?></p>
        </div>
    <?php endif; ?>

    <?php if (!$firewall_enabled): ?>
        <div class="notice notice-warning">
            <p><?php esc_html_e('Firewall is currently disabled.', 'wp-security-firewall'); ?></p>
        </div>
    <?php endif; ?>

    <div class="wpsf-stats-grid">
        <!-- Total Blocks -->
        <div class="wpsf-stat-card">
            <div class="wpsf-stat-icon">
                <span class="dashicons dashicons-shield"></span>
            </div>
            <div class="wpsf-stat-content">
                <div class="wpsf-stat-label"><?php esc_html_e('Total Blocks (7 days)', 'wp-security-firewall'); ?></div>
                <div class="wpsf-stat-value"><?php echo number_format($stats['total']); ?></div>
            </div>
        </div>

        <!-- Geo Blocks -->
        <div class="wpsf-stat-card">
            <div class="wpsf-stat-icon">
                <span class="dashicons dashicons-admin-site"></span>
            </div>
            <div class="wpsf-stat-content">
                <div class="wpsf-stat-label"><?php esc_html_e('Geo Blocks', 'wp-security-firewall'); ?></div>
                <div class="wpsf-stat-value">
                    <?php
                    $geo_count = 0;
                    foreach ($stats['by_type'] as $type) {
                        if ($type->block_type === 'geo_block') {
                            $geo_count = $type->count;
                            break;
                        }
                    }
                    echo number_format($geo_count);
                    ?>
                </div>
            </div>
        </div>

        <!-- IP Blocks -->
        <div class="wpsf-stat-card">
            <div class="wpsf-stat-icon">
                <span class="dashicons dashicons-networking"></span>
            </div>
            <div class="wpsf-stat-content">
                <div class="wpsf-stat-label"><?php esc_html_e('IP Blocks', 'wp-security-firewall'); ?></div>
                <div class="wpsf-stat-value">
                    <?php
                    $ip_count = 0;
                    foreach ($stats['by_type'] as $type) {
                        if ($type->block_type === 'ip_blacklist') {
                            $ip_count = $type->count;
                            break;
                        }
                    }
                    echo number_format($ip_count);
                    ?>
                </div>
            </div>
        </div>

        <!-- Write Protection -->
        <div class="wpsf-stat-card">
            <div class="wpsf-stat-icon">
                <span class="dashicons dashicons-lock"></span>
            </div>
            <div class="wpsf-stat-content">
                <div class="wpsf-stat-label"><?php esc_html_e('Write Attempts', 'wp-security-firewall'); ?></div>
                <div class="wpsf-stat-value">
                    <?php
                    $write_count = 0;
                    foreach ($stats['by_type'] as $type) {
                        if ($type->block_type === 'write_protection') {
                            $write_count = $type->count;
                            break;
                        }
                    }
                    echo number_format($write_count);
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="wpsf-row">
        <!-- Top Blocked Countries -->
        <div class="wpsf-col-6">
            <div class="wpsf-card">
                <h2><?php esc_html_e('Top Blocked Countries', 'wp-security-firewall'); ?></h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Country', 'wp-security-firewall'); ?></th>
                            <th><?php esc_html_e('Code', 'wp-security-firewall'); ?></th>
                            <th><?php esc_html_e('Count', 'wp-security-firewall'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($stats['by_country'])): ?>
                            <?php foreach (array_slice($stats['by_country'], 0, 5) as $country): ?>
                                <tr>
                                    <td><?php echo esc_html($country->country_name); ?></td>
                                    <td><?php echo esc_html($country->country_code); ?></td>
                                    <td><?php echo number_format($country->count); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3"><?php esc_html_e('No data available', 'wp-security-firewall'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Blocked IPs -->
        <div class="wpsf-col-6">
            <div class="wpsf-card">
                <h2><?php esc_html_e('Top Blocked IPs', 'wp-security-firewall'); ?></h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('IP Address', 'wp-security-firewall'); ?></th>
                            <th><?php esc_html_e('Count', 'wp-security-firewall'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($stats['by_ip'])): ?>
                            <?php foreach (array_slice($stats['by_ip'], 0, 5) as $ip): ?>
                                <tr>
                                    <td><?php echo esc_html($ip->ip_address); ?></td>
                                    <td><?php echo number_format($ip->count); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2"><?php esc_html_e('No data available', 'wp-security-firewall'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Chart: Blocks Over Time -->
    <div class="wpsf-card">
        <h2><?php esc_html_e('Blocks Over Time (Last 7 Days)', 'wp-security-firewall'); ?></h2>
        <div id="wpsf-chart-container">
            <canvas id="wpsf-blocks-chart"></canvas>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        // Prepare chart data
        var chartData = <?php echo json_encode($stats['over_time']); ?>;
        var labels = chartData.map(function(item) { return item.date; });
        var data = chartData.map(function(item) { return parseInt(item.count); });

        // Create simple bar chart using divs
        var chartHtml = '<div class="wpsf-simple-chart">';
        var maxValue = Math.max.apply(null, data);

        for (var i = 0; i < labels.length; i++) {
            var height = maxValue > 0 ? (data[i] / maxValue * 100) : 0;
            chartHtml += '<div class="wpsf-chart-bar">';
            chartHtml += '<div class="wpsf-chart-bar-fill" style="height: ' + height + '%"></div>';
            chartHtml += '<div class="wpsf-chart-bar-label">' + labels[i] + '</div>';
            chartHtml += '<div class="wpsf-chart-bar-value">' + data[i] + '</div>';
            chartHtml += '</div>';
        }

        chartHtml += '</div>';
        $('#wpsf-chart-container').html(chartHtml);
    });
    </script>
</div>
