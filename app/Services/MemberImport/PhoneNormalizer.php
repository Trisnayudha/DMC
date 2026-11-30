<?php

namespace App\Services\MemberImport;

/**
 * Turns a spreadsheet phone cell into the same shape the registration form
 * stores (FormMemberController): prefix_phone = country code,
 * fullphone = country code + number without leading 0, phone = local form.
 */
class PhoneNormalizer
{
    const DEFAULT_COUNTRY_CODE = '62';

    /**
     * @return array|null null when the cell is empty, otherwise
     *                    ['valid', 'prefix', 'phone', 'fullphone', 'note']
     */
    public static function normalize($rawPhone, $rawCountryCode = null): ?array
    {
        if (is_float($rawPhone) || is_int($rawPhone)) {
            $rawPhone = sprintf('%.0f', $rawPhone);
        }

        $text = trim((string) $rawPhone);
        if ($text === '' || $text === '-') {
            return null;
        }

        if (preg_match('/\d[.,]?\d*e\+?\d+/i', $text)) {
            return self::invalid('Phone "' . $text . '" is in scientific notation (Excel number format); not saved.');
        }

        $note = null;
        $parts = preg_split('/\s*(?:\/|,|;|\||\bor\b|\batau\b)\s*/i', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) > 1) {
            $text = $parts[0];
            $note = 'Multiple phone numbers in one cell; the first one was used.';
        }

        $countryCode = preg_replace('/\D/', '', (string) $rawCountryCode) ?: self::DEFAULT_COUNTRY_CODE;
        $hasPlus = strpos(ltrim($text), '+') === 0;
        $digits = preg_replace('/\D/', '', $text);

        if (strpos($digits, '00') === 0) {
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        if ($hasPlus && strpos($digits, $countryCode) !== 0 && strpos($digits, self::DEFAULT_COUNTRY_CODE) === 0) {
            $countryCode = self::DEFAULT_COUNTRY_CODE;
        }

        if ($hasPlus && strpos($digits, $countryCode) !== 0) {
            // International number for a country we cannot split reliably: keep it whole.
            if (strlen($digits) < 9 || strlen($digits) > 15) {
                return self::invalid('Phone "' . $text . '" has an invalid length; not saved.');
            }

            return self::result(null, $digits, $digits, $note);
        }

        if (strpos($digits, '0') === 0) {
            $national = ltrim($digits, '0');
        } elseif (strpos($digits, $countryCode) === 0 && strlen($digits) >= strlen($countryCode) + 8) {
            $national = substr($digits, strlen($countryCode));
        } else {
            // Typically an Indonesian number whose leading 0 Excel dropped.
            $national = $digits;
        }

        $national = ltrim($national, '0');
        if (strlen($national) < 7 || strlen($national) > 13) {
            return self::invalid('Phone "' . $text . '" has an invalid length; not saved.');
        }

        $local = $countryCode === self::DEFAULT_COUNTRY_CODE ? '0' . $national : $national;

        return self::result($countryCode, $local, $countryCode . $national, $note);
    }

    /**
     * Every spelling the same number may be stored under in profiles.phone.
     */
    public static function variants(array $phone): array
    {
        $full = $phone['fullphone'];
        $variants = [$full, '+' . $full, $phone['phone']];

        if ($phone['prefix']) {
            $national = substr($full, strlen($phone['prefix']));
            $variants[] = $national;
            $variants[] = '0' . $national;
        }

        return array_values(array_unique($variants));
    }

    private static function result(?string $prefix, string $phone, string $fullphone, ?string $note): array
    {
        return ['valid' => true, 'prefix' => $prefix, 'phone' => $phone, 'fullphone' => $fullphone, 'note' => $note];
    }

    private static function invalid(string $note): array
    {
        return ['valid' => false, 'prefix' => null, 'phone' => null, 'fullphone' => null, 'note' => $note];
    }
}
