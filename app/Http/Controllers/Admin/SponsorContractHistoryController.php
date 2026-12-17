<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sponsors\SponsorRenewal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat contract (sponsor_renewals) lintas sponsor, dengan kemampuan edit
 * untuk membetulkan data setelah renew/decline tercatat — mis. mengisi Paid
 * Date belakangan setelah sponsor bayar invoice, atau membetulkan input yang
 * salah saat renew/decline.
 */
class SponsorContractHistoryController extends Controller
{
    public function index(Request $request)
    {
        $search  = trim((string) $request->query('search', ''));
        $year    = $request->query('year');
        $status  = $request->query('status');
        $package = $request->query('package');

        $renewals = SponsorRenewal::with('sponsor:id,name,branding_name')
            ->when($search, function ($q) use ($search) {
                $q->whereHas('sponsor', function ($sq) use ($search) {
                    $sq->where('name', 'like', '%' . $search . '%');
                });
            })
            ->when($year, fn ($q) => $q->where('renewal_year', $year))
            ->when($status, fn ($q) => $q->where('renewal_status', $status))
            ->when($package, fn ($q) => $q->where('package', $package))
            ->orderByDesc('renewal_year')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $availableYears = SponsorRenewal::select('renewal_year')
            ->distinct()
            ->orderByDesc('renewal_year')
            ->pluck('renewal_year');

        return view('admin.sponsor.contract-history', [
            'renewals'       => $renewals,
            'search'         => $search,
            'year'           => $year,
            'status'         => $status,
            'package'        => $package,
            'availableYears' => $availableYears,
        ]);
    }

    public function update(Request $request, SponsorRenewal $renewal)
    {
        $validated = $request->validate([
            'contract_start'   => 'required|date_format:Y-m',
            'contract_end'     => 'required|date_format:Y-m',
            'package'          => 'nullable|in:platinum,gold,silver',
            'renewal_type'     => 'nullable|in:renewal,upgrade,new,new_member',
            'amount_usd'       => 'nullable|numeric|min:0',
            'amount_idr'       => 'nullable|numeric|min:0',
            'quotation_number' => 'nullable|string|max:30|unique:sponsor_renewals,quotation_number,' . $renewal->id,
            'quotation_date'   => 'nullable|date',
            'invoice_date'     => 'nullable|date',
            'invoice_number'   => 'nullable|string|max:30|unique:sponsor_renewals,invoice_number,' . $renewal->id,
            'invoice_sent_date' => 'nullable|date|after_or_equal:invoice_date',
            'paid_date'        => 'nullable|date|after_or_equal:invoice_date',
            'vat_percent'      => 'nullable|numeric|min:0|max:100',
            'pph23_amount'     => 'nullable|numeric|min:0',
            'notes'            => 'nullable|string|max:1000',
        ]);

        // PPh 23 diisi sebagai nominal IDR (bisa dikoreksi finance); persennya diturunkan
        // dari Amount IDR sebelum VAT, dipakai buat hitungan sisi USD.
        // Form tanpa field PPh 23 (Edit Confirmed Renewal) tidak boleh menghapus nilai tersimpan.
        $keepPph = !$request->has('pph23_amount');
        if ($keepPph) {
            $validated['pph23_amount'] = $renewal->pph23_amount;
        }
        $pphAmount = isset($validated['pph23_amount']) && (float) $validated['pph23_amount'] > 0
            ? (float) $validated['pph23_amount'] : null;
        $amountIdr = (float) ($validated['amount_idr'] ?? 0);
        $validated['pph23_amount']  = $pphAmount;
        $validated['pph23_percent'] = ($pphAmount && $amountIdr > 0) ? round($pphAmount / $amountIdr * 100, 2) : 0;
        if ($keepPph && !$pphAmount) {
            // Data lama yang cuma punya persen: biarkan apa adanya.
            unset($validated['pph23_amount'], $validated['pph23_percent']);
        }

        // Kolom baru (migration 2026_10_30_140000/150000/160000, 2026_11_02_120000) di-skip kalau belum dijalankan.
        foreach (['invoice_sent_date', 'vat_percent', 'pph23_percent', 'pph23_amount'] as $column) {
            if (!Schema::hasColumn('sponsor_renewals', $column)) {
                unset($validated[$column]);
            }
        }
        foreach (['vat_percent'] as $column) {
            if (array_key_exists($column, $validated) && $validated[$column] === null) {
                $validated[$column] = 0;
            }
        }

        $start = Carbon::createFromFormat('Y-m', $validated['contract_start']);
        $end   = Carbon::createFromFormat('Y-m', $validated['contract_end']);

        if ($end->lt($start)) {
            return response()->json([
                'success' => false,
                'message' => 'Contract end must be after contract start.',
            ], 422);
        }

        DB::transaction(function () use ($renewal, $validated) {
            $renewal->update($validated);

            if ($renewal->is_current && $renewal->sponsor) {
                $renewal->sponsor->update([
                    'contract_start' => $validated['contract_start'],
                    'contract_end'   => $validated['contract_end'],
                    'package'        => $validated['package'] ?? $renewal->sponsor->package,
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Contract record updated successfully.',
        ]);
    }
}
