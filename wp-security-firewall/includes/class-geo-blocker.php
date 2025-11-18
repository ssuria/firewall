<?php
/**
 * Geo Blocker Class
 *
 * Handles geographic IP blocking using various GeoIP services
 *
 * @package WP_Security_Firewall
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WPSF_Geo_Blocker {

    /**
     * Logger instance
     *
     * @var WPSF_Logger
     */
    private $logger;

    /**
     * Cache expiration time (12 hours)
     *
     * @var int
     */
    private $cache_expiration = 43200;

    /**
     * Constructor
     *
     * @param WPSF_Logger $logger Logger instance
     */
    public function __construct($logger) {
        $this->logger = $logger;
    }

    /**
     * Check if IP should be blocked based on country
     *
     * @param string $ip_address IP address to check
     * @return bool True if should be blocked
     */
    public function should_block_ip($ip_address) {
        if (!get_option('wpsf_enable_geo_blocking', '0')) {
            return false;
        }

        $country_data = $this->get_country_from_ip($ip_address);

        if (!$country_data || empty($country_data['country_code'])) {
            return false;
        }

        $blocked_countries = get_option('wpsf_blocked_countries', array());
        $country_mode = get_option('wpsf_country_mode', 'blacklist');

        $country_code = $country_data['country_code'];

        // Blacklist mode: block if country is in the list
        if ($country_mode === 'blacklist') {
            return in_array($country_code, $blocked_countries);
        }

        // Whitelist mode: block if country is NOT in the list
        return !in_array($country_code, $blocked_countries);
    }

    /**
     * Get country information from IP address
     *
     * @param string $ip_address IP address
     * @return array|false Country data or false on failure
     */
    public function get_country_from_ip($ip_address) {
        // Check cache first
        $cache_key = 'wpsf_geo_' . md5($ip_address);
        $cached_data = get_transient($cache_key);

        if ($cached_data !== false) {
            return $cached_data;
        }

        $service = get_option('wpsf_geoip_service', 'ip-api');
        $country_data = false;

        switch ($service) {
            case 'ip-api':
                $country_data = $this->get_from_ip_api($ip_address);
                break;

            case 'ipapi':
                $country_data = $this->get_from_ipapi($ip_address);
                break;

            case 'maxmind':
                $country_data = $this->get_from_maxmind($ip_address);
                break;
        }

        // Cache the result
        if ($country_data) {
            set_transient($cache_key, $country_data, $this->cache_expiration);
        }

        return $country_data;
    }

    /**
     * Get country from ip-api.com (free, no API key required)
     *
     * @param string $ip_address IP address
     * @return array|false
     */
    private function get_from_ip_api($ip_address) {
        $url = "http://ip-api.com/json/{$ip_address}?fields=status,country,countryCode";

        $response = wp_remote_get($url, array(
            'timeout' => 5,
            'sslverify' => false
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || $data['status'] !== 'success') {
            return false;
        }

        return array(
            'country_code' => $data['countryCode'],
            'country_name' => $data['country']
        );
    }

    /**
     * Get country from ipapi.co (free tier available)
     *
     * @param string $ip_address IP address
     * @return array|false
     */
    private function get_from_ipapi($ip_address) {
        $url = "https://ipapi.co/{$ip_address}/json/";

        $response = wp_remote_get($url, array(
            'timeout' => 5,
            'headers' => array(
                'User-Agent' => 'WP-Security-Firewall/1.0'
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            return false;
        }

        return array(
            'country_code' => $data['country_code'],
            'country_name' => $data['country_name']
        );
    }

    /**
     * Get country from MaxMind GeoLite2 (requires API key)
     *
     * @param string $ip_address IP address
     * @return array|false
     */
    private function get_from_maxmind($ip_address) {
        $license_key = get_option('wpsf_maxmind_license_key', '');

        if (empty($license_key)) {
            return false;
        }

        // Note: This is a simplified example. For production use, consider using
        // the MaxMind PHP library or their web service API
        $url = "https://geoip.maxmind.com/geoip/v2.1/country/{$ip_address}";

        $response = wp_remote_get($url, array(
            'timeout' => 5,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($license_key . ':')
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || !isset($data['country'])) {
            return false;
        }

        return array(
            'country_code' => $data['country']['iso_code'],
            'country_name' => $data['country']['names']['en']
        );
    }

    /**
     * Get list of all countries
     *
     * @return array Array of country codes and names
     */
    public function get_countries_list() {
        return array(
            'AF' => 'Afghanistan',
            'AL' => 'Albania',
            'DZ' => 'Algeria',
            'AD' => 'Andorra',
            'AO' => 'Angola',
            'AR' => 'Argentina',
            'AM' => 'Armenia',
            'AU' => 'Australia',
            'AT' => 'Austria',
            'AZ' => 'Azerbaijan',
            'BS' => 'Bahamas',
            'BH' => 'Bahrain',
            'BD' => 'Bangladesh',
            'BB' => 'Barbados',
            'BY' => 'Belarus',
            'BE' => 'Belgium',
            'BZ' => 'Belize',
            'BJ' => 'Benin',
            'BT' => 'Bhutan',
            'BO' => 'Bolivia',
            'BA' => 'Bosnia and Herzegovina',
            'BW' => 'Botswana',
            'BR' => 'Brazil',
            'BN' => 'Brunei',
            'BG' => 'Bulgaria',
            'BF' => 'Burkina Faso',
            'BI' => 'Burundi',
            'KH' => 'Cambodia',
            'CM' => 'Cameroon',
            'CA' => 'Canada',
            'CV' => 'Cape Verde',
            'CF' => 'Central African Republic',
            'TD' => 'Chad',
            'CL' => 'Chile',
            'CN' => 'China',
            'CO' => 'Colombia',
            'KM' => 'Comoros',
            'CG' => 'Congo',
            'CD' => 'Congo (Democratic Republic)',
            'CR' => 'Costa Rica',
            'HR' => 'Croatia',
            'CU' => 'Cuba',
            'CY' => 'Cyprus',
            'CZ' => 'Czech Republic',
            'DK' => 'Denmark',
            'DJ' => 'Djibouti',
            'DM' => 'Dominica',
            'DO' => 'Dominican Republic',
            'EC' => 'Ecuador',
            'EG' => 'Egypt',
            'SV' => 'El Salvador',
            'GQ' => 'Equatorial Guinea',
            'ER' => 'Eritrea',
            'EE' => 'Estonia',
            'ET' => 'Ethiopia',
            'FJ' => 'Fiji',
            'FI' => 'Finland',
            'FR' => 'France',
            'GA' => 'Gabon',
            'GM' => 'Gambia',
            'GE' => 'Georgia',
            'DE' => 'Germany',
            'GH' => 'Ghana',
            'GR' => 'Greece',
            'GD' => 'Grenada',
            'GT' => 'Guatemala',
            'GN' => 'Guinea',
            'GW' => 'Guinea-Bissau',
            'GY' => 'Guyana',
            'HT' => 'Haiti',
            'HN' => 'Honduras',
            'HU' => 'Hungary',
            'IS' => 'Iceland',
            'IN' => 'India',
            'ID' => 'Indonesia',
            'IR' => 'Iran',
            'IQ' => 'Iraq',
            'IE' => 'Ireland',
            'IL' => 'Israel',
            'IT' => 'Italy',
            'JM' => 'Jamaica',
            'JP' => 'Japan',
            'JO' => 'Jordan',
            'KZ' => 'Kazakhstan',
            'KE' => 'Kenya',
            'KI' => 'Kiribati',
            'KP' => 'Korea (North)',
            'KR' => 'Korea (South)',
            'KW' => 'Kuwait',
            'KG' => 'Kyrgyzstan',
            'LA' => 'Laos',
            'LV' => 'Latvia',
            'LB' => 'Lebanon',
            'LS' => 'Lesotho',
            'LR' => 'Liberia',
            'LY' => 'Libya',
            'LI' => 'Liechtenstein',
            'LT' => 'Lithuania',
            'LU' => 'Luxembourg',
            'MK' => 'Macedonia',
            'MG' => 'Madagascar',
            'MW' => 'Malawi',
            'MY' => 'Malaysia',
            'MV' => 'Maldives',
            'ML' => 'Mali',
            'MT' => 'Malta',
            'MH' => 'Marshall Islands',
            'MR' => 'Mauritania',
            'MU' => 'Mauritius',
            'MX' => 'Mexico',
            'FM' => 'Micronesia',
            'MD' => 'Moldova',
            'MC' => 'Monaco',
            'MN' => 'Mongolia',
            'ME' => 'Montenegro',
            'MA' => 'Morocco',
            'MZ' => 'Mozambique',
            'MM' => 'Myanmar',
            'NA' => 'Namibia',
            'NR' => 'Nauru',
            'NP' => 'Nepal',
            'NL' => 'Netherlands',
            'NZ' => 'New Zealand',
            'NI' => 'Nicaragua',
            'NE' => 'Niger',
            'NG' => 'Nigeria',
            'NO' => 'Norway',
            'OM' => 'Oman',
            'PK' => 'Pakistan',
            'PW' => 'Palau',
            'PA' => 'Panama',
            'PG' => 'Papua New Guinea',
            'PY' => 'Paraguay',
            'PE' => 'Peru',
            'PH' => 'Philippines',
            'PL' => 'Poland',
            'PT' => 'Portugal',
            'QA' => 'Qatar',
            'RO' => 'Romania',
            'RU' => 'Russia',
            'RW' => 'Rwanda',
            'KN' => 'Saint Kitts and Nevis',
            'LC' => 'Saint Lucia',
            'VC' => 'Saint Vincent and the Grenadines',
            'WS' => 'Samoa',
            'SM' => 'San Marino',
            'ST' => 'Sao Tome and Principe',
            'SA' => 'Saudi Arabia',
            'SN' => 'Senegal',
            'RS' => 'Serbia',
            'SC' => 'Seychelles',
            'SL' => 'Sierra Leone',
            'SG' => 'Singapore',
            'SK' => 'Slovakia',
            'SI' => 'Slovenia',
            'SB' => 'Solomon Islands',
            'SO' => 'Somalia',
            'ZA' => 'South Africa',
            'SS' => 'South Sudan',
            'ES' => 'Spain',
            'LK' => 'Sri Lanka',
            'SD' => 'Sudan',
            'SR' => 'Suriname',
            'SZ' => 'Swaziland',
            'SE' => 'Sweden',
            'CH' => 'Switzerland',
            'SY' => 'Syria',
            'TW' => 'Taiwan',
            'TJ' => 'Tajikistan',
            'TZ' => 'Tanzania',
            'TH' => 'Thailand',
            'TL' => 'Timor-Leste',
            'TG' => 'Togo',
            'TO' => 'Tonga',
            'TT' => 'Trinidad and Tobago',
            'TN' => 'Tunisia',
            'TR' => 'Turkey',
            'TM' => 'Turkmenistan',
            'TV' => 'Tuvalu',
            'UG' => 'Uganda',
            'UA' => 'Ukraine',
            'AE' => 'United Arab Emirates',
            'GB' => 'United Kingdom',
            'US' => 'United States',
            'UY' => 'Uruguay',
            'UZ' => 'Uzbekistan',
            'VU' => 'Vanuatu',
            'VA' => 'Vatican City',
            'VE' => 'Venezuela',
            'VN' => 'Vietnam',
            'YE' => 'Yemen',
            'ZM' => 'Zambia',
            'ZW' => 'Zimbabwe'
        );
    }

    /**
     * Test IP address and return country info
     *
     * @param string $ip_address IP address to test
     * @return array|false
     */
    public function test_ip($ip_address) {
        return $this->get_country_from_ip($ip_address);
    }

    /**
     * Clear geo cache
     */
    public function clear_cache() {
        global $wpdb;

        $wpdb->query(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE '_transient_wpsf_geo_%'
             OR option_name LIKE '_transient_timeout_wpsf_geo_%'"
        );
    }
}
