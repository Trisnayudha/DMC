@push('bottom')
<script>
(function () {
    var planUrl = @json(route('users.tampung_import.revert_plan', $token));
    var runUrl = @json(route('users.tampung_import.revert_run', $token));
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var resultClass = { reverted: 'success', partial: 'warning', skipped: 'secondary', failed: 'danger' };
    var planned = 0, withActions = 0;

    function esc(text) {
        return $('<div>').text(text).html();
    }

    function list(items) {
        return items.length ? '<ul class="mb-0 pl-3">' + items.map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>' : '&ndash;';
    }

    function rowId(p) {
        return 'revert-row-' + p.row + '-' + p.user_id;
    }

    function loadPlan(offset) {
        $.getJSON(planUrl, { offset: offset }).done(function (res) {
            res.plans.forEach(function (p) {
                planned++;
                if (p.actions.length) { withActions++; }
                $('#revert-rows tbody').append(
                    '<tr id="' + rowId(p) + '">'
                    + '<td>' + p.row + '</td>'
                    + '<td>' + esc(p.email) + '</td>'
                    + '<td>#' + p.user_id + '</td>'
                    + '<td>' + (p.created ? 'New user' : 'Existing user') + '</td>'
                    + '<td>' + list(p.actions) + '</td>'
                    + '<td class="text-warning">' + list(p.skips) + '</td>'
                    + '<td class="result-cell">&ndash;</td>'
                    + '</tr>'
                );
            });
            if (!res.done) {
                $('#revert-status').text('Loading the revert plan… ' + planned + ' rows');
                loadPlan(res.next_offset);
                return;
            }
            $('#revert-status').text(planned + ' rows checked: ' + withActions + ' with something to revert.');
            $('#start-revert').prop('disabled', planned === 0);
        }).fail(function (xhr) {
            $('#revert-status').html('<span class="text-danger">Could not load the plan (HTTP ' + xhr.status + ').</span>');
        });
    }

    $('#start-revert').on('click', function () {
        if (!confirm('Revert this import? Users created by the import will be deleted where safe, and changed fields restored.\n\nThis writes to the live database.')) {
            return;
        }
        $(this).prop('disabled', true);
        var counts = {}, failed = 0;

        function step() {
            $.ajax({ url: runUrl, method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, data: { skip: failed } })
                .done(function (res) {
                    res.results.forEach(function (r) {
                        counts[r.status] = (counts[r.status] || 0) + 1;
                        if (r.status === 'failed') { failed++; }
                        $('#' + rowId(r) + ' .result-cell').html('<span class="badge badge-' + (resultClass[r.status] || 'light') + '">' + esc(r.status) + '</span>'
                            + (r.status === 'failed' ? '<div class="text-danger">' + esc(r.skips[r.skips.length - 1] || '') + '</div>' : ''));
                    });
                    var text = Object.keys(counts).map(function (k) { return k + ': ' + counts[k]; }).join(' · ');
                    if (res.done) {
                        $('#revert-status').html('<strong>Finished.</strong> ' + esc(text) + '. You can now fix the file and import it again.');
                        return;
                    }
                    $('#revert-status').text('Reverting… ' + text);
                    step();
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || ('Request failed (HTTP ' + xhr.status + ').');
                    $('#revert-status').html('<span class="text-danger"><strong>Stopped:</strong> ' + esc(msg) + '</span> Reload the page to continue.');
                });
        }

        $('#revert-status').text('Reverting…');
        step();
    });

    loadPlan(0);
})();
</script>
@endpush
