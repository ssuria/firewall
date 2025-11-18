<?php
/**
 * Firewall Class
 *
 * Core firewall functionality for blocking requests
 *
 * @package WP_Security_Firewall
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WPSF_Firewall {

    /**
     * Logger instance
     *
     * @var WPSF_Logger
     */
    private $logger;

    /**
     * Geo Blocker instance
     *
     * @var WPSF_Geo_Blocker
     */
    private $geo_blocker;

    /**
     * Constructor
     *
     * @param WPSF_Logger $logger Logger instance
     * @param WPSF_Geo_Blocker $geo_blocker Geo Blocker instance
     */
    public function __construct($logger, $geo_blocker) {
        $this->logger = $logger;
        $this->geo_blocker = $geo_blocker;
    }

    /**
     * Initialize firewall
     */
    public function init() {
        if (!get_option('wpsf_enable_firewall', '1')) {
            return;
        }

        // Login protection
        if (get_option('wpsf_enable_login_protection', '1')) {
            add_action('login_init', array($this, 'check_login_access'), 1);
            add_filter('authenticate', array($this, 'check_auth_access'), 1, 1);
        }

        // Write protection
        if (get_option('wpsf_enable_write_protection', '1')) {
            add_action('init', array($this, 'check_write_protection'), 1);
        }

        // Emergency mode check
        if (get_option('wpsf_emergency_mode', '0')) {
            add_action('init', array($this, 'emergency_mode_check'), 0);
        }
    }

    /**
     * Emergency mode - block everything except whitelisted IPs
     */
    public function emergency_mode_check() {
        $ip_address = $this->get_client_ip();
        $allowed_ips = get_option('wpsf_allowed_ips', array());

        // Always allow admin IPs in emergency mode
        if (!$this->is_ip_allowed($ip_address) && !in_array($ip_address, $allowed_ips)) {
            $this->block_request('emergency_mode', __('Site is in emergency mode', 'wp-security-firewall'));
        }
    }

    /**
     * Check login access
     */
    public function check_login_access() {
        $ip_address = $this->get_client_ip();

        // Check if IP is in whitelist
        if ($this->is_ip_allowed($ip_address)) {
            return;
        }

        // Check if IP is in blacklist
        if ($this->is_ip_blocked($ip_address)) {
            $this->block_request('ip_blacklist', __('Your IP address has been blocked', 'wp-security-firewall'));
        }

        // Check geographic blocking
        if ($this->geo_blocker->should_block_ip($ip_address)) {
            $country_data = $this->geo_blocker->get_country_from_ip($ip_address);
            $this->block_request('geo_block', __('Access from your country is not allowed', 'wp-security-firewall'), $country_data);
        }
    }

    /**
     * Check authentication access (frontend login forms)
     *
     * @param WP_User|WP_Error|null $user User object or error
     * @return WP_User|WP_Error
     */
    public function check_auth_access($user) {
        // Skip if already an error
        if (is_wp_error($user)) {
            return $user;
        }

        // Skip for AJAX requests
        if (defined('DOING_AJAX') && DOING_AJAX) {
            return $user;
        }

        $ip_address = $this->get_client_ip();

        // Check if IP is in whitelist
        if ($this->is_ip_allowed($ip_address)) {
            return $user;
        }

        // Check if IP is in blacklist
        if ($this->is_ip_blocked($ip_address)) {
            $this->logger->log_blocked_attempt($ip_address, 'ip_blacklist', $this->get_current_url());
            return new WP_Error('ip_blocked', __('Your IP address has been blocked', 'wp-security-firewall'));
        }

        // Check geographic blocking
        if ($this->geo_blocker->should_block_ip($ip_address)) {
            $country_data = $this->geo_blocker->get_country_from_ip($ip_address);
            $this->logger->log_blocked_attempt($ip_address, 'geo_block', $this->get_current_url(), $country_data);
            return new WP_Error('geo_blocked', __('Access from your country is not allowed', 'wp-security-firewall'));
        }

        return $user;
    }

    /**
     * Check write protection for unauthorized requests
     */
    public function check_write_protection() {
        // Skip for logged-in users
        if (is_user_logged_in()) {
            return;
        }

        // Only check POST, PUT, DELETE requests
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, array('POST', 'PUT', 'DELETE'))) {
            return;
        }

        // Skip for wp-login.php and wp-admin (handled separately)
        if (is_admin() || strpos($_SERVER['REQUEST_URI'], 'wp-login.php') !== false) {
            return;
        }

        $request_uri = $_SERVER['REQUEST_URI'];
        $protected_folders = get_option('wpsf_protected_folders', array());

        foreach ($protected_folders as $folder) {
            if (strpos($request_uri, $folder) !== false) {
                $ip_address = $this->get_client_ip();
                $mode = get_option('wpsf_write_protection_mode', 'active');

                // Log the attempt
                $this->logger->log_blocked_attempt($ip_address, 'write_protection', $this->get_current_url());

                // Block if in active mode
                if ($mode === 'active') {
                    $this->block_request('write_protection', __('Unauthorized write access detected', 'wp-security-firewall'));
                }

                break;
            }
        }
    }

    /**
     * Block request and log
     *
     * @param string $block_type Type of block
     * @param string $message Message to display
     * @param array $extra_data Additional data
     */
    private function block_request($block_type, $message, $extra_data = array()) {
        $ip_address = $this->get_client_ip();

        // Log the blocked attempt
        $this->logger->log_blocked_attempt($ip_address, $block_type, $this->get_current_url(), $extra_data);

        // Send headers
        status_header(403);
        nocache_headers();

        // Display message
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>' . esc_html__('Access Denied', 'wp-security-firewall') . '</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            background: #f1f1f1;
            color: #444;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 100px auto;
            background: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        h1 {
            color: #dc3232;
            margin-top: 0;
        }
        p {
            line-height: 1.6;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>' . esc_html__('Access Denied', 'wp-security-firewall') . '</h1>
        <p>' . esc_html($message) . '</p>
        <div class="footer">
            <p>' . sprintf(esc_html__('Your IP: %s', 'wp-security-firewall'), esc_html($ip_address)) . '</p>
            <p>' . sprintf(esc_html__('Reference ID: %s', 'wp-security-firewall'), esc_html(uniqid())) . '</p>
        </div>
    </div>
</body>
</html>';

        echo $html;
        exit;
    }

    /**
     * Check if IP is allowed (whitelisted)
     *
     * @param string $ip_address IP address
     * @return bool
     */
    private function is_ip_allowed($ip_address) {
        $allowed_ips = get_option('wpsf_allowed_ips', array());

        foreach ($allowed_ips as $allowed) {
            if ($this->ip_matches($ip_address, $allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP is blocked (blacklisted)
     *
     * @param string $ip_address IP address
     * @return bool
     */
    private function is_ip_blocked($ip_address) {
        $blocked_ips = get_option('wpsf_blocked_ips', array());

        foreach ($blocked_ips as $blocked) {
            if ($this->ip_matches($ip_address, $blocked)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP matches pattern (supports CIDR notation)
     *
     * @param string $ip IP address to check
     * @param string $pattern Pattern (single IP or CIDR range)
     * @return bool
     */
    private function ip_matches($ip, $pattern) {
        // Exact match
        if ($ip === $pattern) {
            return true;
        }

        // Check CIDR notation
        if (strpos($pattern, '/') !== false) {
            return $this->ip_in_cidr($ip, $pattern);
        }

        return false;
    }

    /**
     * Check if IP is in CIDR range
     *
     * @param string $ip IP address
     * @param string $cidr CIDR notation (e.g., 192.168.1.0/24)
     * @return bool
     */
    private function ip_in_cidr($ip, $cidr) {
        list($subnet, $mask) = explode('/', $cidr);

        $ip_long = ip2long($ip);
        $subnet_long = ip2long($subnet);
        $mask_long = -1 << (32 - (int)$mask);

        $subnet_long &= $mask_long;

        return ($ip_long & $mask_long) === $subnet_long;
    }

    /**
     * Get client IP address
     *
     * @return string
     */
    private function get_client_ip() {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'
        );

        foreach ($ip_keys as $key) {
            if (isset($_SERVER[$key]) && !empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];

                // Handle comma-separated IPs (from proxies)
                if (strpos($ip, ',') !== false) {
                    $ips = explode(',', $ip);
                    $ip = trim($ips[0]);
                }

                // Validate IP
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Get current URL
     *
     * @return string
     */
    private function get_current_url() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        return $protocol . '://' . $host . $uri;
    }

    /**
     * Validate IP address format
     *
     * @param string $ip IP address or CIDR
     * @return bool
     */
    public function validate_ip($ip) {
        // Check CIDR notation
        if (strpos($ip, '/') !== false) {
            list($subnet, $mask) = explode('/', $ip);

            if (!filter_var($subnet, FILTER_VALIDATE_IP)) {
                return false;
            }

            $mask = intval($mask);
            if ($mask < 0 || $mask > 32) {
                return false;
            }

            return true;
        }

        // Check single IP
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * Add IP to blacklist
     *
     * @param string $ip IP address or CIDR
     * @return bool
     */
    public function add_blocked_ip($ip) {
        if (!$this->validate_ip($ip)) {
            return false;
        }

        $blocked_ips = get_option('wpsf_blocked_ips', array());

        if (!in_array($ip, $blocked_ips)) {
            $blocked_ips[] = $ip;
            return update_option('wpsf_blocked_ips', $blocked_ips);
        }

        return true;
    }

    /**
     * Remove IP from blacklist
     *
     * @param string $ip IP address or CIDR
     * @return bool
     */
    public function remove_blocked_ip($ip) {
        $blocked_ips = get_option('wpsf_blocked_ips', array());
        $key = array_search($ip, $blocked_ips);

        if ($key !== false) {
            unset($blocked_ips[$key]);
            return update_option('wpsf_blocked_ips', array_values($blocked_ips));
        }

        return false;
    }

    /**
     * Add IP to whitelist
     *
     * @param string $ip IP address or CIDR
     * @return bool
     */
    public function add_allowed_ip($ip) {
        if (!$this->validate_ip($ip)) {
            return false;
        }

        $allowed_ips = get_option('wpsf_allowed_ips', array());

        if (!in_array($ip, $allowed_ips)) {
            $allowed_ips[] = $ip;
            return update_option('wpsf_allowed_ips', $allowed_ips);
        }

        return true;
    }

    /**
     * Remove IP from whitelist
     *
     * @param string $ip IP address or CIDR
     * @return bool
     */
    public function remove_allowed_ip($ip) {
        $allowed_ips = get_option('wpsf_allowed_ips', array());
        $key = array_search($ip, $allowed_ips);

        if ($key !== false) {
            unset($allowed_ips[$key]);
            return update_option('wpsf_allowed_ips', array_values($allowed_ips));
        }

        return false;
    }
}
