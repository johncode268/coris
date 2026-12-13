<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function base32Encode(string $raw): string
    {
        $bits = '';
        foreach (str_split($raw) as $character) {
            $bits .= str_pad(decbin(ord($character)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $encoded .= self::ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    public static function base32Decode(string $input): string
    {
        $input = strtoupper(rtrim($input, '='));
        $bits = '';

        foreach (str_split($input) as $character) {
            $position = strpos(self::ALPHABET, $character);
            if ($position === false) {
                return '';
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $result = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $result .= chr(bindec($byte));
            }
        }

        return $result;
    }

    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        if (preg_match('/^[0-9]{6}$/', $code) !== 1) {
            return false;
        }

        $key = self::base32Decode($secret);
        if ($key === '') {
            return false;
        }

        $counter = intdiv($timestamp ?? time(), 30);

        for ($offset = -1; $offset <= 1; $offset++) {
            $message = pack('N2', 0, $counter + $offset);
            $hash = hash_hmac('sha1', $message, $key, true);
            $index = ord($hash[19]) & 0x0F;

            $binary = ((ord($hash[$index]) & 0x7F) << 24)
                | ((ord($hash[$index + 1]) & 0xFF) << 16)
                | ((ord($hash[$index + 2]) & 0xFF) << 8)
                | (ord($hash[$index + 3]) & 0xFF);

            if (hash_equals(str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT), $code)) {
                return true;
            }
        }

        return false;
    }

    public static function provisioningUri(string $secret, string $email, string $issuer = 'CORIS BOURSE'): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            rawurlencode($issuer),
            rawurlencode($email),
            rawurlencode($secret),
            rawurlencode($issuer),
        );
    }

    public static function qrCodeDataUri(string $provisioningUri): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(320, 4),
            new SvgImageBackEnd,
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($provisioningUri);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
