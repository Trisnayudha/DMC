{{-- Answer counts per question. Submitted surveys only (drafts excluded); follows the search / year filter. --}}
<div class="card">
    <div class="card-header">
        <div>
            <h4>Answer Summary</h4>
            <p class="small text-muted mb-0">
                Based on {{ number_format($summary['total']) }} submitted survey{{ $summary['total'] === 1 ? '' : 's' }}{{ $search || $year ? ' matching the filter' : '' }}. In-progress drafts are not counted.
            </p>
        </div>
    </div>
    <div class="card-body">
        @if ($summary['total'] === 0)
            <p class="text-muted text-center mb-0 py-3">No submitted surveys yet.</p>
        @else
            <div class="row">
                @foreach ($summary['questions'] as $question)
                    <div class="col-lg-6 mb-4">
                        <h6 class="mb-2" style="font-size:13px">Q{{ $question['number'] }}. {{ $question['label'] }}</h6>
                        @if ($question['multi'])
                            <p class="small text-muted mb-1">Share of {{ number_format($question['answered']) }} survey{{ $question['answered'] === 1 ? '' : 's' }} that included this question; one respondent can pick several.</p>
                        @endif
                        <table class="table table-sm mb-0" style="font-size:12px">
                            <tbody>
                                @foreach ($question['rows'] as $row)
                                    @php
                                        $percent = $question['answered'] ? round($row['total'] / $question['answered'] * 100) : 0;
                                    @endphp
                                    <tr>
                                        <td style="width:38%">
                                            {{ $row['answer'] }}
                                            @if ($row['legacy'])
                                                <span class="badge badge-light ml-1" title="Option from the 2025 survey form">2025 form</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="progress" style="height:14px">
                                                <div class="progress-bar {{ $row['legacy'] ? 'bg-secondary' : 'bg-primary' }}" style="width: {{ $percent }}%"></div>
                                            </div>
                                        </td>
                                        <td class="text-right" style="width:90px;white-space:nowrap">{{ number_format($row['total']) }} ({{ $percent }}%)</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
