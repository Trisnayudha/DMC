<?php

namespace App\Services\MemberImport;

use App\Services\Membership\MemberVerificationService;

/**
 * Shared entry point for the one-off data tampung import, used by both the
 * artisan command (members:import-tampung) and the Members DMC page button.
 */
class TampungImportService
{
    /** @var TampungFileReader */
    private $reader;

    /** @var MemberVerificationService */
    private $verification;

    public function __construct(TampungFileReader $reader, MemberVerificationService $verification)
    {
        $this->reader = $reader;
        $this->verification = $verification;
    }

    /**
     * Read + classify (read-only).
     *
     * @return array{columns: array, missing: string[], rows: array[]}
     */
    public function analyze(string $path): array
    {
        $parsed = $this->reader->read($path);
        if (!$parsed['missing'] && $parsed['rows']) {
            $parsed['rows'] = (new TampungRowClassifier())->classify($parsed['rows']);
        }

        return $parsed;
    }

    /**
     * Current Mailchimp audience (email => status). null when it cannot be
     * loaded — the import must then not subscribe anyone, because without
     * it we cannot tell who unsubscribed.
     */
    public function mailchimpStatuses(bool $fresh = false): ?array
    {
        if ($fresh) {
            MemberVerificationService::forgetMailchimpStatusCache();
        }

        return $this->verification->mailchimpStatusMap();
    }

    /**
     * @param array|null $mailchimp null = do not subscribe
     */
    public function importer(?array $mailchimp): TampungRowImporter
    {
        return new TampungRowImporter($this->verification, $mailchimp);
    }

    public function reverter(): TampungImportReverter
    {
        return new TampungImportReverter($this->verification);
    }

    /**
     * Plan rows for display (closures stripped).
     */
    public static function planRows(array $plans): array
    {
        return array_map(function ($plan) {
            return [
                'row'     => $plan['entry']['row'],
                'email'   => $plan['entry']['email'],
                'user_id' => $plan['entry']['user_id'],
                'created' => (bool) $plan['entry']['created'],
                'actions' => $plan['actions'],
                'skips'   => $plan['skips'],
            ];
        }, $plans);
    }

    public static function counts(array $rows): array
    {
        $counts = array_fill_keys(array_keys(self::statusActions()), 0);
        foreach ($rows as $row) {
            $counts[$row['status']]++;
        }

        return $counts;
    }

    public static function statusActions(): array
    {
        return [
            TampungRowClassifier::NEW            => 'Create user + activate',
            TampungRowClassifier::ACTIVATE       => 'Existing user, activate',
            TampungRowClassifier::ALREADY_ACTIVE => 'No change (Mailchimp only)',
            TampungRowClassifier::PHONE_MATCH    => 'Skipped, check manually',
            TampungRowClassifier::REVIEW         => 'Skipped, declined/deactivated',
            TampungRowClassifier::CONFLICT       => 'Skipped, check manually',
            TampungRowClassifier::DUPLICATE      => 'Skipped',
            TampungRowClassifier::INVALID        => 'Skipped, fix the file',
        ];
    }

    /**
     * One report line per row, in MemberImportTampungReport column order.
     *
     * @param array|null $outcome result of TampungRowImporter::import(), null for a dry run
     */
    public static function reportLine(array $row, ?array $outcome, array $mailchimp): array
    {
        $user = $row['email_user'];
        $template = $row['company_template'];
        $notes = array_merge($row['notes'], $outcome['notes'] ?? []);
        $emailForMailchimp = $user ? strtolower(trim((string) $user->email)) : $row['email'];

        return [
            $row['row'],
            $row['status'],
            $outcome['result'] ?? '(dry run)',
            implode(' | ', $notes),
            $row['email'],
            $row['name'],
            $row['raw_phone'],
            $row['phone']['fullphone'] ?? '',
            $row['company_name'],
            $outcome['company'] ?? ($template ? 'verified match' : 'new (unverified)'),
            $template ? $template->company_name . ' (#' . $template->id . ')' : '',
            $row['job_title'],
            $row['registered_at'] ? $row['registered_at']->format('Y-m-d H:i') : '',
            $outcome['user_id'] ?? ($user->id ?? ''),
            $outcome['before']['status_member'] ?? ($user->status_member ?? ''),
            $outcome['before']['uname'] ?? ($user->uname ?? ''),
            $mailchimp[$emailForMailchimp] ?? 'not in audience',
            $outcome['mailchimp'] ?? '',
        ];
    }
}
