<?php

namespace App\Libraries;

/**
 * Totp
 *
 * Small, dependency-free TOTP (RFC 6238) helper used for the Owner's
 * optional Two-Factor Authentication. Compatible with Google
 * Authenticator / Authy / any standard authenticator app.
 */
class Totp
{
    private const PERIOD = 30;
    private const DIGITS = 6;

    public static function generate_secret(int $length = 20): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // Base32 alphabet
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $secret;
    }

    public static function current_code(string $base32Secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $counter = intdiv($timestamp, self::PERIOD);
        $key = self::base32_decode($base32Secret);
        $binCounter = pack('N*', 0, $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($truncated % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Accepts one period of clock drift in either direction. */
    public static function verify(string $base32Secret, string $code): bool
    {
        for ($drift = -1; $drift <= 1; $drift++) {
            if (hash_equals(self::current_code($base32Secret, time() + ($drift * self::PERIOD)), $code)) {
                return true;
            }
        }

        return false;
    }

    public static function provisioning_uri(string $base32Secret, string $label, string $issuer): string
    {
        $params = http_build_query(['secret' => $base32Secret, 'issuer' => $issuer], '', '&', PHP_QUERY_RFC3986);

        return "otpauth://totp/{$issuer}:{$label}?{$params}";
    }

    private static function base32_decode(string $b32): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $b32 = strtoupper(rtrim($b32, '='));
        $bits = '';

        foreach (str_split($b32) as $char) {
            $pos = strpos($alphabet, $char);

            if ($pos === false) {
                continue;
            }

            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';

        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $bytes .= chr(bindec($byte));
            }
        }

        return $bytes;
    }
}
