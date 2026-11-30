@push('bottom')
<script>
(function () {
    var commitUrl = @json(route('users.tampung_import.commit', $token));
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var resultClass = { created: 'success', activated: 'primary', unchanged: 'secondary', skipped: 'light', failed: 'danger' };

    // Status filter
    $('#status-filters').on('click', '.status-filter', function () {
        var status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        $('#tampung-rows tbody tr').each(function () {
            $(this).toggle(!status || $(this).data('status') === status);
        });
    });

    function setProgress(done, total, text) {
        var pct = total ? Math.round(done / total * 100) : 100;
        $('#import-progress .progress-bar').css('width', pct + '%').text(pct + '%');
        $('#import-progress-text').html(text);
    }

    function showResult(r) {
        var $row = $('#tampung-rows tbody tr[data-index="' + r.index + '"]');
        var label = r.result + (r.user_id ? ' #' + r.user_id : '');
        $row.find('.result-cell').html('<span class="badge badge-' + (resultClass[r.result] || 'light') + '">' + $('<div>').text(label).html() + '</span>');
        if (r.mailchimp) {
            $row.find('.mailchimp-cell').text(r.mailchimp);
        }
        if (r.notes) {
            var $notes = $row.find('.notes-cell');
            $notes.text(($notes.text() ? $notes.text() + ' | ' : '') + r.notes);
        }
    }

    $('#start-import').on('click', function () {
        var maxWrites = parseInt($('#max-writes').val(), 10) || 0;
        var mailchimp = $('#mailchimp-sync').is(':checked');
        var question = 'Import ' + (maxWrites ? 'the first ' + maxWrites : 'all') + ' member(s) as ACTIVE'
            + (mailchimp ? ' and subscribe them to Mailchimp' : '') + '?\n\nThis writes to the live database.';
        if (!confirm(question)) {
            return;
        }

        var $btn = $(this).prop('disabled', true);
        $('#max-writes, #mailchimp-sync').prop('disabled', true);
        $('#import-progress').removeClass('d-none');

        var written = 0, counts = {};

        function summary() {
            return Object.keys(counts).map(function (k) { return k + ': ' + counts[k]; }).join(' &middot; ');
        }

        function step(offset) {
            $.ajax({
                url: commitUrl,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf },
                data: {
                    offset: offset,
                    max_writes: maxWrites ? Math.max(maxWrites - written, 0) : 0,
                    mailchimp: mailchimp ? 1 : 0
                }
            }).done(function (res) {
                res.results.forEach(function (r) {
                    counts[r.result] = (counts[r.result] || 0) + 1;
                    showResult(r);
                });
                written += res.writes;

                var limitHit = maxWrites && written >= maxWrites;
                if (res.done || limitHit) {
                    setProgress(1, 1, '<strong>Finished.</strong> ' + summary()
                        + ' &mdash; reload this page to see the updated statuses, or download the report.');
                    $('.progress-bar').removeClass('bg-warning').addClass('bg-success');
                    return;
                }
                setProgress(res.next_offset, res.total, 'Processing row ' + res.next_offset + ' of ' + res.total + '&hellip; ' + summary());
                step(res.next_offset);
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || ('Request failed (HTTP ' + xhr.status + ').');
                $('.progress-bar').removeClass('bg-warning').addClass('bg-danger');
                $('#import-progress-text').html('<span class="text-danger"><strong>Stopped:</strong> ' + $('<div>').text(msg).html()
                    + '</span> Rows already processed are saved; reload the page and click Start Import again to continue.');
                $btn.prop('disabled', false);
            });
        }

        setProgress(0, 1, 'Starting&hellip;');
        step(0);
    });
})();
</script>
@endpush
