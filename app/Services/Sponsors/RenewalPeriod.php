<?php

namespace App\Services\Sponsors;

use App\Models\Sponsors\Sponsor;
use App\Models\Sponsors\SponsorRenewal;
use App\Models\Sponsors\SponsorRenewalForm;
use Carbon\Carbon;

/**
 * Kontrak berjalan & periode renewal untuk satu renewal form. renewal_year = tahun mulai
 * kontrak (mis. 2026 = Nov 2026 – Oct 2027). Diambil dari riwayat sponsor_renewals;
 * kalau sponsor belum renew (belum ada kontrak tahun itu), periode renewal dihitung
 * dari akhir kontrak berjalan + 1 bulan, 12 bulan. Dipakai PDF renewal form & email
 * secretariat supaya periodenya sama sebelum maupun sesudah confirm renew.
 */
class RenewalPeriod
{
    /** @return array{current: array{0: ?string, 1: ?string}, renewal: array{0: ?string, 1: ?string}} nilai "Y-m" */
    public static function forForm(Sponsor $sponsor, SponsorRenewalForm $form): array
    {
        $year = (int) $form->renewal_year;
        $byYear = SponsorRenewal::where('sponsor_id', $sponsor->id)
            ->whereIn('renewal_year', [$year - 1, $year])
            ->orderByDesc('id')
            ->get()
            ->unique('renewal_year')
            ->keyBy('renewal_year');

        $renewal  = $byYear->get($year);
        $previous = $byYear->get($year - 1);

        $current = $previous
            ? [$previous->contract_start, $previous->contract_end]
            : ($renewal ? [null, null] : [$sponsor->contract_start, $sponsor->contract_end]);

        $next = $renewal
            ? [$renewal->contract_start, $renewal->contract_end]
            : self::nextAfter($current[1]);

        return ['current' => $current, 'renewal' => $next];
    }

    /**
     * Contract period per renewal_year for the Renewal Process modal:
     * [year => ['start' => 'Y-m', 'end' => 'Y-m', 'confirmed' => bool]].
     * confirmed = a renewed contract exists for that year; otherwise the period is
     * proposed as the 12 months after the previous year's contract (or the sponsor's
     * current contract). Years whose proposed start falls in another year are skipped.
     */
    public static function periodsFor(Sponsor $sponsor): array
    {
        $byYear = SponsorRenewal::where('sponsor_id', $sponsor->id)
            ->where('renewal_status', 'renewed')
            ->orderByDesc('id')
            ->get(['renewal_year', 'contract_start', 'contract_end'])
            ->unique('renewal_year')
            ->keyBy('renewal_year');

        $periods = [];
        foreach ($byYear as $year => $row) {
            $periods[(int) $year] = ['start' => $row->contract_start, 'end' => $row->contract_end, 'confirmed' => true];
        }

        $ends = $byYear->pluck('contract_end')->push($sponsor->contract_end)->filter()->unique();
        foreach ($ends as $end) {
            [$start, $stop] = self::nextAfter($end);
            $year = $start ? (int) substr($start, 0, 4) : null;
            if ($year && !isset($periods[$year])) {
                $periods[$year] = ['start' => $start, 'end' => $stop, 'confirmed' => false];
            }
        }

        ksort($periods);
        return $periods;
    }

    /**
     * renewal_year for the cycle that follows a contract ending in $contractEnd ("Y-m"):
     * the year the next contract starts, i.e. contract_end + 1 month. A Dec 2026 contract
     * renews into 2027; an Oct 2026 contract renews into 2026 (Nov 2026 start). Never
     * earlier than the current year, so long-expired contracts default to this year.
     */
    public static function cycleYear(?string $contractEnd): int
    {
        $year = (int) now()->year;

        try {
            if ($contractEnd) {
                $next = (int) Carbon::createFromFormat('Y-m', $contractEnd)->startOfMonth()->addMonth()->year;
                return max($next, $year);
            }
        } catch (\Throwable $e) {
            // unrecognised contract format: fall back to the current year
        }

        return $year;
    }

    /** Periode 12 bulan mulai sebulan setelah $contractEnd ("Y-m"). */
    private static function nextAfter(?string $contractEnd): array
    {
        try {
            if ($contractEnd) {
                $start = Carbon::createFromFormat('Y-m', $contractEnd)->startOfMonth()->addMonth();
                return [$start->format('Y-m'), $start->copy()->addMonths(11)->format('Y-m')];
            }
        } catch (\Throwable $e) {
            // format kontrak tidak dikenali: periode renewal kosong
        }
        return [null, null];
    }
}
