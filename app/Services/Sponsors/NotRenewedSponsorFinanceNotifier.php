<?php

namespace App\Services\Sponsors;

use App\Helpers\EmailSender;
use App\Models\Sponsors\Sponsor;
use App\Models\Sponsors\SponsorRenewal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Kirim email ke tim finance setiap sponsor dicatat Not Renewed, supaya finance
 * tidak lagi menerbitkan / menagih invoice untuk periode tersebut.
 *
 * Penerima sama dengan notifikasi new sponsor: env FINANCE_NOTIFICATION_EMAIL
 * (boleh lebih dari satu, pisahkan dengan koma). Kalau kosong, notifikasi di-skip.
 */
class NotRenewedSponsorFinanceNotifier
{
    /**
     * @param array       $cc       Optional CC addresses.
     * @param string|null $markedBy Override nama CMS user (dipakai saat kirim ulang dari CLI).
     */
    public static function send(Sponsor $sponsor, SponsorRenewal $renewal, array $cc = [], ?string $markedBy = null): void
    {
        $recipients = self::recipients();
        if (empty($recipients)) {
            return;
        }

        try {
            $sponsor->load(['pics', 'billings']);

            $send              = new EmailSender();
            $send->subject     = '[DMC Finance] Sponsor Not Renewed — ' . $sponsor->name . ' (' . $renewal->renewal_year . ')';
            $send->template    = 'email.finance-not-renewed-sponsor';
            $send->data        = self::buildData($sponsor, $renewal, $markedBy);
            $send->from        = config('dmc.secretariat_notification_from');
            $send->name_sender = config('dmc.notification_from_name');
            $send->to          = $recipients;
            $send->name        = 'Finance Team';
            $send->cc          = $cc ?: null;
            $result            = $send->sendEmail();

            if ($result !== 'send') {
                Log::warning('Finance not-renewed email failed', ['sponsor_id' => $sponsor->id, 'error' => $result]);
            }
        } catch (\Throwable $e) {
            Log::warning('Finance not-renewed email failed', ['sponsor_id' => $sponsor->id, 'error' => $e->getMessage()]);
        }
    }

    private static function recipients(): array
    {
        $raw = (string) config('dmc.finance_notification_email', '');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    private static function buildData(Sponsor $sponsor, SponsorRenewal $renewal, ?string $markedBy): array
    {
        return [
            'sponsor'      => $sponsor,
            'renewal'      => $renewal,
            'package'      => sponsor_package_label($renewal->package ?: $sponsor->package) . ' Sponsorship',
            'period'       => self::formatMonth($renewal->contract_start) . ' – ' . self::formatMonth($renewal->contract_end),
            'pics'         => SponsorContacts::unique($sponsor->pics),
            'billings'     => SponsorContacts::unique($sponsor->billings),
            'marked_by'    => $markedBy ?: SponsorContacts::cmsUserName(),
            'marked_at'    => Carbon::parse($renewal->created_at ?: 'now')->setTimezone('Asia/Jakarta')->format('d F Y, H:i') . ' WIB',
        ];
    }

    private static function formatMonth(?string $yearMonth): string
    {
        if (empty($yearMonth)) {
            return '-';
        }

        try {
            return Carbon::createFromFormat('Y-m', $yearMonth)->format('F Y');
        } catch (\Throwable $e) {
            return $yearMonth;
        }
    }
}
