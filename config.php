<?php
if (!defined('NWP_SECURE_BOOT')) {
    http_response_code(403);
    exit('Forbidden');
}

// Standalone Admin Portal Routes (never linked from the public site)
define('NWP_ADMIN_LOGIN_PAGE', 'nwp-ctrl-login.php');
define('NWP_ADMIN_PANEL_PAGE', 'nwp-ctrl-panel.php');

// Hardened Session Configuration
define('NWP_SESSION_NAME', 'NWP_ADMIN_SID');
define('NWP_SESSION_IDLE_TIMEOUT', 1800);   // 30 minutes idle timeout
define('NWP_SESSION_MAX_LIFETIME', 28800);  // 8 hours absolute lifetime
define('NWP_SESSION_REGEN_INTERVAL', 900);  // 15 minutes ID rotation

// Brute-Force & Lockout Policy
define('NWP_MAX_LOGIN_ATTEMPTS', 5);
define('NWP_LOCKOUT_SECONDS', 900);         // 15 minutes lockout
define('NWP_FEEDBACK_MAX_PER_WINDOW', 5);   // Max 5 public feedback submissions per 10 min per IP
define('NWP_FEEDBACK_WINDOW_SECONDS', 600);

// Password Policy
define('NWP_PASSWORD_MIN_LEN', 12);

// Optional IP Allowlist for Admin Access (empty array = allow all IPs; add static office IPs e.g. ['203.94.x.x'] to restrict)
define('NWP_ADMIN_IP_ALLOWLIST', []);

// TOTP 2FA Issuer Name
define('NWP_TOTP_ISSUER', 'NWP Engineering Admin');
