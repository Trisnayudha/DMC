<?php

namespace App\Services\MemberImport;

use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Reads the one-off "data tampung" member file into normalized rows.
 *
 * Headers are matched loosely (case / spacing / punctuation ignored, a few
 * aliases accepted) so both the official template and the original
 * spreadsheet ("Date Register", "Nama", "Email", ...) can be read as-is.
 */
class TampungFileReader
{
    const HEADER_ALIASES = [
        'date_register'    => ['date_register', 'date', 'register_date', 'registered_at', 'registration_date', 'tanggal_daftar'],
        'name'             => ['name', 'nama', 'full_name'],
        'email'            => ['email', 'email_address', 'e_mail'],
        'country_code'     => ['country_code', 'phone_code', 'prefix_phone', 'phone_country_code', 'kode_negara'],
        'phone'            => ['phone', 'phone_number', 'mobile', 'mobile_number', 'mobile_phone', 'whatsapp', 'no_hp', 'telepon'],
        'company_name'     => ['company_name', 'company', 'perusahaan'],
        'job_title'        => ['job_title', 'title', 'jabatan', 'position'],
        'category_company' => ['category_company', 'company_category', 'category'],
        'mailchimp_status' => ['mailchimp_status', 'mailchimp'],
    ];

    const REQUIRED = ['email', 'name', 'company_name'];

    const DATE_FORMATS = [
        'd, F Y H:i', 'd, F Y H:i:s', 'd, F Y', 'd F Y H:i', 'd F Y',
        'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d',
        'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i', 'd-m-Y',
    ];

    /**
     * @return array{columns: array<string,int>, missing: string[], rows: array[]}
     */
    public function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();

        $data = $sheet->toArray(null, true, false, false);
        $header = array_shift($data) ?: [];

        $columns = $this->mapColumns($header);
        $missing = array_values(array_diff(self::REQUIRED, array_keys($columns)));

        $rows = [];
        foreach ($data as $index => $cells) {
            $raw = [];
            foreach ($columns as $field => $col) {
                $raw[$field] = $cells[$col] ?? null;
            }

            if ($this->isEmptyRow($raw)) {
                continue;
            }

            $rows[] = $this->normalizeRow($raw, $index + 2);
        }

        return ['columns' => $columns, 'missing' => $missing, 'rows' => $rows];
    }

    private function mapColumns(array $header): array
    {
        $columns = [];
        foreach ($header as $col => $label) {
            $key = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim((string) $label))), '_');
            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (!isset($columns[$field]) && in_array($key, $aliases, true)) {
                    $columns[$field] = $col;
                }
            }
        }

        return $columns;
    }

    private function isEmptyRow(array $raw): bool
    {
        foreach ($raw as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeRow(array $raw, int $rowNumber): array
    {
        $notes = [];

        $email = $this->normalizeEmail($raw['email'] ?? null, $notes);
        $registeredAt = $this->parseDate($raw['date_register'] ?? null, $notes);
        $phone = PhoneNormalizer::normalize($raw['phone'] ?? null, $raw['country_code'] ?? null);
        if ($phone && $phone['note']) {
            $notes[] = $phone['note'];
        }

        return [
            'row'              => $rowNumber,
            'raw_email'        => $this->text($raw['email'] ?? null),
            'raw_phone'        => $this->text($raw['phone'] ?? null),
            'email'            => $email,
            'email_valid'      => $email !== '' && $this->isValidEmail($email),
            'name'             => $this->text($raw['name'] ?? null),
            'company_name'     => $this->text($raw['company_name'] ?? null),
            'job_title'        => $this->text($raw['job_title'] ?? null),
            'category_company' => $this->text($raw['category_company'] ?? null),
            'mailchimp_source' => $this->text($raw['mailchimp_status'] ?? null),
            'registered_at'    => $registeredAt,
            'phone'            => ($phone && $phone['valid']) ? $phone : null,
            'notes'            => $notes,
        ];
    }

    private function text($value): string
    {
        $value = str_replace(["\xC2\xA0", "\xE2\x80\x8B"], ' ', (string) $value);
        $value = trim(preg_replace('/\s+/', ' ', $value));

        return in_array(strtolower($value), ['-', '--', 'n/a', 'na', 'null', 'none'], true) ? '' : $value;
    }

    private function normalizeEmail($value, array &$notes): string
    {
        $value = strtolower($this->text($value));
        $parts = preg_split('/[\s,;\/]+/', $value, -1, PREG_SPLIT_NO_EMPTY);

        if (count($parts) > 1) {
            $notes[] = 'Multiple emails in one cell; the first one was used.';
        }

        return $parts[0] ?? '';
    }

    private function isValidEmail(string $email): bool
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // filter_var accepts dotless domains such as "name@ahkgroupcom".
        $domain = substr($email, strrpos($email, '@') + 1);

        return strpos($domain, '.') !== false;
    }

    private function parseDate($value, array &$notes): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            $notes[] = 'Date Register is empty; the import date will be used.';

            return null;
        }

        $date = null;
        if (is_numeric($value)) {
            $date = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value));
        } else {
            // "24,November 2022" / "24 , November 2022" → "24, November 2022"
            $text = preg_replace('/\s*,\s*/', ', ', $this->text($value));
            foreach (self::DATE_FORMATS as $format) {
                $parsed = \DateTime::createFromFormat('!' . $format, $text);
                $errors = \DateTime::getLastErrors();
                if ($parsed && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    $date = Carbon::instance($parsed);
                    break;
                }
            }
        }

        if (!$date || $date->isFuture() || $date->year < 2000) {
            $notes[] = 'Date Register "' . $this->text($value) . '" could not be read; the import date will be used.';

            return null;
        }

        return $date;
    }
}
