# WP Security Firewall

Advanced firewall plugin for WordPress with geographic blocking, IP filtering, and write protection.

## Features

### 1. Geographic Blocking (GeoIP)
- Block or allow access based on visitor's country
- Support for multiple GeoIP services:
  - IP-API.com (free, no API key required)
  - IPapi.co (free tier available)
  - MaxMind GeoLite2 (requires API key)
- Blacklist mode: Block selected countries
- Whitelist mode: Allow only selected countries
- Built-in IP testing tool
- Automatic caching for improved performance

### 2. IP Address Blocking
- Blacklist specific IP addresses
- Whitelist trusted IP addresses (bypass all rules)
- Support for CIDR notation (e.g., 192.168.1.0/24)
- Import/Export IP lists
- Auto-block IPs after multiple failed attempts
- Protection for wp-login.php and frontend login forms

### 3. Write Protection
- Block unauthorized POST/PUT/DELETE requests to critical folders
- Protect default WordPress folders:
  - wp-content/uploads
  - wp-content/themes
  - wp-content/plugins
- Add custom folders to protect
- Two modes:
  - **Monitoring**: Log attempts only
  - **Active**: Block and log attempts
- Logged-in users are not affected

### 4. Advanced Security Features
- **Emergency Mode**: Block all access except whitelisted IPs
- **Auto-Block**: Automatically blacklist IPs after X failed attempts
- **Email Notifications**: Get alerts when threshold is reached
- **Comprehensive Logging**: Track all blocked attempts with detailed information

### 5. Dashboard & Analytics
- Real-time statistics and charts
- Top blocked countries
- Top blocked IP addresses
- Blocks by type (geo, IP, write protection)
- Time-series graphs (last 7 days)

### 6. System Information
- WordPress version
- PHP and MySQL versions
- Installed plugins with versions
- Active theme information
- Export plugin list to CSV

### 7. Log Management
- Detailed logs with:
  - IP address
  - Country (with GeoIP lookup)
  - Block type
  - Blocked URL
  - User agent
  - Timestamp
- Advanced filtering:
  - By IP address
  - By country
  - By block type
  - By date range
- Export logs to CSV
- Bulk log cleanup

## Installation

1. Upload the `wp-security-firewall` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Configure settings in 'Firewall' menu

## Configuration

### Basic Setup

1. **Enable Firewall**: Go to Firewall → Settings and ensure firewall is enabled
2. **Configure Login Protection**: Firewall → IP Blocking
3. **Set Up Geographic Blocking**: Firewall → Country Blocking
4. **Configure Write Protection**: Firewall → Folder Protection

### Recommended Settings

For optimal security:

1. Enable all protection features
2. Whitelist your own IP address
3. Enable auto-block after 5 attempts
4. Enable email notifications
5. Use active mode for write protection
6. Review logs regularly

### Emergency Mode

**WARNING**: Only use emergency mode if your site is under attack!

Emergency mode blocks ALL access except whitelisted IPs. Before enabling:

1. Add your IP to the whitelist (Firewall → IP Blocking)
2. Add any other trusted IPs (backup access, team members, etc.)
3. Enable emergency mode (Firewall → Settings)

To disable emergency mode, simply uncheck the option and save.

## GeoIP Services

### IP-API.com (Default)
- **Free**: Yes (up to 45 requests/minute)
- **API Key**: Not required
- **Best for**: Small to medium sites
- **Limits**: 45 requests/minute

### IPapi.co
- **Free**: Yes (30,000 requests/month)
- **API Key**: Not required
- **Best for**: Medium traffic sites
- **Limits**: 30,000/month free, paid plans available

### MaxMind GeoLite2
- **Free**: Yes (with license key)
- **API Key**: Required (free from maxmind.com)
- **Best for**: High traffic sites
- **Limits**: Based on your MaxMind account

## Multisite Support

This plugin is fully compatible with WordPress multisite networks. Settings can be configured per-site.

## Cache Plugin Compatibility

WP Security Firewall is compatible with popular caching plugins:
- WP Rocket
- W3 Total Cache
- WP Super Cache
- LiteSpeed Cache

The plugin runs early in the WordPress loading process to ensure protection before cache is served.

## REST API

The plugin does not block REST API requests by default. To protect REST API endpoints, you can add them to the protected folders list.

## Performance

- GeoIP lookups are cached for 12 hours
- Minimal database queries
- Early initialization for fast blocking
- No impact on logged-in user experience

## Security Best Practices

1. **Always whitelist your IP** before enabling blocking rules
2. **Test in monitoring mode** before switching to active mode
3. **Keep backups** of your configuration (use export feature)
4. **Review logs regularly** to identify attack patterns
5. **Don't block entire countries** unless absolutely necessary
6. **Use strong passwords** - firewall is not a substitute for good passwords

## Troubleshooting

### Locked Out?

If you accidentally locked yourself out:

1. Access your site via FTP/SFTP
2. Navigate to `/wp-content/plugins/`
3. Rename `wp-security-firewall` folder to `wp-security-firewall-disabled`
4. Access your site and fix the settings
5. Rename the folder back

### Not Blocking?

1. Check if firewall is enabled (Firewall → Settings)
2. Verify your rules are correct
3. Check if the IP is whitelisted
4. Review logs to see if blocks are being recorded

### GeoIP Not Working?

1. Test your GeoIP service in Firewall → Country Blocking
2. Try switching to a different service
3. Check if your server can make outbound HTTP requests
4. For MaxMind, verify your license key is correct

## Support

For issues and feature requests, please contact the plugin author or visit the support forums.

## Privacy

This plugin:
- Stores IP addresses and country information in your database
- Makes API calls to GeoIP services (IP addresses are sent to third parties)
- Does not collect or transmit any personal data to the plugin author

Consult your local privacy laws (GDPR, CCPA, etc.) regarding IP address storage.

## Changelog

### 1.0.0
- Initial release
- Geographic blocking with multiple GeoIP providers
- IP address blacklist/whitelist with CIDR support
- Write protection for critical folders
- Emergency mode
- Auto-block feature
- Email notifications
- Comprehensive logging and analytics
- Export/import functionality

## License

GPL v2 or later

## Credits

Developed by [Your Name]
