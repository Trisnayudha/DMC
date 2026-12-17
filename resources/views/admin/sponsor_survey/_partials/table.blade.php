<div class="card">
    <div class="card-header">
        <div>
            <h4>Survey Responses</h4>
            <p class="small text-muted mb-0">{{ number_format($responses->total()) }} response{{ $responses->total() === 1 ? '' : 's' }} found</p>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm" style="font-size:12px">
                <thead>
                    <tr>
                        <th>Last Activity</th>
                        <th>Status</th>
                        <th>Name</th>
                        <th>Company</th>
                        <th>Email</th>
                        <th>Value</th>
                        <th>Visibility</th>
                        <th>Team Support</th>
                        <th>Renewal Interest</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($responses as $response)
                        <tr>
                            <td style="white-space:nowrap">{{ $response->updated_at ? $response->updated_at->format('d M Y H:i') : '—' }}</td>
                            <td style="white-space:nowrap">
                                @if ($response->isCompleted())
                                    <span class="badge badge-success">Completed</span>
                                @else
                                    <span class="badge badge-warning">In progress</span>
                                    <div class="small text-muted mt-1">Step {{ $response->last_step ?: 1 }} of {{ \App\Models\DmcSponsorSurvey::TOTAL_STEPS }}</div>
                                @endif
                            </td>
                            <td>{{ $response->name ?: '—' }}</td>
                            <td>{{ $response->company ?: '—' }}</td>
                            <td>{{ $response->email ?: '—' }}</td>
                            <td>{{ $response->branding_value ?: '—' }}</td>
                            <td>{{ $response->brand_visibility ?: '—' }}</td>
                            <td>{{ $response->team_support ?: '—' }}</td>
                            <td style="white-space:nowrap">{{ $response->renewal_interest ?: '—' }}</td>
                            <td><a href="{{ route('admin.sponsor-surveys.show', $response->id) }}" class="btn btn-sm btn-outline-primary" style="white-space:nowrap">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No survey responses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $responses->onEachSide(1)->links('pagination::bootstrap-4') }}
    </div>
</div>
