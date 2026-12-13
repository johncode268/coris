<?php

namespace App\Support;

use RuntimeException;

/**
 * Compatibilité cryptographique avec l'application PHP historique.
 *
 * - Documents KYC : AES-256-GCM, format base64(IV 12 octets | TAG 16 octets | texte chiffré)
 * - Coordonnées de retrait : clé dérivée par HKDF-SHA256 puis AES-256-GCM
 *
 * Cette classe ne remplace pas Crypt de Laravel : elle conserve le format
 * historique pour que les données existantes restent lisibles après migration.
 */
class Crypto
{
    public static function key(): string
    {
        $configured = (string) config('coris.app_key', '');

        if (preg_match('/^[a-f0-9]{64}$/i', $configured) === 1) {
            return hex2bin($configured);
        }

        if (app()->environment('production')) {
            throw new RuntimeException('CORIS_APP_KEY doit être une clé hexadécimale de 64 caractères.');
        }

        $fallback = (string) config('app.key', '');
        if (str_starts_with($fallback, 'base64:')) {
            $fallback = base64_decode(substr($fallback, 7), true) ?: '';
        }

        if ($fallback === '') {
            throw new RuntimeException('Aucune clé cryptographique CORIS_APP_KEY ou APP_KEY disponible.');
        }

        return hash('sha256', $fallback, true);
    }

    public static function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Le chiffrement a échoué.');
        }

        return base64_encode($iv.$tag.$ciphertext);
    }

    public static function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);

        if (! is_string($raw) || strlen($raw) < 29) {
            throw new RuntimeException('La donnée chiffrée est invalide.');
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plaintext = openssl_decrypt(
            $ciphertext, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('La donnée chiffrée ne peut pas être ouverte.');
        }

        return $plaintext;
    }

    public static function withdrawalKey(string $usage = 'encrypt'): string
    {
        $master = self::key();

        return hash_hkdf(
            'sha256',
            $master,
            32,
            'withdrawal-destination-aes-gcm-v1',
            'coris-withdrawal-request-v1',
        );
    }

    public static function encryptWithdrawalDestination(string $value): string
    {
        if ($value === '' || strlen($value) > 256) {
            throw new RuntimeException('La destination de retrait est invalide.');
        }

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $value, 'aes-256-gcm', self::withdrawalKey(), OPENSSL_RAW_DATA, $iv, $tag, '', 16
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Le chiffrement de la destination a échoué.');
        }

        return base64_encode($iv.$tag.$ciphertext);
    }

    public static function decryptWithdrawalDestination(string $encoded): string
    {
        $raw = base64_decode($encoded, true);

        if (! is_string($raw) || strlen($raw) < 29 || strlen($raw) > 4096) {
            throw new RuntimeException('La destination chiffrée est invalide.');
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plaintext = openssl_decrypt(
            $ciphertext, 'aes-256-gcm', self::withdrawalKey('decrypt'), OPENSSL_RAW_DATA, $iv, $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('La destination chiffrée ne peut pas être ouverte.');
        }

        return $plaintext;
    }

    public static function withdrawalFingerprint(string $userId, int $amountXof, string $operator, string $phone): string
    {
        $key = hash_hkdf(
            'sha256',
            self::key(),
            32,
            'idempotency-fingerprint',
            'coris-withdrawal-request-v1',
        );

        return hash_hmac('sha256', json_encode([
            (string) $userId,
            $amountXof,
            'CM',
            'XAF',
            $operator,
            $phone,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $key);
    }

    public static function hmac(string $value): string
    {
        return hash_hmac('sha256', $value, self::key());
    }
}
