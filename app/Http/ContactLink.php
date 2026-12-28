<?php

namespace App\Http;

final class ContactLink
{
    public static function email(?string $value): ?string
    {
        if (! $value || ! filter_var($value, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $value)) {
            return null;
        }

        return 'mailto:'.str_replace('%40', '@', rawurlencode($value));
    }

    public static function whatsapp(?string $value): ?string
    {
        $digits = preg_replace('/[ .()\-]/', '', $value ?? '');
        if (! preg_match('/^\+?[0-9]{9,15}$/D', $digits)) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^\+?([1-9][0-9]{8,14})$/D', $digits, $match)
            ? 'https://wa.me/'.$match[1] : null;
    }
}
