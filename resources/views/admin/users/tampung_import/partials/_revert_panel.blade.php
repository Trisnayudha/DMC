<div class="card">
    <div class="card-header">
        <h4>{{ $total }} imported row(s) can be reverted</h4>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-2">Revert only undoes what this import changed, and only where nothing has changed since:</p>
        <ul class="small text-muted pl-3 mb-3">
            <li>Users <strong>created</strong> by the import are deleted (with their profile and company) only if they were not edited,
                have no password, and are not used anywhere else (events, tickets, logins, &hellip;). Otherwise they are kept.</li>
            <li>For users that <strong>already existed</strong>, each field goes back to its old value only if it still holds the imported value.</li>
            <li>Emails are removed from Mailchimp only if the import added them and the membership was reverted.</li>
            <li>Everything that is kept is listed with the reason. Verified companies used as the source are never changed.</li>
        </ul>

        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-danger" id="start-revert" disabled>
                <i class="fas fa-undo mr-1"></i> Revert
            </button>
            <span class="ml-3 small" id="revert-status">Loading the revert plan&hellip;</span>
        </div>
    </div>
</div>
