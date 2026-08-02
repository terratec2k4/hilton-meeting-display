<?php

declare(strict_types=1);

namespace HMD\Core\Support;

/**
 * HMDisplay Platform
 *
 * Generates unique tokens for HMDisplay resources.
 */
final class TokenGenerator
{
    /**
     * Generate a token.
     *
     * Example: MTG-7F4K92QX
     */
    public static function generate(
        string $prefix = 'HMD',
        int $length = 8
    ): string {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;

        $token = '';

        for ($i = 0; $i < $length; $i++) {
            $token .= $alphabet[random_int(0, $max)];
        }

        return strtoupper($prefix) . '-' . $token;
    }

    /**
     * Validate a generated token.
     */
    public static function isValid(string $token): bool
    {
        return (bool) preg_match(
            '/^[A-Z]{2,5}-[A-Z2-9]{8}$/',
            strtoupper($token)
        );
    }
}
