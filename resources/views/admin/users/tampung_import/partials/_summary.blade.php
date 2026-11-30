
<div class="card">
    <div class="card-header">
        <h4>Preview &mdash; {{ count($rows) }} rows in file</h4>
        <div class="card-header-action">
            @if ($revertable)
                <a href="{{ route('users.tampung_import.revert', $token) }}" class="btn btn-sm btn-outline-danger mr-1">
                    <i class="fas fa-undo mr-1"></i> Revert this import ({{ $revertable }})
                </a>
            @endif
            <a href="{{ route('users.tampung_import.report', $token) }}" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-excel mr-1"></i> Download Report
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex flex-wrap mb-3" id="status-filters">
            <button type="button" class="btn btn-sm btn-dark mr-1 mb-1 status-filter active" data-status="">
                All <span class="badge badge-light">{{ count($rows) }}</span>
            </button>
            @foreach ($actions as $status => $action)
                <button type="button" class="btn btn-sm btn-outline-{{ $statusClass[$status] === 'light' ? 'secondary' : $statusClass[$status] }} mr-1 mb-1 status-filter"
                    data-status="{{ $status }}" title="{{ $action }}" {{ $counts[$status] ? '' : 'disabled' }}>
                    {{ $status }} <span class="badge badge-light">{{ $counts[$status] }}</span>
                    <small class="d-block">{{ $action }}</small>
                </button>
            @endforeach
        </div>

        <div class="border rounded p-3 bg-light">
            <div class="form-row align-items-end">
                <div class="col-md-3">
                    <label class="small mb-1">Members to import</label>
                    <div class="h5 mb-0">{{ $toImport }} <small class="text-muted">(NEW + ACTIVATE)</small></div>
                </div>
                <div class="col-md-3">
                    <label class="small mb-1" for="max-writes">Import only the first N members (trial)</label>
                    <input type="number" min="0" class="form-control form-control-sm" id="max-writes" placeholder="Empty = all">
                </div>
                <div class="col-md-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="mailchimp-sync"
                            {{ $mailchimpOk ? 'checked' : 'disabled' }}>
                        <label class="custom-control-label small" for="mailchimp-sync">Subscribe emails to Mailchimp</label>
                    </div>
                </div>
                <div class="col-md-3 text-md-right">
                    <button type="button" class="btn btn-warning" id="start-import" {{ $toImport + $counts['ALREADY_ACTIVE'] ? '' : 'disabled' }}>
                        <i class="fas fa-play mr-1"></i> Start Import
                    </button>
                </div>
            </div>

            <div class="mt-3 d-none" id="import-progress">
                <div class="progress mb-1" style="height: 18px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: 0%"></div>
                </div>
                <div class="small" id="import-progress-text"></div>
            </div>
        </div>
    </div>
</div>
