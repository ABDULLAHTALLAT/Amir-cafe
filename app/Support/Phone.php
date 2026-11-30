<?php

namespace App\Support;

class Phone
{
    /** Pattern of a normalized number. */
    public const PATTERN = '/^\+?[0-9]{8,15}$/';

    /** One spelling per number: Arabic digits, spaces and the Egyptian country code all give 01xxxxxxxxx. */
    public static function normalize(mixed $phone): string
    {
        if (! is_string($phone)) {
            return '';
        }
        $digits = [];
        foreach (['٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹'] as $set) {
            foreach (mb_str_split($set) as $value => $digit) {
                $digits[$digit] = (string) $value;
            }
        }
        $phone = preg_replace('/[\s\-().]+/u', '', strtr(trim($phone), $digits));

        return preg_replace('/^(?:\+20|0020|20(?=1[0-9]{9}$))/', '0', $phone);
    }

    /** The international form WhatsApp links need. */
    public static function whatsapp(string $phone): string
    {
        if (str_starts_with($phone, '+')) {
            return substr($phone, 1);
        }

        return str_starts_with($phone, '0') ? '20'.substr($phone, 1) : $phone;
    }
}
