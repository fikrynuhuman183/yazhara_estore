<?php

namespace App\Support;

/**
 * Sri Lankan mobile numbers. Customers may type 0771234567, 771234567,
 * 077 123 4567 or +94 77 123 4567; all are stored as +94771234567.
 */
class Phone
{
    /**
     * The number as +947XXXXXXXX, or null if it is not a Sri Lankan mobile number.
     */
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', (string) $input);

        if (! preg_match('/^(?:\+94|0094|94|0)?(7[0-8]\d{7})$/', $digits, $matches)) {
            return null;
        }

        return '+94'.$matches[1];
    }
}
