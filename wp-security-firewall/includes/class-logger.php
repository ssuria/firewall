<?php
/**
 * Logger Class
 *
 * Handles logging of firewall events
 *
 * @package WP_Security_Firewall
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WPSF_Logger {

    /**
     * Table name
     *
     * @var string
     */
    private $table_name;

    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'wpsf_logs';
    }

    /**
     * Log a blocked attempt
     *
     * @param string $ip_address IP address
     * @param string $block_type Type of block (geo, ip, write_protection)
     * @param string $url Blocked URL
     * @param array $extra_data Additional data (country_code, country_name, etc.)
     * @return int|false Insert ID or false on failure
     */
    public function log_blocked_attempt($ip_address, $block_type, $url, $extra_data = array()) {
        global $wpdb;

        $data = array(
            'ip_address' => sanitize_text_field($ip_address),
            'country_code' => isset($extra_data['country_code']) ? sanitize_text_field($extra_data['country_code']) : null,
            'country_name' => isset($extra_data['country_name']) ? sanitize_text_field($extra_data['country_name']) : null,
            'blocked_url' => esc_url_raw($url),
            'block_type' => sanitize_text_field($block_type),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '',
            'timestamp' => current_time('mysql')
        );

        $result = $wpdb->insert(
            $this->table_name,
            $data,
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        // Check if we need to send notification
        if ($result) {
            $this->check_notification_threshold();
            $this->check_auto_block($ip_address);
        }

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Get logs with pagination and filters
     *
     * @param array $args Query arguments
     * @return array
     */
    public function get_logs($args = array()) {
        global $wpdb;

        $defaults = array(
            'per_page' => 20,
            'page' => 1,
            'ip_address' => '',
            'country_code' => '',
            'block_type' => '',
            'date_from' => '',
            'date_to' => '',
            'orderby' => 'timestamp',
            'order' => 'DESC'
        );

        $args = wp_parse_args($args, $defaults);

        // Build WHERE clause
        $where = array('1=1');
        $where_values = array();

        if (!empty($args['ip_address'])) {
            $where[] = 'ip_address = %s';
            $where_values[] = $args['ip_address'];
        }

        if (!empty($args['country_code'])) {
            $where[] = 'country_code = %s';
            $where_values[] = $args['country_code'];
        }

        if (!empty($args['block_type'])) {
            $where[] = 'block_type = %s';
            $where_values[] = $args['block_type'];
        }

        if (!empty($args['date_from'])) {
            $where[] = 'timestamp >= %s';
            $where_values[] = $args['date_from'] . ' 00:00:00';
        }

        if (!empty($args['date_to'])) {
            $where[] = 'timestamp <= %s';
            $where_values[] = $args['date_to'] . ' 23:59:59';
        }

        $where_clause = implode(' AND ', $where);

        // Get total count
        $count_query = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_clause}";
        if (!empty($where_values)) {
            $count_query = $wpdb->prepare($count_query, $where_values);
        }
        $total_items = $wpdb->get_var($count_query);

        // Get paginated results
        $offset = ($args['page'] - 1) * $args['per_page'];
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);

        $query = "SELECT * FROM {$this->table_name}
                  WHERE {$where_clause}
                  ORDER BY {$orderby}
                  LIMIT %d OFFSET %d";

        $query_values = array_merge($where_values, array($args['per_page'], $offset));
        $results = $wpdb->get_results($wpdb->prepare($query, $query_values));

        return array(
            'items' => $results,
            'total' => $total_items,
            'pages' => ceil($total_items / $args['per_page'])
        );
    }

    /**
     * Get statistics
     *
     * @param string $period Period (today, week, month, year, all)
     * @return array
     */
    public function get_statistics($period = 'all') {
        global $wpdb;

        $where = '1=1';

        switch ($period) {
            case 'today':
                $where = "DATE(timestamp) = CURDATE()";
                break;
            case 'week':
                $where = "timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $where = "timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
            case 'year':
                $where = "timestamp >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }

        // Total blocks
        $total = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE {$where}");

        // Blocks by type
        $by_type = $wpdb->get_results(
            "SELECT block_type, COUNT(*) as count
             FROM {$this->table_name}
             WHERE {$where}
             GROUP BY block_type
             ORDER BY count DESC"
        );

        // Top blocked countries
        $by_country = $wpdb->get_results(
            "SELECT country_code, country_name, COUNT(*) as count
             FROM {$this->table_name}
             WHERE {$where} AND country_code IS NOT NULL
             GROUP BY country_code, country_name
             ORDER BY count DESC
             LIMIT 10"
        );

        // Top blocked IPs
        $by_ip = $wpdb->get_results(
            "SELECT ip_address, COUNT(*) as count
             FROM {$this->table_name}
             WHERE {$where}
             GROUP BY ip_address
             ORDER BY count DESC
             LIMIT 10"
        );

        // Blocks over time (last 7 days)
        $over_time = $wpdb->get_results(
            "SELECT DATE(timestamp) as date, COUNT(*) as count
             FROM {$this->table_name}
             WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY DATE(timestamp)
             ORDER BY date ASC"
        );

        return array(
            'total' => $total,
            'by_type' => $by_type,
            'by_country' => $by_country,
            'by_ip' => $by_ip,
            'over_time' => $over_time
        );
    }

    /**
     * Clear old logs
     *
     * @param int $days Days to keep (0 = all)
     * @return int Number of deleted rows
     */
    public function clear_logs($days = 0) {
        global $wpdb;

        if ($days > 0) {
            $result = $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$this->table_name} WHERE timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)",
                    $days
                )
            );
        } else {
            $result = $wpdb->query("TRUNCATE TABLE {$this->table_name}");
        }

        return $result;
    }

    /**
     * Check if notification threshold is reached
     */
    private function check_notification_threshold() {
        if (!get_option('wpsf_email_notifications', '0')) {
            return;
        }

        $threshold = intval(get_option('wpsf_notification_threshold', 10));
        $last_check = get_transient('wpsf_last_notification_check');

        // Only check once per hour
        if ($last_check) {
            return;
        }

        global $wpdb;
        $count = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_name}
             WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );

        if ($count >= $threshold) {
            $this->send_notification($count);
            set_transient('wpsf_last_notification_check', time(), HOUR_IN_SECONDS);
        }
    }

    /**
     * Send email notification
     *
     * @param int $count Number of attempts
     */
    private function send_notification($count) {
        $to = get_option('wpsf_notification_email', get_option('admin_email'));
        $subject = sprintf(__('[%s] Security Alert: Multiple blocked attempts', 'wp-security-firewall'), get_bloginfo('name'));

        $message = sprintf(
            __("Security Alert!\n\nWP Security Firewall has blocked %d attempts in the last hour.\n\nPlease review your firewall logs for more details.\n\nLog URL: %s", 'wp-security-firewall'),
            $count,
            admin_url('admin.php?page=wpsf-logs')
        );

        wp_mail($to, $subject, $message);
    }

    /**
     * Check if IP should be auto-blocked
     *
     * @param string $ip_address IP address
     */
    private function check_auto_block($ip_address) {
        if (!get_option('wpsf_auto_block_enabled', '0')) {
            return;
        }

        $max_attempts = intval(get_option('wpsf_auto_block_attempts', 5));

        global $wpdb;
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name}
                 WHERE ip_address = %s
                 AND timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
                $ip_address
            )
        );

        if ($count >= $max_attempts) {
            // Add to blocked IPs
            $blocked_ips = get_option('wpsf_blocked_ips', array());
            if (!in_array($ip_address, $blocked_ips)) {
                $blocked_ips[] = $ip_address;
                update_option('wpsf_blocked_ips', $blocked_ips);
            }
        }
    }

    /**
     * Get attempt count for an IP
     *
     * @param string $ip_address IP address
     * @param int $hours Hours to check
     * @return int
     */
    public function get_attempt_count($ip_address, $hours = 1) {
        global $wpdb;

        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name}
                 WHERE ip_address = %s
                 AND timestamp >= DATE_SUB(NOW(), INTERVAL %d HOUR)",
                $ip_address,
                $hours
            )
        );
    }

    /**
     * Export logs to CSV
     *
     * @param array $args Query arguments
     * @return string CSV content
     */
    public function export_to_csv($args = array()) {
        $args['per_page'] = 10000; // Export max 10k records
        $args['page'] = 1;

        $logs = $this->get_logs($args);

        $csv = "ID,IP Address,Country Code,Country Name,Blocked URL,Block Type,User Agent,Timestamp\n";

        foreach ($logs['items'] as $log) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%s,%s,%s\n",
                $log->id,
                $log->ip_address,
                $log->country_code,
                $log->country_name,
                $log->blocked_url,
                $log->block_type,
                str_replace('"', '""', $log->user_agent),
                $log->timestamp
            );
        }

        return $csv;
    }
}
