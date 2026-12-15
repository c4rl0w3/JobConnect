<?php
/**
 * Crypto
 * ------
 * Encrypts/decrypts the handful of columns that hold sensitive personal
 * data at rest: jobseeker_profiles.pwd_id_number, .address, .phone (see
 * migrations/2026_09_08_encrypt_sensitive_fields.sql). Uses AES-256-GCM
 * (authenticated encryption — tampering with a stored value is detected,
 * not silently accepted) with a key kept in config/encryption.php.
 *
 * Every encrypted value is stored as: "ENC1:" + base64(iv . tag . ciphertext)
 * The "ENC1:" prefix is what lets decrypt() tell an already-encrypted value
 * apart from old plaintext data that hasn't been migrated yet (see
 * migrate_encrypt_existing_data.php) — same "detect and degrade gracefully"
 * pattern the rest of this codebase already uses for schema changes
 * (db_column_exists()). A value without the prefix is assumed to be
 * legacy plaintext and is returned unchanged instead of failing.
 *
 * blindIndex() produces a deterministic HMAC-SHA256 of a normalized value
 * (lowercased, trimmed) so a jobseeker_profiles row can still be looked up
 * by PWD ID number (see auth/forgot_password.php's "Recover with PWD ID"
 * option) even though pwd_id_number itself is encrypted with a random IV
 * every time and can't be searched with a plain SQL WHERE. The blind index
 * never reveals the PWD ID number itself — it only lets the database
 * confirm "this hash matches a row", the same way a password hash confirms
 * a password without storing it.
 */
class Crypto
{
    private const PREFIX = 'ENC1:';
    private const CIPHER = 'aes-256-gcm';

    private static function encryptionKey(): string
    {
        if (!defined('ENCRYPTION_KEY_BASE64')) {
            throw new RuntimeException('ENCRYPTION_KEY_BASE64 is not defined — has config/encryption.php been included?');
        }
        $key = base64_decode(ENCRYPTION_KEY_BASE64, true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('ENCRYPTION_KEY_BASE64 in config/encryption.php is not a valid 32-byte base64 key.');
        }
        return $key;
    }

    private static function hashKey(): string
    {
        if (!defined('HASH_KEY_BASE64')) {
            throw new RuntimeException('HASH_KEY_BASE64 is not defined — has config/encryption.php been included?');
        }
        $key = base64_decode(HASH_KEY_BASE64, true);
        if ($key === false || strlen($key) === 0) {
            throw new RuntimeException('HASH_KEY_BASE64 in config/encryption.php is not valid base64.');
        }
        return $key;
    }

    /**
     * Encrypts a value for storage. Null/empty pass through unchanged so
     * optional fields (e.g. a job seeker who left phone blank) don't turn
     * into a chunk of ciphertext of an empty string.
     */
    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return $plaintext;
        }
        // Already encrypted (e.g. a value round-tripped through a form that
        // didn't change it) — never double-encrypt.
        if (str_starts_with($plaintext, self::PREFIX)) {
            return $plaintext;
        }
        $iv = random_bytes(12); // 96-bit nonce, standard for GCM
        $tag = '';
        $cipher = openssl_encrypt($plaintext, self::CIPHER, self::encryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            error_log('Crypto::encrypt failed — openssl_encrypt returned false');
            throw new RuntimeException('Encryption failed.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    /**
     * Decrypts a value read from the database. Values without the ENC1:
     * prefix are assumed to be plaintext left over from before
     * migrate_encrypt_existing_data.php was run, and are returned as-is —
     * every page that displays these fields keeps working during the
     * (brief) window between deploying this code and running that script.
     */
    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }
        if (!str_starts_with($stored, self::PREFIX)) {
            return $stored; // legacy plaintext, not yet migrated
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 12 + 16) {
            error_log('Crypto::decrypt: stored value has the ENC1: prefix but is malformed — returning it unmodified');
            return $stored;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plaintext = openssl_decrypt($cipher, self::CIPHER, self::encryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            // Either the wrong key or the ciphertext/tag was tampered with.
            // Fail loudly in the log, but don't crash the page over one bad
            // field — show a clearly-marked placeholder instead of silently
            // displaying garbage or the raw ciphertext.
            error_log('Crypto::decrypt: authentication failed (wrong key, or data tampered with/corrupted)');
            return '[unreadable — decryption failed]';
        }
        return $plaintext;
    }

    /**
     * Deterministic lookup hash for an otherwise-encrypted value. Normalizes
     * case/whitespace first so "1234-5678" and "1234-5678 " hash the same.
     */
    public static function blindIndex(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $normalized = mb_strtolower(trim($value));
        return hash_hmac('sha256', $normalized, self::hashKey());
    }
}
