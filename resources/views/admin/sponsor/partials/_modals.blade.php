<!-- Modal: Update Contract / Renewal -->
<div class="modal fade" id="updateContractModal" tabindex="-1" role="dialog"
    aria-labelledby="updateContractModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="updateContractForm">
                @csrf
                @method('POST')
                <div class="modal-header">
                    <h5 class="modal-title" id="updateContractModalLabel">Renew Contract</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="modalSponsorId" name="sponsor_id" value="">
                    <input type="hidden" id="modalRenewalId" value="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Contract Start <span class="text-danger">*</span></label>
                                <input type="month" name="contract_start" id="modalContractStart" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Contract End <span class="text-danger">*</span></label>
                                <input type="month" name="contract_end" id="modalContractEnd" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Renewal Type <span class="text-danger">*</span></label>
                                <select name="renewal_type" id="modalRenewalType" class="form-control" required>
                                    <option value="renewal">Renewal</option>
                                    <option value="upgrade">Renewal - Upgrade</option>
                                    <option value="new">New Sponsor</option>
                                    <option value="new_member">New Member</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Package <span class="text-danger">*</span></label>
                                <select name="package" id="modalPackage" class="form-control" required>
                                    <option value="platinum">Major</option>
                                    <option value="gold">Gold</option>
                                    <option value="silver">Silver</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>KMK Rate (USD/IDR)</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">IDR</span></div>
                                    <input type="number" name="kmk_rate" id="modalKmkRate" class="form-control" min="1" placeholder="Loading...">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="btnRefreshKmkRate" title="Refresh rate">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted" id="modalKmkHint">No renewal form yet — refresh button = live rate</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Amount USD</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">USD</span></div>
                                    <input type="number" name="amount_usd" id="modalAmountUsd" class="form-control" step="0.01" min="0" placeholder="e.g. 2500">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Amount IDR <small class="text-muted">(auto-calculated from USD × KMK, editable)</small></label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">IDR</span></div>
                                    <input type="text" id="modalAmountIdrDisplay" class="form-control" placeholder="e.g. 39.000.000">
                                    <input type="hidden" name="amount_idr" id="modalAmountIdr">
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- KMK, amount, VAT & Quotation Number dikunci kalau renewal form tahun ini
                         sudah ada (lockRenewalFormFields) — kalau beda, betulkan di renewal form-nya. --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>VAT / PPN <small class="text-muted">(for the invoice)</small></label>
                                <select name="vat_percent" id="modalVatPercent" class="form-control">
                                    <option value="0" selected>0% (No VAT)</option>
                                    <option value="11">11%</option>
                                </select>
                                <small id="modalVatHint" class="form-text text-muted"></small>
                            </div>
                        </div>
                    </div>
                    <div id="modalVatInfo" class="alert alert-light border py-2 px-3" style="display:none;font-size:13px;">
                        <i class="fas fa-receipt mr-1"></i> <span></span>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Quotation Number
                                    <small class="text-muted font-weight-normal">(auto-generated, editable)</small>
                                </label>
                                <input type="text" name="quotation_number" id="modalQuotationNumber"
                                    class="form-control" placeholder="e.g. 2026DMC14"
                                    style="font-family:monospace;">
                                <small class="text-muted" id="quotationNumberHint"></small>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Invoice Date
                                    <small class="text-muted font-weight-normal">(optional)</small>
                                </label>
                                <input type="date" name="invoice_date" id="modalInvoiceDate" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Invoice Number
                                    <small class="text-muted font-weight-normal">(optional)</small>
                                </label>
                                <input type="text" name="invoice_number" id="modalInvoiceNumber"
                                    class="form-control" placeholder="e.g. INV/2026/07/014" style="font-family:monospace;">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Invoice Sent Date
                                    <small class="text-muted font-weight-normal">(optional)</small>
                                </label>
                                <input type="date" name="invoice_sent_date" id="modalInvoiceSentDate" class="form-control">
                                <small class="text-muted">The date the invoice was sent to the sponsor.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Paid Date
                                    <small class="text-muted font-weight-normal">(optional)</small>
                                </label>
                                <input type="date" name="paid_date" id="modalPaidDate" class="form-control">
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block mb-3">Invoice not issued, sent or paid yet? Leave the fields blank — they can be filled in later from Renewal Status (Edit Confirmed Renewal).</small>
                    <div class="form-group">
                        <label>Notes / Final Confirmation</label>
                        <textarea name="notes" id="modalNotes" class="form-control" rows="2" placeholder="e.g. Confirmed - Gold Sponsorship USD 3.500"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <span id="updateContractSubmitText">Renew Contract</span></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Renewal Process (Step 1 Generate Renewal Form → Step 2 Follow-up) -->
<div class="modal fade" id="followupModal" tabindex="-1" role="dialog"
    aria-labelledby="followupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#fffbf0;border-bottom:2px solid #f39c12;">
                <h5 class="modal-title" id="followupModalLabel">
                    <i class="fas fa-redo-alt mr-1" style="color:#f39c12;"></i>
                    Renewal Process — <span id="followupSponsorName"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="followupSponsorId" value="">

                {{-- Sponsor picker: default ke sponsor baris yang diklik, bisa diganti --}}
                <div class="form-group row align-items-center mb-2">
                    <label class="col-sm-4 col-form-label font-weight-600 mb-0">Sponsor <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                        <select id="rfSponsorSelect" class="form-control">
                            <option value="">Loading sponsors...</option>
                        </select>
                    </div>
                </div>

                {{-- Shared renewal year: drives both the renewal form & follow-up cycle --}}
                <div class="form-group row align-items-center mb-3">
                    <label class="col-sm-4 col-form-label font-weight-600 mb-0">Renewal Year <span class="text-danger">*</span></label>
                    <div class="col-sm-4">
                        <input type="number" id="renewalYear" class="form-control" min="2020" max="2100" value="{{ now()->year }}">
                    </div>
                </div>
                {{-- Contract period for the selected year (filled by renderRenewalPeriod) --}}
                <div class="form-group row mb-3" style="margin-top:-8px;">
                    <div class="col-sm-4"></div>
                    <div class="col-sm-8" id="renewalPeriodInfo" style="font-size:12px;"></div>
                </div>

                {{-- ═══ STEP 1 — Renewal Form ═══ --}}
                <div class="mb-4">
                    <div class="font-weight-600 text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                        <i class="fas fa-file-signature mr-1"></i> Step 1 — Generate Renewal Form
                    </div>

                    {{-- Already generated → summary + preview --}}
                    <div id="renewalFormGenerated" class="border rounded p-3" style="display:none;background:#eafaf0;border-color:#b7e4c7!important;">
                        <div class="d-flex justify-content-between align-items-start" style="gap:10px;">
                            <div style="min-width:0;">
                                <div class="font-weight-700" style="color:#1e7e45;">
                                    <i class="fas fa-check-circle mr-1"></i> Renewal Form <span id="rfGenNumber"></span>
                                </div>
                                <div class="text-muted" style="font-size:12.5px;line-height:1.7;margin-top:3px;">
                                    Generated: <span id="rfGenDate">—</span><span id="rfGenBy"></span><br>
                                    KMK Rate: <span id="rfGenKmk">—</span><br>
                                    KMK Number: <span id="rfGenKmkNumber">—</span><br>
                                    <span id="rfGenAmount"></span>
                                    <span id="rfGenVat"></span>
                                </div>
                                <div id="rfGenEmailed" class="text-muted" style="display:none;font-size:12px;margin-top:6px;">
                                    <i class="fas fa-envelope mr-1"></i> <span></span>
                                </div>
                            </div>
                            <div class="flex-shrink-0" style="display:flex;gap:6px;">
                                <a href="#" target="_blank" id="rfPreviewBtn" class="btn btn-sm btn-light border">
                                    <i class="fas fa-file-pdf mr-1"></i> Preview Form
                                </a>
                                <button type="button" id="rfEditBtn" class="btn btn-sm btn-light border">
                                    <i class="fas fa-pencil-alt mr-1"></i> Edit
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Not generated yet → the generate form --}}
                    <form id="renewalFormForm" style="display:none;">
                        @csrf
                        {{-- Notice: ingatkan cek kurs & nomor KMK terbaru sebelum generate --}}
                        <div class="alert alert-warning py-2 mb-3" style="font-size:12.5px;">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Check the latest exchange rate &amp; KMK Number first</strong> at
                            <a href="https://fiskal.kemenkeu.go.id/informasi-publik/kurs-pajak" target="_blank" rel="noopener">
                                fiskal.kemenkeu.go.id/informasi-publik/kurs-pajak
                            </a>.
                            Fill in <strong>KMK Rate</strong> and <strong>KMK Number</strong> according to what's currently in effect.
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Renewal Form Number
                                        <small class="text-muted font-weight-normal">(auto-generated, editable)</small>
                                    </label>
                                    <input type="text" id="rfFormNumber" class="form-control"
                                        placeholder="Loading..." style="font-family:monospace;">
                                    <small class="text-muted" id="rfFormNumberHint"></small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>KMK Rate (USD/IDR) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">IDR</span></div>
                                        <input type="number" id="rfKmkRate" class="form-control" min="1" placeholder="Loading...">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" id="btnRefreshRfKmk" title="Refresh rate">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <small class="text-muted">KMK Tax Rate — auto-fetched, editable.</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>KMK Number <span class="text-danger">*</span></label>
                                    <input type="text" id="rfKmkNumber" class="form-control"
                                        placeholder="e.g. 30/MK/EF.2/2026">
                                    <small class="text-muted">KMK Number from fiskal.kemenkeu.go.id — manual input.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Quotation Date</label>
                                    <input type="date" id="rfGeneratedAt" class="form-control">
                                    <small class="text-muted">Defaults to today — can be changed to match when this form was actually made.</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Amount USD</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">USD</span></div>
                                        <input type="number" id="rfAmountUsd" class="form-control" step="0.01" min="0" placeholder="e.g. 3500">
                                    </div>
                                    <small class="text-muted" id="rfUsdHint"></small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Amount IDR <small class="text-muted">(auto from USD × KMK, editable)</small></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">IDR</span></div>
                                        <input type="text" id="rfAmountIdrDisplay" class="form-control" placeholder="e.g. 54.000.000">
                                        <input type="hidden" id="rfAmountIdr">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>VAT / PPN
                                        <small class="text-muted font-weight-normal">(optional — finance decides which sponsor gets charged)</small>
                                    </label>
                                    {{-- Dropdown, bukan free-text — biar nggak typo persentasenya.
                                         Default 0% (nggak kena VAT); kalau dipilih > 0%, otomatis
                                         kehitung & muncul di renewal form PDF (VAT + Grand Total). --}}
                                    <select id="rfVatPercent" class="form-control">
                                        <option value="0" selected>0% (No VAT)</option>
                                        <option value="11">11%</option>
                                    </select>
                                    {{-- Live preview — biar keliatan langsung hasil hitungannya begitu
                                         VAT dipilih, gak perlu submit dulu baru cek PDF. --}}
                                    <div id="rfVatPreview" class="text-muted mt-1" style="font-size:12px;display:none;"></div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        {{-- Billing contact: bisa diubah pemegang izin Sponsors; Finance hanya lihat. --}}
                        @php $canEditBilling = auth()->user()->canAccessModule('sponsors'); @endphp
                        <div class="font-weight-600 text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                            <i class="fas fa-id-card mr-1"></i> Billing Contact
                            <small class="text-muted font-weight-normal text-uppercase" style="letter-spacing:normal;">{{ $canEditBilling ? '(can be corrected here)' : '(read only)' }}</small>
                        </div>
                        <div class="small text-warning mb-2" id="rfBillingFromPic" style="display:none;">
                            <i class="fas fa-info-circle mr-1"></i>No billing contact on file — prefilled from the PIC.{{ $canEditBilling ? ' Saving will set this as the billing contact.' : '' }}
                        </div>
                        <div class="form-group">
                            <label for="rfBillingSalutation">Salutation</label>
                            <select id="rfBillingSalutation" class="form-control" {{ $canEditBilling ? '' : 'disabled' }}><option value="">— Select —</option><option value="Mr">Mr</option><option value="Ms">Ms</option><option value="Mrs">Mrs</option></select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Billing Name</label>
                                    <input type="text" id="rfBillingName" class="form-control" placeholder="Billing Name" {{ $canEditBilling ? '' : 'readonly' }}>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Billing Title</label>
                                    <input type="text" id="rfBillingTitle" class="form-control" placeholder="e.g. Finance Manager" {{ $canEditBilling ? '' : 'readonly' }}>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Billing Email</label>
                                    <input type="email" id="rfBillingEmail" class="form-control" placeholder="billing@company.com" {{ $canEditBilling ? '' : 'readonly' }}>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Billing Phone</label>
                                    <input type="text" id="rfBillingPhone" class="form-control" placeholder="e.g. 0812xxxxxxx" {{ $canEditBilling ? '' : 'readonly' }}>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea id="rfNotes" class="form-control" rows="2"
                                placeholder="e.g. Proposal Gold Sponsorship 2026, sent via email to the PIC..."></textarea>
                        </div>
                        <div class="text-right">
                            {{-- Preview PDF dari isian saat ini (belum disimpan, tanpa email) --}}
                            <button type="button" class="btn btn-light border mr-1" id="rfDraftPreviewBtn">
                                <i class="fas fa-eye mr-1"></i> Preview
                            </button>
                            <button type="submit" class="btn" style="background:#47c363;color:#fff;" id="rfSubmitBtn">
                                <i class="fas fa-file-signature mr-1"></i> Generate Renewal Form
                            </button>
                        </div>
                    </form>
                </div>

                {{-- ═══ STEP 2 — Follow-up ═══ Riwayat terlihat semua yang buka modal (termasuk Finance);
                     form tambah follow-up khusus izin Sponsors. --}}
                <div>
                    <div class="font-weight-600 text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                        <i class="fas fa-phone-volume mr-1"></i> Step 2 — Renewal Follow-up
                    </div>

                    {{-- Locked until the renewal form exists for the selected year --}}
                    <div id="followupLocked" class="border rounded p-3 text-center text-muted" style="display:none;background:#fafbfc;">
                        <i class="fas fa-lock mb-1 d-block" style="opacity:.4;"></i>
                        <span style="font-size:12.5px;">Generate the renewal form first before recording follow-ups.</span>
                    </div>

                    <div id="followupContent" style="display:none;">
                        {{-- Follow-up history --}}
                        <div class="mb-3">
                            <div id="followupTimeline" class="border rounded p-2" style="max-height:200px;overflow-y:auto;background:#fafbfc;"></div>
                        </div>

                        {{-- New follow-up form --}}
                        @if ($canManageSponsors ?? true)
                        <form id="followupForm" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Follow-up Date <span class="text-danger">*</span></label>
                                        <input type="date" name="followed_up_at" id="followupDate" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Channel</label>
                                        <select name="channel" id="followupChannel" class="form-control">
                                            <option value="whatsapp">WhatsApp</option>
                                            <option value="email">Email</option>
                                            <option value="call">Phone Call</option>
                                            <option value="meeting">Meeting</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Notes</label>
                                <textarea name="notes" id="followupNotes" class="form-control" rows="2"
                                    placeholder="e.g. Contacted via WhatsApp, awaiting their internal confirmation..."></textarea>
                            </div>
                            <div class="form-group">
                                <label>Proof / Evidence of Follow-up <span class="text-danger">*</span></label>
                                <input type="file" name="proof" id="followupProof" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf" required>
                                <small class="text-muted">Required — chat/email screenshot or document (JPG/PNG/PDF, max 5 MB)</small>
                            </div>
                            <div class="form-group border rounded p-2" style="background:#eafaf0;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" name="confirmed" value="1" id="followupConfirmed" class="custom-control-input">
                                    <label class="custom-control-label font-weight-600" for="followupConfirmed">
                                        Sponsor confirmed renewal
                                    </label>
                                </div>
                                <small class="text-muted d-block" style="margin-left:24px;">
                                    Tick this if the sponsor has confirmed they will renew — Finance (Selma) will be emailed to issue the invoice in Accurate. Upload the confirmation as proof.
                                </small>
                            </div>
                            <div class="text-right">
                                <button type="submit" class="btn" style="background:#f39c12;color:#fff;" id="followupSubmitBtn">
                                    <i class="fas fa-save mr-1"></i> Save Follow-up
                                </button>
                            </div>
                        </form>
                        @endif
                    </div>
                </div>

                {{-- ═══ STEP 3 — Invoice Follow-up ═══ Follow-up penagihan oleh Finance setelah invoice
                     terbit, sampai sponsor bayar. Riwayat terlihat semua yang buka modal (termasuk
                     Secretariat); form tambah khusus Finance. --}}
                @php $canRecordInvoiceFollowup = \App\Models\Sponsors\SponsorFollowup::userCanRecord('invoice', auth()->user()); @endphp
                <div class="mt-4">
                    <div class="font-weight-600 text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                        <i class="fas fa-file-invoice-dollar mr-1"></i> Step 3 — Invoice Follow-up
                    </div>

                    {{-- Locked until the renewal is confirmed with an invoice number for the selected year --}}
                    <div id="invoiceFollowupLocked" class="border rounded p-3 text-center text-muted" style="display:none;background:#fafbfc;">
                        <i class="fas fa-lock mb-1 d-block" style="opacity:.4;"></i>
                        <span style="font-size:12.5px;">Available once the renewal is confirmed and the invoice number is recorded.</span>
                    </div>

                    <div id="invoiceFollowupContent" style="display:none;">
                        <div id="invoiceFollowupInfo" class="border rounded px-3 py-2 mb-2" style="font-size:12.5px;background:#eef0fd;border-color:#c9cff8!important;"></div>

                        <div class="mb-3">
                            <div id="invoiceFollowupTimeline" class="border rounded p-2" style="max-height:200px;overflow-y:auto;background:#fafbfc;"></div>
                        </div>

                        @if ($canRecordInvoiceFollowup)
                        <form id="invoiceFollowupForm" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Follow-up Date <span class="text-danger">*</span></label>
                                        <input type="date" name="followed_up_at" id="invoiceFollowupDate" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Channel</label>
                                        <select name="channel" id="invoiceFollowupChannel" class="form-control">
                                            <option value="email">Email</option>
                                            <option value="whatsapp">WhatsApp</option>
                                            <option value="call">Phone Call</option>
                                            <option value="meeting">Meeting</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Notes</label>
                                <textarea name="notes" id="invoiceFollowupNotes" class="form-control" rows="2"
                                    placeholder="e.g. Sent payment reminder, sponsor will process payment next week..."></textarea>
                            </div>
                            <div class="form-group">
                                <label>Proof / Evidence of Follow-up <span class="text-danger">*</span></label>
                                <input type="file" name="proof" id="invoiceFollowupProof" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf" required>
                                <small class="text-muted">Required — chat/email screenshot, payment slip or bank statement (JPG/PNG/PDF, max 5 MB)</small>
                            </div>
                            <div class="form-group border rounded p-2" style="background:#eafaf0;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" name="confirmed" value="1" id="invoiceFollowupPaid" class="custom-control-input">
                                    <label class="custom-control-label font-weight-600" for="invoiceFollowupPaid">
                                        Payment received
                                    </label>
                                </div>
                                <small class="text-muted d-block" style="margin-left:24px;">
                                    Tick this once the payment has been received — the follow-up date is saved as the Paid Date and the Secretariat will be notified. Upload the payment proof.
                                </small>
                            </div>
                            <div class="text-right">
                                <button type="submit" class="btn" style="background:#6777ef;color:#fff;" id="invoiceFollowupSubmitBtn">
                                    <i class="fas fa-save mr-1"></i> Save Invoice Follow-up
                                </button>
                            </div>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Not Renewed -->
<div class="modal fade" id="notRenewedModal" tabindex="-1" role="dialog"
    aria-labelledby="notRenewedModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="notRenewedForm">
                @csrf
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="notRenewedModalLabel">
                        <i class="fas fa-times-circle"></i> Mark as Not Renewed
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">Record <strong id="notRenewedSponsorName"></strong> as not renewed.</p>
                    <input type="hidden" id="notRenewedSponsorId" value="">
                    <div class="form-group">
                        <label>Year of Non-Renewal <span class="text-danger">*</span></label>
                        <input type="number" name="renewal_year" id="notRenewedYear" class="form-control"
                            min="2020" max="2100" value="{{ now()->year }}" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Last Contract Period (Start)</label>
                                <input type="month" name="contract_start" id="notRenewedContractStart" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Last Contract Period (End)</label>
                                <input type="month" name="contract_end" id="notRenewedContractEnd" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Reason for Not Renewing</label>
                        <textarea name="notes" id="notRenewedNotes" class="form-control" rows="3"
                            placeholder="e.g. Budget is limited, they will focus on other priorities..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-times-circle"></i> Confirm Not Renewed</button>
                </div>
            </form>
        </div>
    </div>
</div>
