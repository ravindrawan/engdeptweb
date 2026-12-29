<?php
if (!defined('NWP_SECURE_BOOT')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Pure-PHP RFC 6238 TOTP & Backup Code Helpers (zero external dependencies)
 */

function nwp_totp_base32_alphabet() {
    return 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
}

function nwp_totp_generate_secret($length = 32) {
    $alphabet = nwp_totp_base32_alphabet();
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $alphabet[random_int(0, 31)];
    }
    return $secret;
}

function nwp_totp_base32_decode($secret) {
    $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', (string)$secret));
    if ($secret === '') {
        return '';
    }
    $alphabet = nwp_totp_base32_alphabet();
    $bits = '';
    $len = strlen($secret);
    for ($i = 0; $i < $len; $i++) {
        $val = strpos($alphabet, $secret[$i]);
        if ($val === false) {
            return '';
        }
        $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
    }
    $binary = '';
    $bitLen = strlen($bits);
    for ($i = 0; $i + 8 <= $bitLen; $i += 8) {
        $binary .= chr(bindec(substr($bits, $i, 8)));
    }
    return $binary;
}

function nwp_totp_get_code($secret, $timeSlice = null) {
    if ($timeSlice === null) {
        $timeSlice = (int)floor(time() / 30);
    }
    $secretKey = nwp_totp_base32_decode($secret);
    if ($secretKey === '') {
        return '';
    }
    $time = chr(0) . chr(0) . chr(0) . chr(0) . pack('N*', $timeSlice);
    $hm = hash_hmac('sha1', $time, $secretKey, true);
    $offset = ord(substr($hm, -1)) & 0x0F;
    $hashPart = substr($hm, $offset, 4);
    $value = unpack('N', $hashPart);
    $value = $value[1] & 0x7FFFFFFF;
    $modulo = 1000000;
    return str_pad((string)($value % $modulo), 6, '0', STR_PAD_LEFT);
}

/**
 * Verifies a 6-digit TOTP code across [-window, +window] 30s slices.
 * Returns the matched integer timeSlice on success (for replay prevention), or false on failure.
 */
function nwp_totp_verify($secret, $code, $window = 1) {
    $cleanCode = preg_replace('/\s+/', '', (string)$code);
    if (!preg_match('/^\d{6}$/', $cleanCode)) {
        return false;
    }
    $currentSlice = (int)floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        $slice = $currentSlice + $i;
        $calc = nwp_totp_get_code($secret, $slice);
        if ($calc !== '' && hash_equals($calc, $cleanCode)) {
            return $slice;
        }
    }
    return false;
}

function nwp_totp_get_uri($secret, $username, $issuer = NWP_TOTP_ISSUER) {
    $label = rawurlencode($issuer . ':' . $username);
    return 'otpauth://totp/' . $label
        . '?secret=' . rawurlencode($secret)
        . '&issuer=' . rawurlencode($issuer)
        . '&algorithm=SHA1&digits=6&period=30';
}

/**
 * Generates 8 one-time recovery codes formatted XXXX-XXXX and their password hashes.
 */
function nwp_generate_backup_codes($count = 8) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($chars) - 1;
    $plain = [];
    $hashes = [];
    for ($i = 0; $i < $count; $i++) {
        $part1 = '';
        $part2 = '';
        for ($j = 0; $j < 4; $j++) {
            $part1 .= $chars[random_int(0, $max)];
            $part2 .= $chars[random_int(0, $max)];
        }
        $code = $part1 . '-' . $part2;
        $plain[] = $code;
        $hashes[] = nwp_hash_password($code);
    }
    return ['plain' => $plain, 'hashes' => $hashes];
}
