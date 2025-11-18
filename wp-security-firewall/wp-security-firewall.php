<?php
/**
 * Plugin Name: WP Security Firewall
 * Plugin URI: https://example.com/wp-security-firewall
 * Description: Advanced firewall plugin for WordPress with geo-blocking, IP filtering, and write protection
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-security-firewall
 * Domain Path: /languages
 * Network: true
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WPSF_VERSION', '1.0.0');
define('WPSF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPSF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPSF_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main WP Security Firewall Class
 *
 * @since 1.0.0
 */
final class WP_Security_Firewall {

    /**
     * Single instance of the class
     *
     * @var WP_Security_Firewall
     */
    private static $instance = null;

    /**
     * Firewall instance
     *
     * @var WPSF_Firewall
     */
    public $firewall;

    /**
     * Geo Blocker instance
     *
     * @var WPSF_Geo_Blocker
     */
    public $geo_blocker;

    /**
     * Logger instance
     *
     * @var WPSF_Logger
     */
    public $logger;

    /**
     * Admin instance
     *
     * @var WPSF_Admin
     */
    public $admin;

    /**
     * Get single instance
     *
     * @return WP_Security_Firewall
     */
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->includes();
        $this->init_classes();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Plugin activation/deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Load text domain for translations
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Early init for firewall (must run before WordPress loads)
        add_action('plugins_loaded', array($this, 'early_init'), 1);
    }

    /**
     * Include required files
     */
    private function includes() {
        // Core classes
        require_once WPSF_PLUGIN_DIR . 'includes/class-logger.php';
        require_once WPSF_PLUGIN_DIR . 'includes/class-geo-blocker.php';
        require_once WPSF_PLUGIN_DIR . 'includes/class-firewall.php';

        // Admin classes
        if (is_admin()) {
            require_once WPSF_PLUGIN_DIR . 'includes/class-admin.php';
        }
    }

    /**
     * Initialize classes
     */
    private function init_classes() {
        $this->logger = new WPSF_Logger();
        $this->geo_blocker = new WPSF_Geo_Blocker($this->logger);
        $this->firewall = new WPSF_Firewall($this->logger, $this->geo_blocker);

        if (is_admin()) {
            $this->admin = new WPSF_Admin($this->logger, $this->geo_blocker, $this->firewall);
        }
    }

    /**
     * Early initialization for firewall
     */
    public function early_init() {
        // Start the firewall protection
        if ($this->firewall) {
            $this->firewall->init();
        }
    }

    /**
     * Load text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'wp-security-firewall',
            false,
            dirname(WPSF_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Plugin activation
     */
    public function activate() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'wpsf_logs';

        // Create logs table
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            ip_address varchar(45) NOT NULL,
            country_code varchar(2) DEFAULT NULL,
            country_name varchar(100) DEFAULT NULL,
            blocked_url text NOT NULL,
            block_type varchar(50) NOT NULL,
            user_agent text DEFAULT NULL,
            timestamp datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY ip_address (ip_address),
            KEY country_code (country_code),
            KEY block_type (block_type),
            KEY timestamp (timestamp)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Set default options
        $default_options = array(
            'wpsf_enable_firewall' => '1',
            'wpsf_enable_geo_blocking' => '0',
            'wpsf_blocked_countries' => array(),
            'wpsf_country_mode' => 'blacklist', // blacklist or whitelist
            'wpsf_blocked_ips' => array(),
            'wpsf_allowed_ips' => array(),
            'wpsf_enable_login_protection' => '1',
            'wpsf_enable_write_protection' => '1',
            'wpsf_write_protection_mode' => 'active', // active or monitoring
            'wpsf_protected_folders' => array(
                'wp-content/uploads',
                'wp-content/themes',
                'wp-content/plugins'
            ),
            'wpsf_auto_block_attempts' => '5',
            'wpsf_auto_block_enabled' => '0',
            'wpsf_emergency_mode' => '0',
            'wpsf_email_notifications' => '0',
            'wpsf_notification_email' => get_option('admin_email'),
            'wpsf_notification_threshold' => '10',
            'wpsf_geoip_service' => 'ip-api', // ip-api, ipapi, or maxmind
            'wpsf_maxmind_license_key' => '',
        );

        foreach ($default_options as $option => $value) {
            if (get_option($option) === false) {
                add_option($option, $value);
            }
        }

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Get option with default value
     *
     * @param string $option Option name
     * @param mixed $default Default value
     * @return mixed
     */
    public function get_option($option, $default = false) {
        return get_option($option, $default);
    }
}

/**
 * Get main instance of WP Security Firewall
 *
 * @return WP_Security_Firewall
 */
function WPSF() {
    return WP_Security_Firewall::instance();
}

// Initialize the plugin
WPSF();
