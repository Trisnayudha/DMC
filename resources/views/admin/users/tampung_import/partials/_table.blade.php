<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped mb-0" id="tampung-rows" style="font-size: 12px;">
                <thead class="thead-light">
                    <tr>
                        <th>Row</th>
                        <th>Status</th>
                        <th>Result</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Phone (saved as)</th>
                        <th>Company</th>
                        <th>Company Match</th>
                        <th>Category</th>
                        <th>Job Title</th>
                        <th>Date Register</th>
                        <th>Existing User</th>
                        <th>Mailchimp</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $index => $row)
                        @php
                            $user = $row['email_user'];
                            $template = $row['company_template'];
                            $mcEmail = $user ? strtolower(trim((string) $user->email)) : $row['email'];
                        @endphp
                        <tr data-status="{{ $row['status'] }}" data-index="{{ $index }}">
                            <td>{{ $row['row'] }}</td>
                            <td><span class="badge badge-{{ $statusClass[$row['status']] }}">{{ $row['status'] }}</span></td>
                            <td class="result-cell text-nowrap">&ndash;</td>
                            <td>{{ $row['email'] ?: $row['raw_email'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td class="text-nowrap">
                                {{ $row['phone']['fullphone'] ?? '' }}
                                @if (!$row['phone'] && $row['raw_phone'] !== '')
                                    <span class="text-danger" title="Not saved">{{ $row['raw_phone'] }}</span>
                                @endif
                            </td>
                            <td>{{ $row['company_name'] }}</td>
                            <td>
                                @if ($template)
                                    <span class="badge badge-success" title="Details copied from verified company #{{ $template->id }}">Verified</span>
                                    {{ $template->company_name }}
                                @else
                                    <span class="badge badge-light">New (unverified)</span>
                                @endif
                            </td>
                            <td>
                                @if ($template)
                                    {{ $template->company_category ?: '–' }} <small class="text-muted">(from verified)</small>
                                @elseif ($row['category_master'])
                                    {{ $row['category_master'] }}
                                @elseif ($row['category_company'] !== '')
                                    <span class="text-muted" title="Not a master category: saved only as a hint (Company Other); pick the category when verifying the company.">
                                        {{ $row['category_company'] }} <small>(not in master)</small>
                                    </span>
                                @else
                                    &ndash;
                                @endif
                            </td>
                            <td>{{ $row['job_title'] }}</td>
                            <td class="text-nowrap">{{ $row['registered_at'] ? $row['registered_at']->format('d M Y H:i') : '' }}</td>
                            <td class="text-nowrap">
                                @if ($user)
                                    #{{ $user->id }} <small class="text-muted">{{ $user->status_member ?: 'non-member' }}</small>
                                @endif
                            </td>
                            <td class="text-nowrap mailchimp-cell">{{ $mailchimp[$mcEmail] ?? ($mailchimpOk ? 'not in audience' : '?') }}</td>
                            <td class="notes-cell">{{ implode(' | ', $row['notes']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
