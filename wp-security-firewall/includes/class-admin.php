<?php
/**
 * Admin Class
 *
 * Handles admin panel and settings
 *
 * @package WP_Security_Firewall
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WPSF_Admin {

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
     * Firewall instance
     *
     * @var WPSF_Firewall
     */
    private $firewall;

    /**
     * Constructor
     *
     * @param WPSF_Logger $logger Logger instance
     * @param WPSF_Geo_Blocker $geo_blocker Geo Blocker instance
     * @param WPSF_Firewall $firewall Firewall instance
     */
    public function __construct($logger, $geo_blocker, $firewall) {
        $this->logger = $logger;
        $this->geo_blocker = $geo_blocker;
        $this->firewall = $firewall;

        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_wpsf_get_stats', array($this, 'ajax_get_stats'));
        add_action('wp_ajax_wpsf_test_ip', array($this, 'ajax_test_ip'));
        add_action('wp_ajax_wpsf_export_logs', array($this, 'ajax_export_logs'));
        add_action('wp_ajax_wpsf_clear_logs', array($this, 'ajax_clear_logs'));
        add_action('wp_ajax_wpsf_add_ip', array($this, 'ajax_add_ip'));
        add_action('wp_ajax_wpsf_remove_ip', array($this, 'ajax_remove_ip'));
    }

    /**
     * Add admin menu
     */
    public function add_menu() {
        add_menu_page(
            __('WP Security Firewall', 'wp-security-firewall'),
            __('Firewall', 'wp-security-firewall'),
            'manage_options',
            'wp-security-firewall',
            array($this, 'render_dashboard'),
            'dashicons-shield',
            80
        );

        add_submenu_page(
            'wp-security-firewall',
            __('Dashboard', 'wp-security-firewall'),
            __('Dashboard', 'wp-security-firewall'),
            'manage_options',
            'wp-security-firewall',
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            'wp-security-firewall',
            __('Country Blocking', 'wp-security-firewall'),
            __('Country Blocking', 'wp-security-firewall'),
            'manage_options',
            'wpsf-geo-blocking',
            array($this, 'render_geo_blocking')
        );

        add_submenu_page(
            'wp-security-firewall',
            __('IP Blocking', 'wp-security-firewall'),
            __('IP Blocking', 'wp-security-firewall'),
            'manage_options',
            'wpsf-ip-blocking',
            array($this, 'render_ip_blocking')
        );

        add_submenu_page(
            'wp-security-firewall',
            __('Folder Protection', 'wp-security-firewall'),
            __('Folder Protection', 'wp-security-firewall'),
            'manage_options',
            'wpsf-folder-protection',
            array($this, 'render_folder_protection')
        );

        add_submenu_page(
            'wp-security-firewall',
            __('System Info', 'wp-security-firewall'),
            __('System Info', 'wp-security-firewall'),
            'manage_options',
            'wpsf-system-info',
            array($this, 'render_system_info')
        );

        add_submenu_page(
            'wp-security-firewall',
            __('Logs', 'wp-security-firewall'),
            __('Logs', 'wp-security-firewall'),
            'manage_options',
            'wpsf-logs',
            array($this, 'render_logs')
        );

        add_submenu_page(
            'wp-security-firewall',
            __('Settings', 'wp-security-firewall'),
            __('Settings', 'wp-security-firewall'),
            'manage_options',
            'wpsf-settings',
            array($this, 'render_settings')
        );
    }

    /**
     * Enqueue admin scripts and styles
     *
     * @param string $hook Current admin page
     */
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'wp-security-firewall') === false && strpos($hook, 'wpsf-') === false) {
            return;
        }

        wp_enqueue_style('wpsf-admin', WPSF_PLUGIN_URL . 'admin/css/admin.css', array(), WPSF_VERSION);
        wp_enqueue_script('wpsf-admin', WPSF_PLUGIN_URL . 'admin/js/admin.js', array('jquery', 'jquery-ui-datepicker'), WPSF_VERSION, true);

        wp_localize_script('wpsf-admin', 'wpsfAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpsf-admin-nonce'),
            'strings' => array(
                'confirmClearLogs' => __('Are you sure you want to clear all logs?', 'wp-security-firewall'),
                'confirmRemoveIP' => __('Are you sure you want to remove this IP?', 'wp-security-firewall'),
                'invalidIP' => __('Invalid IP address or CIDR notation', 'wp-security-firewall'),
            )
        ));
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('wpsf_settings', 'wpsf_enable_firewall');
        register_setting('wpsf_settings', 'wpsf_enable_geo_blocking');
        register_setting('wpsf_settings', 'wpsf_blocked_countries');
        register_setting('wpsf_settings', 'wpsf_country_mode');
        register_setting('wpsf_settings', 'wpsf_blocked_ips');
        register_setting('wpsf_settings', 'wpsf_allowed_ips');
        register_setting('wpsf_settings', 'wpsf_enable_login_protection');
        register_setting('wpsf_settings', 'wpsf_enable_write_protection');
        register_setting('wpsf_settings', 'wpsf_write_protection_mode');
        register_setting('wpsf_settings', 'wpsf_protected_folders');
        register_setting('wpsf_settings', 'wpsf_auto_block_attempts');
        register_setting('wpsf_settings', 'wpsf_auto_block_enabled');
        register_setting('wpsf_settings', 'wpsf_emergency_mode');
        register_setting('wpsf_settings', 'wpsf_email_notifications');
        register_setting('wpsf_settings', 'wpsf_notification_email');
        register_setting('wpsf_settings', 'wpsf_notification_threshold');
        register_setting('wpsf_settings', 'wpsf_geoip_service');
        register_setting('wpsf_settings', 'wpsf_maxmind_license_key');
    }

    /**
     * Render dashboard page
     */
    public function render_dashboard() {
        include WPSF_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    /**
     * Render geo blocking page
     */
    public function render_geo_blocking() {
        if (isset($_POST['wpsf_save_geo_settings']) && check_admin_referer('wpsf-geo-settings')) {
            $this->save_geo_settings();
        }

        include WPSF_PLUGIN_DIR . 'admin/views/geo-blocking.php';
    }

    /**
     * Render IP blocking page
     */
    public function render_ip_blocking() {
        if (isset($_POST['wpsf_save_ip_settings']) && check_admin_referer('wpsf-ip-settings')) {
            $this->save_ip_settings();
        }

        include WPSF_PLUGIN_DIR . 'admin/views/ip-blocking.php';
    }

    /**
     * Render folder protection page
     */
    public function render_folder_protection() {
        if (isset($_POST['wpsf_save_folder_settings']) && check_admin_referer('wpsf-folder-settings')) {
            $this->save_folder_settings();
        }

        include WPSF_PLUGIN_DIR . 'admin/views/folder-protection.php';
    }

    /**
     * Render system info page
     */
    public function render_system_info() {
        include WPSF_PLUGIN_DIR . 'admin/views/system-info.php';
    }

    /**
     * Render logs page
     */
    public function render_logs() {
        include WPSF_PLUGIN_DIR . 'admin/views/logs.php';
    }

    /**
     * Render settings page
     */
    public function render_settings() {
        if (isset($_POST['wpsf_save_general_settings']) && check_admin_referer('wpsf-general-settings')) {
            $this->save_general_settings();
        }

        include WPSF_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * Save geo blocking settings
     */
    private function save_geo_settings() {
        update_option('wpsf_enable_geo_blocking', isset($_POST['enable_geo_blocking']) ? '1' : '0');
        update_option('wpsf_country_mode', sanitize_text_field($_POST['country_mode']));
        update_option('wpsf_blocked_countries', isset($_POST['blocked_countries']) ? array_map('sanitize_text_field', $_POST['blocked_countries']) : array());
        update_option('wpsf_geoip_service', sanitize_text_field($_POST['geoip_service']));
        update_option('wpsf_maxmind_license_key', sanitize_text_field($_POST['maxmind_license_key']));

        add_settings_error('wpsf_messages', 'wpsf_message', __('Settings saved successfully.', 'wp-security-firewall'), 'updated');
    }

    /**
     * Save IP blocking settings
     */
    private function save_ip_settings() {
        update_option('wpsf_enable_login_protection', isset($_POST['enable_login_protection']) ? '1' : '0');

        // Save blocked IPs
        if (isset($_POST['blocked_ips'])) {
            $blocked_ips = explode("\n", $_POST['blocked_ips']);
            $blocked_ips = array_map('trim', $blocked_ips);
            $blocked_ips = array_filter($blocked_ips);
            update_option('wpsf_blocked_ips', $blocked_ips);
        }

        // Save allowed IPs
        if (isset($_POST['allowed_ips'])) {
            $allowed_ips = explode("\n", $_POST['allowed_ips']);
            $allowed_ips = array_map('trim', $allowed_ips);
            $allowed_ips = array_filter($allowed_ips);
            update_option('wpsf_allowed_ips', $allowed_ips);
        }

        add_settings_error('wpsf_messages', 'wpsf_message', __('Settings saved successfully.', 'wp-security-firewall'), 'updated');
    }

    /**
     * Save folder protection settings
     */
    private function save_folder_settings() {
        update_option('wpsf_enable_write_protection', isset($_POST['enable_write_protection']) ? '1' : '0');
        update_option('wpsf_write_protection_mode', sanitize_text_field($_POST['write_protection_mode']));

        $folders = array();
        if (isset($_POST['folders'])) {
            foreach ($_POST['folders'] as $folder) {
                $folders[] = sanitize_text_field($folder);
            }
        }

        // Add custom folder if provided
        if (!empty($_POST['custom_folder'])) {
            $folders[] = sanitize_text_field($_POST['custom_folder']);
        }

        update_option('wpsf_protected_folders', $folders);

        add_settings_error('wpsf_messages', 'wpsf_message', __('Settings saved successfully.', 'wp-security-firewall'), 'updated');
    }

    /**
     * Save general settings
     */
    private function save_general_settings() {
        update_option('wpsf_enable_firewall', isset($_POST['enable_firewall']) ? '1' : '0');
        update_option('wpsf_auto_block_enabled', isset($_POST['auto_block_enabled']) ? '1' : '0');
        update_option('wpsf_auto_block_attempts', intval($_POST['auto_block_attempts']));
        update_option('wpsf_emergency_mode', isset($_POST['emergency_mode']) ? '1' : '0');
        update_option('wpsf_email_notifications', isset($_POST['email_notifications']) ? '1' : '0');
        update_option('wpsf_notification_email', sanitize_email($_POST['notification_email']));
        update_option('wpsf_notification_threshold', intval($_POST['notification_threshold']));

        add_settings_error('wpsf_messages', 'wpsf_message', __('Settings saved successfully.', 'wp-security-firewall'), 'updated');
    }

    /**
     * AJAX: Get statistics
     */
    public function ajax_get_stats() {
        check_ajax_referer('wpsf-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'all';
        $stats = $this->logger->get_statistics($period);

        wp_send_json_success($stats);
    }

    /**
     * AJAX: Test IP address
     */
    public function ajax_test_ip() {
        check_ajax_referer('wpsf-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $ip = sanitize_text_field($_POST['ip']);

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            wp_send_json_error(__('Invalid IP address', 'wp-security-firewall'));
        }

        $result = $this->geo_blocker->test_ip($ip);

        if ($result) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error(__('Could not determine country for this IP', 'wp-security-firewall'));
        }
    }

    /**
     * AJAX: Export logs
     */
    public function ajax_export_logs() {
        check_ajax_referer('wpsf-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $args = array(
            'ip_address' => isset($_POST['ip_address']) ? sanitize_text_field($_POST['ip_address']) : '',
            'country_code' => isset($_POST['country_code']) ? sanitize_text_field($_POST['country_code']) : '',
            'block_type' => isset($_POST['block_type']) ? sanitize_text_field($_POST['block_type']) : '',
            'date_from' => isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '',
            'date_to' => isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '',
        );

        $csv = $this->logger->export_to_csv($args);

        wp_send_json_success(array('csv' => $csv));
    }

    /**
     * AJAX: Clear logs
     */
    public function ajax_clear_logs() {
        check_ajax_referer('wpsf-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $days = isset($_POST['days']) ? intval($_POST['days']) : 0;
        $count = $this->logger->clear_logs($days);

        wp_send_json_success(array('count' => $count));
    }

    /**
     * AJAX: Add IP to list
     */
    public function ajax_add_ip() {
        check_ajax_referer('wpsf-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $ip = sanitize_text_field($_POST['ip']);
        $list = sanitize_text_field($_POST['list']); // 'blocked' or 'allowed'

        if (!$this->firewall->validate_ip($ip)) {
            wp_send_json_error(__('Invalid IP address or CIDR notation', 'wp-security-firewall'));
        }

        if ($list === 'blocked') {
            $result = $this->firewall->add_blocked_ip($ip);
        } else {
            $result = $this->firewall->add_allowed_ip($ip);
        }

        if ($result) {
            wp_send_json_success();
        } else {
            wp_send_json_error(__('Failed to add IP', 'wp-security-firewall'));
        }
    }

    /**
     * AJAX: Remove IP from list
     */
    public function ajax_remove_ip() {
        check_ajax_referer('wpsf-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $ip = sanitize_text_field($_POST['ip']);
        $list = sanitize_text_field($_POST['list']);

        if ($list === 'blocked') {
            $result = $this->firewall->remove_blocked_ip($ip);
        } else {
            $result = $this->firewall->remove_allowed_ip($ip);
        }

        if ($result) {
            wp_send_json_success();
        } else {
            wp_send_json_error(__('Failed to remove IP', 'wp-security-firewall'));
        }
    }

    /**
     * Get system information
     *
     * @return array
     */
    public function get_system_info() {
        global $wpdb;

        return array(
            'wordpress_version' => get_bloginfo('version'),
            'php_version' => phpversion(),
            'mysql_version' => $wpdb->db_version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'max_upload_size' => size_format(wp_max_upload_size()),
            'memory_limit' => ini_get('memory_limit'),
            'time_limit' => ini_get('max_execution_time'),
            'current_ip' => $this->get_current_ip(),
        );
    }

    /**
     * Get current user IP
     *
     * @return string
     */
    private function get_current_ip() {
        return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }
}
