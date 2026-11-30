{{-- Modal: Import from Data Tampung (one-off migration) --}}
<div class="modal fade" tabindex="-1" role="dialog" id="tampungImportModal">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus mr-2"></i>Import from Data Tampung</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Imports the Data Tampung list as <strong>active members</strong>. After uploading you will see a
                    preview of every row first &mdash; nothing is saved until you click <strong>Start Import</strong>.
                </p>
                <ul class="small text-muted pl-3 mb-3">
                    <li>Existing users are matched by email and phone; existing data is never overwritten.</li>
                    <li>A company with exactly the same name as a verified company copies that verified company's details.</li>
                    <li>Emails are subscribed to Mailchimp, except contacts who unsubscribed.</li>
                    <li>No approval email or WhatsApp is sent.</li>
                </ul>
                <form action="{{ route('users.tampung_import.upload') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label class="small text-muted">Select an .xlsx / .xls / .csv file</label>
                        <input type="file" name="file" class="form-control-file" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <button type="submit" class="btn btn-warning btn-block">
                        <i class="fas fa-search mr-1"></i> Upload &amp; Preview
                    </button>
                </form>
            </div>
            <div class="modal-footer bg-whitesmoke br">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <a href="{{ route('users.tampung_import.template') }}" class="btn btn-outline-primary">
                    <i class="fas fa-download mr-1"></i> Download Template
                </a>
            </div>
        </div>
    </div>
</div>
