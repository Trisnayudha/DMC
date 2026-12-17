{{-- JS & modal handlers for contract/renewal: KMK rate, Update Contract,
     Not Renewed, and Renewal Follow-up. Used by the sponsor page and
     annual report — always include alongside partials._modals. --}}
@push('bottom')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <style>
        .action-icon-btn {
            width: 30px;
            height: 30px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
    </style>

    <script>
        // Naik tiap modal kontrak dibuka; response AJAX milik modal sebelumnya diabaikan
        // supaya nilainya tidak masuk ke sponsor lain.
        var contractModalSeq = 0;

        function fetchKmkRate() {
            var seq = contractModalSeq;
            $('#modalKmkRate').val('').attr('placeholder', 'Loading...');
            $.get('/admin/sponsors/kmk-rate', function(res) {
                if (seq !== contractModalSeq) return;
                if (res.success && res.rate) {
                    $('#modalKmkRate').val(res.rate);
                    autoFillIdr();
                } else {
                    $('#modalKmkRate').attr('placeholder', 'Failed to fetch');
                }
            }).fail(function() {
                $('#modalKmkRate').attr('placeholder', 'Failed to fetch');
            });
        }

        function setIdrValue(raw) {
            let num = Math.round(parseFloat(raw));
            if (!isNaN(num) && num > 0) {
                $('#modalAmountIdr').val(num);
                $('#modalAmountIdrDisplay').val(num.toLocaleString('id-ID'));
            } else {
                $('#modalAmountIdr').val('');
                $('#modalAmountIdrDisplay').val('');
            }
        }

        function autoFillIdr() {
            let usd = parseFloat($('#modalAmountUsd').val());
            let rate = parseFloat($('#modalKmkRate').val());
            if (!isNaN(usd) && usd > 0 && !isNaN(rate) && rate > 0) {
                setIdrValue(usd * rate);
            }
        }

        $('#modalAmountIdrDisplay').on('input', function() {
            let raw = $(this).val().replace(/\./g, '').replace(/,/g, '');
            $('#modalAmountIdr').val(raw);
        }).on('blur', function() {
            let raw = $(this).val().replace(/\./g, '').replace(/,/g, '');
            let num = parseInt(raw, 10);
            if (!isNaN(num) && num > 0) {
                $(this).val(num.toLocaleString('id-ID'));
                $('#modalAmountIdr').val(num);
            }
        });

        $('#modalAmountUsd').on('input', autoFillIdr);
        $('#modalKmkRate').on('change', autoFillIdr);

        // Set dropdown VAT; nilai di luar opsi (mis. data lama) ditambahkan sebagai opsi
        // biar nggak jadi kosong / ke-reset diam-diam pas disimpan.
        function setModalVat(value) {
            var vat = parseFloat(value) > 0 ? String(parseFloat(value)) : '0';
            if ($('#modalVatPercent option[value="' + vat + '"]').length === 0) {
                $('#modalVatPercent').append('<option value="' + vat + '">' + vat + '%</option>');
            }
            $('#modalVatPercent').val(vat);
        }

        // Info Grand Total cuma tampil kalau VAT > 0%.
        function updateModalVatInfo() {
            var vat = parseFloat($('#modalVatPercent').val());
            if (!vat || vat <= 0) {
                $('#modalVatInfo').hide();
                return;
            }
            var usd = parseFloat($('#modalAmountUsd').val());
            var idr = parseFloat($('#modalAmountIdr').val());
            var parts = [];
            if (!isNaN(idr) && idr > 0) parts.push('IDR ' + Math.round(idr * (1 + vat / 100)).toLocaleString('id-ID'));
            if (!isNaN(usd) && usd > 0) parts.push('USD ' + Math.round(usd * (1 + vat / 100)).toLocaleString('id-ID'));
            $('#modalVatInfo').show().find('span').text(
                'VAT ' + vat + '%' + (parts.length ? ' — Grand Total: ' + parts.join(' · ') : '')
            );
        }
        $('#modalAmountUsd, #modalAmountIdrDisplay').on('input', updateModalVatInfo);
        $('#modalVatPercent').on('change', updateModalVatInfo);
        $('#modalKmkRate').on('change', updateModalVatInfo);
        $('#btnRefreshKmkRate').on('click', fetchKmkRate);

        // Modal yang sama dipakai untuk renew (renewalId kosong → kontrak baru) dan edit
        // kontrak yang sudah dikonfirmasi (renewalId terisi → update record itu, tidak dobel).
        function setContractModalMode(renewalId) {
            contractModalSeq++;
            $('#modalRenewalId').val(renewalId || '');
            $('#updateContractModalLabel').text(renewalId ? 'Edit Confirmed Renewal' : 'Renew Contract');
            $('#updateContractSubmitText').text(renewalId ? 'Save Changes' : 'Renew Contract');
        }

        // Nilai yang berasal dari renewal form (KMK, amount, VAT, Quotation Number) dikunci
        // supaya kontrak selalu sama dengan renewal form yang dikirim ke sponsor.
        // Input pakai readonly (tetap ikut ter-submit); select VAT di-disable lalu
        // di-enable sebentar saat serialize di handler submit.
        function lockRenewalFormFields(locked) {
            $('#modalKmkRate, #modalAmountUsd, #modalAmountIdrDisplay, #modalQuotationNumber').prop('readonly', locked);
            $('#modalVatPercent').prop('disabled', locked);
            $('#btnRefreshKmkRate').toggle(!locked);
            $('#modalKmkHint').text(locked
                ? 'From renewal form (locked)'
                : 'No renewal form yet — refresh button = live rate');
        }

        $(document).on('click', '.view-contract-btn', function(e) {
            e.preventDefault();
            var d = $(this).data();
            setContractModalMode(d.renewalId);
            var seq = contractModalSeq;
            lockRenewalFormFields(false);
            $('#modalKmkHint').text('Only used to calculate Amount IDR — not saved on the contract');
            $('#modalSponsorId').val(d.sponsorId);
            $('#modalContractStart').val(d.contractStart || '');
            $('#modalContractEnd').val(d.contractEnd || '');
            $('#modalPackage').val(d.package || '');
            $('#modalRenewalType').val(d.renewalType || '');
            $('#modalAmountUsd').val(d.amountUsd !== '' && d.amountUsd != null ? parseFloat(d.amountUsd) : '');
            setIdrValue(d.amountIdr || '');
            $('#modalQuotationNumber').val(d.quotationNumber || '').attr('placeholder', '');
            $('#quotationNumberHint').text('');
            $('#modalInvoiceDate').val(d.invoiceDate || '');
            $('#modalInvoiceNumber').val(d.invoiceNumber || '');
            $('#modalInvoiceSentDate').val(d.invoiceSentDate || '');
            $('#modalPaidDate').val(d.paidDate || '');
            $('#modalNotes').val(d.notes || '');
            $('#modalKmkRate').val('').attr('placeholder', '—');
            setModalVat(d.vatPercent);
            $('#modalVatHint').text('');
            updateModalVatInfo();
            $('#updateContractModal').modal('show');

            // KMK rate tidak disimpan di kontrak — ambil dari renewal form tahun yang sama.
            $.get('/admin/sponsors/' + d.sponsorId + '/renewal-form/latest', { year: d.renewalYear }, function(res) {
                if (seq !== contractModalSeq) return;
                var f = res.form;
                if (!f) return;
                if (f.kmk_rate) $('#modalKmkRate').val(f.kmk_rate);
                // Kontrak yang dikonfirmasi sebelum VAT ikut disimpan tercatat 0%:
                // pakai VAT dari renewal form-nya.
                if (!(parseFloat(d.vatPercent) > 0) && parseFloat(f.vat_percent) > 0) {
                    setModalVat(f.vat_percent);
                    $('#modalVatHint').text('Prefilled from renewal form ' + (f.form_number || '') + ' — click Save Changes to keep it.');
                }
                updateModalVatInfo();
            });
        });

        // Open Update Contract modal
        $(document).on('click', '.update-contract-btn', function(e) {
            e.preventDefault();
            setContractModalMode(null);
            var seq = contractModalSeq;
            lockRenewalFormFields(false);
            var year = new Date().getFullYear();
            var sponsorId = $(this).data('sponsor-id');
            $('#modalSponsorId').val(sponsorId);
            $('#modalContractStart').val($(this).data('contract-start'));
            $('#modalContractEnd').val($(this).data('contract-end'));
            $('#modalPackage').val($(this).data('package') || 'silver');
            $('#modalRenewalType').val($(this).data('renewal-type') || 'renewal');
            $('#modalAmountUsd').val('');
            $('#modalAmountIdr').val('');
            $('#modalAmountIdrDisplay').val('');
            $('#modalNotes').val('');
            setModalVat(0);
            $('#modalVatHint').text('');
            $('#modalVatInfo').hide();
            $('#modalInvoiceDate').val(new Date().toISOString().slice(0, 10));
            $('#modalInvoiceNumber').val('');
            $('#modalInvoiceSentDate').val('');
            $('#modalPaidDate').val('');
            $('#modalQuotationNumber').val('').attr('placeholder', 'Loading...');
            $('#quotationNumberHint').text('');
            $('#modalKmkRate').val('').attr('placeholder', 'Loading...');
            $('#updateContractModal').modal('show');

            // Fetch suggested quotation number (placeholder saja)
            $.get('/admin/sponsors/next-quotation-number', { year: year }, function(res) {
                if (seq === contractModalSeq && res.next) {
                    $('#modalQuotationNumber').attr('placeholder', res.next);
                    if (!$('#quotationNumberHint').text()) {
                        $('#quotationNumberHint').text('Suggested: ' + res.next + ' (leave blank for auto)');
                    }
                }
            }).fail(function() {
                $('#modalQuotationNumber').attr('placeholder', 'e.g. ' + year + 'DMC14');
            });

            // Auto-prefill dari renewal form yang sudah di-generate (biar tidak double input).
            // Nilai tetap bisa diedit kalau ada penggantian. KMK dari form diutamakan;
            // kalau belum ada form, baru pakai kurs live.
            // renewal_year = the new contract's start year (Dec contracts renew into next year).
            var formYear = parseInt(String($(this).data('contract-start') || '').substr(0, 4), 10) || year;
            $.get('/admin/sponsors/' + sponsorId + '/renewal-form/latest', { year: formYear }, function(res) {
                if (seq !== contractModalSeq) return;
                var f = res.form;
                if (f && f.kmk_rate) {
                    $('#modalKmkRate').val(f.kmk_rate).attr('placeholder', '');
                } else {
                    fetchKmkRate();
                }
                if (f) {
                    if (f.amount_usd) $('#modalAmountUsd').val(parseFloat(f.amount_usd));
                    if (f.amount_idr) {
                        setIdrValue(f.amount_idr);
                    } else {
                        autoFillIdr();
                    }
                    // Quotation Number = nomor renewal form (dokumen yang sama).
                    if (f.form_number) {
                        $('#modalQuotationNumber').val(f.form_number);
                        $('#quotationNumberHint').text('From renewal form ' + f.form_number + ' (locked)');
                    }
                    setModalVat(f.vat_percent);
                    $('#modalVatHint').text('From renewal form (locked) — to change it, update the renewal form first');
                    updateModalVatInfo();
                    lockRenewalFormFields(true);
                }
            }).fail(function() {
                if (seq !== contractModalSeq) return;
                fetchKmkRate();
            });
        });

        // Submit Update Contract
        $('#updateContractForm').on('submit', function(e) {
            e.preventDefault();
            let sponsorId = $('#modalSponsorId').val();
            let renewalId = $('#modalRenewalId').val();
            // Select yang di-disable (VAT terkunci) nggak ikut serialize — enable sebentar.
            let $lockedVat = $('#modalVatPercent:disabled').prop('disabled', false);
            let formData = $(this).serialize();
            $lockedVat.prop('disabled', true);
            $.ajax({
                url: renewalId
                    ? '/admin/sponsors/contract-history/' + renewalId
                    : '/admin/sponsors/' + sponsorId + '/update-contract',
                method: renewalId ? 'PATCH' : 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message, 'Success', { positionClass: 'toast-top-right' });
                        $('#updateContractModal').modal('hide');
                        location.reload();
                    } else {
                        toastr.error(response.message, 'Error', { positionClass: 'toast-top-right' });
                    }
                },
                error: function(xhr) {
                    // Error validasi: tampilkan pesan field-nya, bukan "The given data was invalid."
                    let msg = 'An error occurred while updating the contract.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors).map(function(e) { return e[0]; }).join('<br>');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    toastr.error(msg, 'Error', { positionClass: 'toast-top-right' });
                }
            });
        });

        // Open Not Renewed modal
        $(document).on('click', '.not-renewed-btn', function() {
            $('#notRenewedSponsorId').val($(this).data('id'));
            $('#notRenewedSponsorName').text($(this).data('name'));
            $('#notRenewedContractStart').val($(this).data('contract-start'));
            $('#notRenewedContractEnd').val($(this).data('contract-end'));
            $('#notRenewedYear').val(new Date().getFullYear());
            $('#notRenewedNotes').val('');
            $('#notRenewedModal').modal('show');
        });

        // Submit Not Renewed
        $('#notRenewedForm').on('submit', function(e) {
            e.preventDefault();
            let sponsorId = $('#notRenewedSponsorId').val();
            $.ajax({
                url: '/admin/sponsors/' + sponsorId + '/mark-not-renewed',
                method: 'POST',
                data: {
                    _token:         '{{ csrf_token() }}',
                    renewal_year:   $('#notRenewedYear').val(),
                    contract_start: $('#notRenewedContractStart').val(),
                    contract_end:   $('#notRenewedContractEnd').val(),
                    notes:          $('#notRenewedNotes').val(),
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message, 'Success', { positionClass: 'toast-top-right' });
                        $('#notRenewedModal').modal('hide');
                        location.reload();
                    } else {
                        toastr.error(response.message, 'Error', { positionClass: 'toast-top-right' });
                    }
                },
                error: function(xhr) {
                    let msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'An error occurred.';
                    toastr.error(msg, 'Error', { positionClass: 'toast-top-right' });
                }
            });
        });

        // ══ Renewal Process: Step 1 Generate Renewal Form → Step 2 Follow-up ══
        var followupData        = []; // all follow-ups for the open sponsor
        var renewalFormData     = []; // all renewal forms for the open sponsor
        var periodData          = {}; // contract period per renewal year {year: {start, end, confirmed}}
        var invoiceData         = []; // invoiced renewed contracts per year {renewal_year, invoice_number, invoice_date, invoice_sent_date, paid_date}
        var billingData         = null; // billing contact {name, title, email, phone, from_pic} for the open sponsor
        var sponsorOptionsData  = []; // {id, name, last_amount_usd, last_amount_idr}
        var sponsorOptionsReady = false;
        var rfEditMode          = false; // true while the visible form is editing an already-generated renewal form

        function rfCurrentYear() {
            return parseInt($('#renewalYear').val(), 10);
        }

        // ── Sponsor picker (with last-paid USD for auto-fill) ──
        function loadSponsorOptions(cb) {
            if (sponsorOptionsReady) { if (cb) cb(); return; }
            $.get('/admin/sponsors/renewal-form-options', function(res) {
                sponsorOptionsData = res.sponsors || [];
                var html = '<option value="">— Select sponsor —</option>';
                sponsorOptionsData.forEach(function(s) {
                    html += '<option value="' + s.id + '">' + $('<span>').text(s.name).html() + '</option>';
                });
                $('#rfSponsorSelect').html(html);
                sponsorOptionsReady = true;
                if (cb) cb();
            }).fail(function() {
                if (cb) cb();
            });
        }

        // Pastikan sponsor tertentu ada & terpilih di dropdown (mis. saat dibuka dari baris)
        function selectSponsorOption(id, name) {
            if ($('#rfSponsorSelect option[value="' + id + '"]').length === 0) {
                $('#rfSponsorSelect').append('<option value="' + id + '">' + $('<span>').text(name || '').html() + '</option>');
            }
            $('#rfSponsorSelect').val(String(id));
        }

        function lastUsdFor(id) {
            for (var i = 0; i < sponsorOptionsData.length; i++) {
                if (parseInt(sponsorOptionsData[i].id, 10) === parseInt(id, 10)) {
                    return sponsorOptionsData[i].last_amount_usd;
                }
            }
            return null;
        }

        function rfFormForYear(year) {
            for (var i = 0; i < renewalFormData.length; i++) {
                if (parseInt(renewalFormData[i].renewal_year, 10) === year) return renewalFormData[i];
            }
            return null;
        }

        // ── USD/IDR auto-calc for the Generate Renewal Form fields ──
        function rfSetIdr(raw) {
            var num = Math.round(parseFloat(raw));
            if (!isNaN(num) && num > 0) {
                $('#rfAmountIdr').val(num);
                $('#rfAmountIdrDisplay').val(num.toLocaleString('id-ID'));
            } else {
                $('#rfAmountIdr').val('');
                $('#rfAmountIdrDisplay').val('');
            }
            rfUpdateVatPreview();
        }
        function rfAutoFillIdr() {
            var usd  = parseFloat($('#rfAmountUsd').val());
            var rate = parseFloat($('#rfKmkRate').val());
            if (!isNaN(usd) && usd > 0 && !isNaN(rate) && rate > 0) {
                rfSetIdr(usd * rate);
            }
        }

        // Live preview Grand Total di modal ini sendiri — biar keliatan langsung
        // begitu VAT dipilih, nggak perlu submit dulu baru buka PDF buat ngecek.
        // Sembunyi total kalau VAT-nya 0% (default) atau belum ada nominal sama sekali.
        function rfUpdateVatPreview() {
            var vat = parseFloat($('#rfVatPercent').val());
            var usd = parseFloat($('#rfAmountUsd').val());
            var idr = parseFloat($('#rfAmountIdr').val());
            if (!vat || vat <= 0 || (isNaN(usd) && isNaN(idr))) {
                $('#rfVatPreview').hide();
                return;
            }
            var parts = [];
            if (!isNaN(idr) && idr > 0) parts.push('IDR ' + Math.round(idr * (1 + vat / 100)).toLocaleString('id-ID'));
            if (!isNaN(usd) && usd > 0) parts.push('USD ' + Math.round(usd * (1 + vat / 100)).toLocaleString('id-ID'));
            if (!parts.length) {
                $('#rfVatPreview').hide();
                return;
            }
            $('#rfVatPreview').text('Grand Total (incl. ' + vat + '% VAT): ' + parts.join(' · ')).show();
        }

        $('#rfAmountUsd').on('input', function() { rfAutoFillIdr(); rfUpdateVatPreview(); });
        $('#rfKmkRate').on('input', rfAutoFillIdr);
        $('#rfVatPercent').on('change', rfUpdateVatPreview);
        $('#rfAmountIdrDisplay').on('input', function() {
            var raw = $(this).val().replace(/\./g, '').replace(/,/g, '');
            $('#rfAmountIdr').val(raw);
            rfUpdateVatPreview();
        }).on('blur', function() {
            var raw = $(this).val().replace(/\./g, '').replace(/,/g, '');
            var num = parseInt(raw, 10);
            if (!isNaN(num) && num > 0) {
                $(this).val(num.toLocaleString('id-ID'));
                $('#rfAmountIdr').val(num);
                rfUpdateVatPreview();
            }
        });

        function fetchRfKmkRate() {
            $('#rfKmkRate').val('').attr('placeholder', 'Loading...');
            $.get('/admin/sponsors/kmk-rate', function(res) {
                if (res.success && res.rate) {
                    $('#rfKmkRate').val(res.rate);
                    rfAutoFillIdr();
                } else {
                    $('#rfKmkRate').attr('placeholder', 'Failed to fetch — enter manually');
                }
            }).fail(function() {
                $('#rfKmkRate').attr('placeholder', 'Failed to fetch — enter manually');
            });
        }
        $('#btnRefreshRfKmk').on('click', fetchRfKmkRate);

        function fetchNextFormNumber(year) {
            $('#rfFormNumber').val('').attr('placeholder', 'Loading...');
            $('#rfFormNumberHint').text('');
            $.get('/admin/sponsors/next-form-number', { year: year }, function(res) {
                if (res.next) {
                    $('#rfFormNumber').attr('placeholder', res.next);
                    $('#rfFormNumberHint').text('Suggested: ' + res.next + ' (leave blank for auto)');
                }
            }).fail(function() {
                $('#rfFormNumber').attr('placeholder', year + 'DMC1');
            });
        }

        // Isi ulang field billing contact dari sponsor yang sedang dibuka (baik saat generate
        // baru maupun edit form — kontak melekat ke sponsor, bukan form). Kalau sponsor belum
        // punya billing contact, diisi dari PIC (from_pic).
        function fillPicFields() {
            var b = billingData || {};
            $('#rfBillingSalutation').val(b.salutation || '');
            $('#rfBillingName').val(b.name || '');
            $('#rfBillingTitle').val(b.title || '');
            $('#rfBillingEmail').val(b.email || '');
            $('#rfBillingPhone').val(b.phone || '');
            $('#rfBillingFromPic').toggle(!!b.from_pic);
        }

        // Reset the empty Generate form for a fresh year (form number + KMK + auto USD)
        function prefillRenewalForm(year) {
            rfEditMode = false;
            $('#rfSubmitBtn').html('<i class="fas fa-file-signature mr-1"></i> Generate Renewal Form');
            // USD auto dari nominal terakhir sponsor ini bayar (history renewed terakhir).
            var lastUsd = lastUsdFor($('#followupSponsorId').val());
            if (lastUsd && parseFloat(lastUsd) > 0) {
                $('#rfAmountUsd').val(parseFloat(lastUsd));
                $('#rfUsdHint').text('Auto-filled from last payment: USD ' + Number(lastUsd).toLocaleString('id-ID') + ' (editable)');
            } else {
                $('#rfAmountUsd').val('');
                $('#rfUsdHint').text('No payment history yet — enter manually.');
            }
            $('#rfAmountIdr').val('');
            $('#rfAmountIdrDisplay').val('');
            $('#rfKmkNumber').val('');
            $('#rfVatPercent').val('0');
            $('#rfVatPreview').hide();
            $('#rfGeneratedAt').val(new Date().toISOString().slice(0, 10));
            $('#rfNotes').val('');
            fillPicFields();
            fetchNextFormNumber(year);
            fetchRfKmkRate(); // IDR ter-recalc dari USD × KMK begitu rate masuk
        }

        // Buka form Generate dalam mode edit, prefilled dari renewal form yang sudah
        // ada untuk tahun terpilih — dipakai saat admin sadar ada input yang perlu
        // dibetulkan (regenerate).
        function enterRenewalFormEditMode() {
            var year = rfCurrentYear();
            var form = rfFormForYear(year);
            if (!form) return;

            rfEditMode = true;
            $('#renewalFormGenerated').hide();
            $('#renewalFormForm').show();

            $('#rfFormNumber').val(form.form_number || '');
            $('#rfFormNumberHint').text('');
            $('#rfKmkRate').val(form.kmk_rate || '');
            $('#rfKmkNumber').val(form.kmk_number || '');
            $('#rfGeneratedAt').val(form.generated_at_iso || new Date().toISOString().slice(0, 10));
            $('#rfAmountUsd').val(form.amount_usd || '');
            rfSetIdr(form.amount_idr || '');
            $('#rfUsdHint').text('');
            $('#rfVatPercent').val(form.vat_percent ? String(parseInt(form.vat_percent, 10)) : '0');
            rfUpdateVatPreview(); // rfSetIdr() di atas jalan sebelum VAT ke-set, refresh manual
            $('#rfNotes').val(form.notes || '');
            fillPicFields();
            $('#rfSubmitBtn').html('<i class="fas fa-save mr-1"></i> Update Renewal Form');
        }

        $('#rfEditBtn').on('click', enterRenewalFormEditMode);

        function renderGeneratedBox(form) {
            var sponsorId = $('#followupSponsorId').val();
            $('#rfGenNumber').text(form.form_number || '—');
            $('#rfGenDate').text(form.generated_at || '—');
            $('#rfGenBy').text(form.created_by ? ' · by ' + form.created_by : '');
            $('#rfGenKmk').text(form.kmk_rate ? 'IDR ' + Number(form.kmk_rate).toLocaleString('id-ID') + '/USD' : '—');
            $('#rfGenKmkNumber').text(form.kmk_number || '—');
            var amt = [];
            if (form.amount_usd) amt.push('USD ' + Number(form.amount_usd).toLocaleString('id-ID'));
            if (form.amount_idr) amt.push('IDR ' + Number(form.amount_idr).toLocaleString('id-ID'));
            $('#rfGenAmount').text(amt.length ? 'Value: ' + amt.join(' · ') : '');
            // VAT cuma ditampilin kalau memang diisi (> 0%) — defaultnya nggak kena VAT.
            var vat = parseFloat(form.vat_percent);
            $('#rfGenVat').text(vat > 0 ? (amt.length ? ' · ' : '') + 'VAT ' + vat + '%' : '');
            // Email terakhir ke secretariat; email_count > 1 = sudah ada update yang terkirim ulang.
            if (form.emailed_ago) {
                var emailedText = (form.email_count > 1 ? 'Latest update sent to ' : 'Sent to ')
                    + form.emailed_to + ' · ' + form.emailed_ago;
                $('#rfGenEmailed').attr('title', form.emailed_at).show().find('span').text(emailedText);
            } else {
                $('#rfGenEmailed').hide();
            }
            $('#rfPreviewBtn').attr('href', '/admin/sponsors/' + sponsorId + '/renewal-form/preview');
        }

        function renderFollowupTimeline(followups, form) {
            var html = '';

            // Renewal form milestone (Step 1)
            if (form) {
                html += '<div class="d-flex align-items-start py-2 px-2" style="gap:10px;border-bottom:1px solid #e9ecef;background:#eafaf0;border-radius:6px;margin-bottom:4px;">' +
                    '<span class="badge" style="background:#47c363;color:#fff;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas fa-file-signature"></i></span>' +
                    '<div style="flex:1;min-width:0;">' +
                    '<div style="font-size:13px;font-weight:700;color:#2d3748;">Renewal Form ' + $('<span>').text(form.form_number || '').html() + '</div>' +
                    '<div class="text-muted" style="font-size:12px;">' + (form.generated_at || '') +
                    (form.kmk_rate ? ' &middot; KMK IDR ' + Number(form.kmk_rate).toLocaleString('id-ID') + '/USD' : '') + '</div>' +
                    '</div></div>';
            }

            if (!followups || !followups.length) {
                html += '<div class="text-muted text-center py-2" style="font-size:12px;">No follow-up recorded yet for this year.</div>';
                $('#followupTimeline').html(html);
                return;
            }

            // Follow-up list: Follow Up 1 / 2 / 3 — (Date) | (PIC Name)
            followups.forEach(function(f, idx) {
                html += '<div class="d-flex align-items-start py-2 px-2" style="gap:10px;border-bottom:1px dashed #eee;">' +
                    '<span class="badge" style="background:#f39c12;color:#fff;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">' + (idx + 1) + '</span>' +
                    '<div style="flex:1;min-width:0;">' +
                    '<div style="font-size:13px;font-weight:600;color:#333;">Follow Up ' + (idx + 1) +
                    (f.confirmed ? ' <span class="badge badge-success ml-1" style="font-size:10px;"><i class="fas fa-check mr-1"></i>Confirmed Renewal</span>' : '') + '</div>' +
                    '<div style="font-size:12px;color:#555;">' + f.followed_up_at +
                    (f.created_by ? ' <span class="text-muted">| ' + $('<span>').text(f.created_by).html() + '</span>' : '') +
                    (f.channel ? ' <span class="text-muted">&middot; via ' + f.channel + '</span>' : '') + '</div>' +
                    (f.notes ? '<div class="text-muted" style="font-size:12px;">' + $('<div>').text(f.notes).html() + '</div>' : '') +
                    '</div>' +
                    '<a href="' + f.proof_url + '" target="_blank" class="btn btn-sm btn-light border" style="flex-shrink:0;" title="View proof">' +
                    '<i class="fas fa-paperclip mr-1"></i>Proof</a>' +
                    '</div>';
            });
            $('#followupTimeline').html(html);
        }

        function followupsFor(year, type) {
            return followupData.filter(function(f) {
                return parseInt(f.renewal_year, 10) === year && (f.type || 'renewal') === type;
            });
        }

        function invoiceForYear(year) {
            for (var i = 0; i < invoiceData.length; i++) {
                if (parseInt(invoiceData[i].renewal_year, 10) === year) return invoiceData[i];
            }
            return null;
        }

        // Step 3: Finance payment follow-ups after the invoice is issued, until paid.
        function renderInvoiceStep(year) {
            var inv = invoiceForYear(year);
            if (!inv) {
                $('#invoiceFollowupContent').hide();
                $('#invoiceFollowupLocked').show();
                return;
            }
            $('#invoiceFollowupLocked').hide();
            $('#invoiceFollowupContent').show();

            var esc = function(s) { return $('<span>').text(s || '').html(); };
            $('#invoiceFollowupInfo').html(
                '<i class="fas fa-file-invoice mr-1" style="color:#6777ef;"></i><strong>Invoice ' + esc(inv.invoice_number) + '</strong>' +
                (inv.invoice_date ? ' &middot; issued ' + esc(inv.invoice_date) : '') +
                ' &middot; ' + (inv.invoice_sent_date ? 'sent ' + esc(inv.invoice_sent_date) : '<span class="text-warning">not sent yet</span>') +
                ' &middot; ' + (inv.paid_date
                    ? '<span class="text-success font-weight-600"><i class="fas fa-check-circle"></i> Paid ' + esc(inv.paid_date) + '</span>'
                    : '<span class="text-danger font-weight-600">Unpaid</span>')
            );

            var items = followupsFor(year, 'invoice');
            var html = '';
            if (!items.length) {
                html = '<div class="text-muted text-center py-2" style="font-size:12px;">No invoice follow-up recorded yet.</div>';
            }
            items.forEach(function(f, idx) {
                html += '<div class="d-flex align-items-start py-2 px-2" style="gap:10px;border-bottom:1px dashed #eee;">' +
                    '<span class="badge" style="background:#6777ef;color:#fff;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">' + (idx + 1) + '</span>' +
                    '<div style="flex:1;min-width:0;">' +
                    '<div style="font-size:13px;font-weight:600;color:#333;">Invoice Follow Up ' + (idx + 1) +
                    (f.confirmed ? ' <span class="badge badge-success ml-1" style="font-size:10px;"><i class="fas fa-check mr-1"></i>Payment Received</span>' : '') + '</div>' +
                    '<div style="font-size:12px;color:#555;">' + f.followed_up_at +
                    (f.created_by ? ' <span class="text-muted">| ' + esc(f.created_by) + '</span>' : '') +
                    (f.channel ? ' <span class="text-muted">&middot; via ' + f.channel + '</span>' : '') + '</div>' +
                    (f.notes ? '<div class="text-muted" style="font-size:12px;">' + $('<div>').text(f.notes).html() + '</div>' : '') +
                    '</div>' +
                    '<a href="' + f.proof_url + '" target="_blank" class="btn btn-sm btn-light border" style="flex-shrink:0;" title="View proof">' +
                    '<i class="fas fa-paperclip mr-1"></i>Proof</a>' +
                    '</div>';
            });
            $('#invoiceFollowupTimeline').html(html);

            // Already paid → nothing left to follow up.
            $('#invoiceFollowupForm').toggle(!inv.paid_date);
        }

        // Toggle Step 1 / Step 2 based on whether a renewal form exists for the year
        // "Y-m" → "Jan 2027"
        function formatYm(ym) {
            var m = /^(\d{4})-(\d{2})$/.exec(ym || '');
            if (!m) return ym || '—';
            var names = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            return names[parseInt(m[2], 10) - 1] + ' ' + m[1];
        }

        // Start & end period under the Renewal Year field (from RenewalPeriod::periodsFor).
        function renderRenewalPeriod(year) {
            var p = periodData[year];
            var $box = $('#renewalPeriodInfo');
            if (!p) {
                $box.html('<span class="text-muted"><i class="fas fa-info-circle mr-1"></i>No contract period found for ' + year + '.</span>');
                return;
            }
            var badge = p.confirmed
                ? '<span class="badge badge-success ml-1">Confirmed contract</span>'
                : '<span class="badge badge-light ml-1" style="border:1px solid #ddd;">Proposed</span>';
            $box.html(
                '<div><span class="text-muted">Start Period:</span> <strong>' + formatYm(p.start) + '</strong></div>' +
                '<div><span class="text-muted">End Period:</span> <strong>' + formatYm(p.end) + '</strong>' + badge + '</div>'
            );
        }

        function refreshRenewalUI() {
            var year = rfCurrentYear();
            var form = rfFormForYear(year);
            var yearFollowups = followupsFor(year, 'renewal');
            renderRenewalPeriod(year);
            renderInvoiceStep(year);

            if (form) {
                renderGeneratedBox(form);
                $('#renewalFormGenerated').show();
                $('#renewalFormForm').hide();
                $('#followupLocked').hide();
                $('#followupContent').show();
            } else {
                $('#renewalFormGenerated').hide();
                $('#renewalFormForm').show();
                prefillRenewalForm(year);
                $('#followupContent').hide();
                $('#followupLocked').show();
            }
            renderFollowupTimeline(yearFollowups, form);
        }

        function loadRenewalData(sponsorId) {
            $('#followupTimeline').html('<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $.get('/admin/sponsors/' + sponsorId + '/followups', function(res) {
                followupData    = res.followups || [];
                renewalFormData = res.renewalForms || [];
                invoiceData     = res.invoices || [];
                billingData     = res.billing || null;
                periodData      = res.periods || {};
                refreshRenewalUI();
            }).fail(function() {
                followupData = [];
                periodData = {};
                $('#renewalPeriodInfo').empty();
                renewalFormData = [];
                invoiceData = [];
                billingData = null;
                $('#followupTimeline').html('<div class="text-center text-danger py-3" style="font-size:12px;">Failed to load renewal data.</div>');
            });
        }

        $('#renewalYear').on('change', refreshRenewalUI);

        // Ganti sponsor dari dropdown → muat ulang data & gating untuk sponsor terpilih
        $('#rfSponsorSelect').on('change', function() {
            var id = $(this).val();
            if (!id) return;
            var name = $(this).find('option:selected').text();
            $('#followupSponsorId').val(id);
            $('#followupSponsorName').text(name);
            loadRenewalData(id);
        });

        // Open Renewal Process modal
        $(document).on('click', '.followup-btn', function() {
            var id   = $(this).data('id');
            var name = $(this).data('name');
            $('#followupSponsorId').val(id);
            $('#followupSponsorName').text(name);
            // data-year: buka langsung di tahun kontrak yang dimaksud (mis. kontrak sudah renewed
            // mulai tahun depan); default tahun berjalan.
            $('#renewalYear').val($(this).data('year') || new Date().getFullYear());
            $('#followupDate').val(new Date().toISOString().slice(0, 10));
            $('#followupNotes').val('');
            $('#followupProof').val('');
            $('#followupConfirmed').prop('checked', false);
            $('#invoiceFollowupDate').val(new Date().toISOString().slice(0, 10));
            $('#invoiceFollowupNotes').val('');
            $('#invoiceFollowupProof').val('');
            $('#invoiceFollowupPaid').prop('checked', false);
            $('#followupModal').modal('show');
            // Muat daftar sponsor dulu (butuh last-paid USD), lalu pilih & muat datanya
            loadSponsorOptions(function() {
                selectSponsorOption(id, name);
                loadRenewalData(id);
            });
        });

        // Submit: Generate Renewal Form (Step 1)
        // Preview draft: kirim isian form (POST) ke tab baru — tidak menyimpan & tidak kirim email.
        $('#rfDraftPreviewBtn').on('click', function() {
            var sponsorId = $('#followupSponsorId').val();
            if (!sponsorId) return;
            var fields = {
                _token:        '{{ csrf_token() }}',
                renewal_year:  $('#renewalYear').val(),
                form_number:   $('#rfFormNumber').val(),
                kmk_rate:      $('#rfKmkRate').val(),
                kmk_number:    $('#rfKmkNumber').val(),
                amount_usd:    $('#rfAmountUsd').val(),
                amount_idr:    $('#rfAmountIdr').val(),
                vat_percent:   $('#rfVatPercent').val(),
                generated_at:  $('#rfGeneratedAt').val(),
                billing_salutation: $('#rfBillingSalutation').val(),
                billing_name:  $('#rfBillingName').val(),
                billing_title: $('#rfBillingTitle').val(),
                billing_email: $('#rfBillingEmail').val(),
                billing_phone: $('#rfBillingPhone').val(),
                notes:         $('#rfNotes').val(),
            };
            var $form = $('<form method="POST" target="_blank" style="display:none;"></form>')
                .attr('action', '/admin/sponsors/' + sponsorId + '/renewal-form/draft-preview');
            $.each(fields, function(name, value) {
                $form.append($('<input type="hidden">').attr('name', name).val(value == null ? '' : value));
            });
            $form.appendTo('body').submit().remove();
        });

        $('#renewalFormForm').on('submit', function(e) {
            e.preventDefault();
            var sponsorId = $('#followupSponsorId').val();
            $('#rfSubmitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + (rfEditMode ? 'Updating...' : 'Generating...'));
            $.ajax({
                url: '/admin/sponsors/' + sponsorId + '/renewal-form',
                method: 'POST',
                data: {
                    _token:       '{{ csrf_token() }}',
                    renewal_year: $('#renewalYear').val(),
                    form_number:  $('#rfFormNumber').val(),
                    kmk_rate:     $('#rfKmkRate').val(),
                    kmk_number:   $('#rfKmkNumber').val(),
                    amount_usd:   $('#rfAmountUsd').val(),
                    amount_idr:   $('#rfAmountIdr').val(),
                    vat_percent:  $('#rfVatPercent').val(),
                    generated_at: $('#rfGeneratedAt').val(),
                    billing_salutation: $('#rfBillingSalutation').val(),
                    billing_name:  $('#rfBillingName').val(),
                    billing_title: $('#rfBillingTitle').val(),
                    billing_email: $('#rfBillingEmail').val(),
                    billing_phone: $('#rfBillingPhone').val(),
                    notes:        $('#rfNotes').val(),
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message, 'Success', { positionClass: 'toast-top-right' });
                        loadRenewalData(sponsorId);
                    } else {
                        toastr.error(response.message, 'Error', { positionClass: 'toast-top-right' });
                    }
                },
                error: function(xhr) {
                    var msg = 'Failed to generate renewal form.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors)[0][0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    toastr.error(msg, 'Error', { positionClass: 'toast-top-right' });
                },
                complete: function() {
                    $('#rfSubmitBtn').prop('disabled', false).html(rfEditMode
                        ? '<i class="fas fa-save mr-1"></i> Update Renewal Form'
                        : '<i class="fas fa-file-signature mr-1"></i> Generate Renewal Form');
                }
            });
        });

        // Submit: Follow-up (Step 2, multipart — with proof upload)
        $('#followupForm').on('submit', function(e) {
            e.preventDefault();
            var sponsorId = $('#followupSponsorId').val();
            var formData = new FormData(this);
            formData.append('renewal_year', $('#renewalYear').val());
            formData.append('type', 'renewal');
            $('#followupSubmitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');
            $.ajax({
                url: '/admin/sponsors/' + sponsorId + '/followups',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    toastr.success(response.message, 'Success', { positionClass: 'toast-top-right' });
                    $('#followupNotes').val('');
                    $('#followupProof').val('');
                    $('#followupConfirmed').prop('checked', false);
                    loadRenewalData(sponsorId);
                },
                error: function(xhr) {
                    var msg = 'Failed to save follow-up.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors)[0][0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    toastr.error(msg, 'Error', { positionClass: 'toast-top-right' });
                },
                complete: function() {
                    $('#followupSubmitBtn').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Save Follow-up');
                }
            });
        });

        // Submit: Invoice Follow-up (Step 3, Finance, multipart — with proof upload)
        $('#invoiceFollowupForm').on('submit', function(e) {
            e.preventDefault();
            var sponsorId = $('#followupSponsorId').val();
            var formData = new FormData(this);
            formData.append('renewal_year', $('#renewalYear').val());
            formData.append('type', 'invoice');
            $('#invoiceFollowupSubmitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');
            $.ajax({
                url: '/admin/sponsors/' + sponsorId + '/followups',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    toastr.success(response.message, 'Success', { positionClass: 'toast-top-right' });
                    $('#invoiceFollowupNotes').val('');
                    $('#invoiceFollowupProof').val('');
                    $('#invoiceFollowupPaid').prop('checked', false);
                    loadRenewalData(sponsorId);
                },
                error: function(xhr) {
                    var msg = 'Failed to save invoice follow-up.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors)[0][0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    toastr.error(msg, 'Error', { positionClass: 'toast-top-right' });
                },
                complete: function() {
                    $('#invoiceFollowupSubmitBtn').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Save Invoice Follow-up');
                }
            });
        });
    </script>
@endpush
