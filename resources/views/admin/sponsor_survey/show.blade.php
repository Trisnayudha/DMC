@extends('layouts.inspire.master')

@section('content')
@php
    $questions = \App\Models\DmcSponsorSurvey::CHOICE_QUESTIONS;
    // Q4 is a list; NULL = submitted before Q4 existed, [] = nothing selected
    $benefits = $storesNewAnswers && is_array($response->benefits_used)
        ? (count($response->benefits_used) ? '• ' . implode("\n• ", $response->benefits_used) : 'None selected')
        : null;
    $sections = [
        'Respondent' => [
            'Name' => $response->name,
            'Company' => $response->company,
            'Email' => $response->email,
        ],
        'Feedback' => [
            'Q1. ' . $questions['program_familiarity'][1] => $response->program_familiarity,
            'Q2. ' . $questions['branding_value'][1] => $response->branding_value,
            'Q3. ' . $questions['brand_visibility'][1] => $response->brand_visibility,
            'Q4. Sponsorship benefits utilized' => $benefits,
            'Q5. ' . $questions['team_support'][1] => $response->team_support,
            'Q6. ' . $questions['renewal_interest'][1] => $response->renewal_interest,
            'Q7. Reasons for renewing / not renewing' => $storesNewAnswers ? $response->renewal_reason : null,
            'Q8. Suggestions for improvement' => $response->improvement_suggestion,
        ],
    ];
@endphp
<div class="content-wrapper"><section class="section">
    <div class="section-header">
        <h1>Sponsor Survey Response</h1>
        <div class="section-header-breadcrumb">
            <div class="breadcrumb-item"><a href="{{ route('admin.sponsor-surveys.index') }}">Sponsor Survey</a></div>
            <div class="breadcrumb-item active">Response #{{ $response->id }}</div>
        </div>
    </div>
    <div class="section-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap:10px">
            <div>
                <h4 class="mb-1">
                    {{ $response->name ?: 'Unnamed respondent' }}
                    @if ($response->isCompleted())
                        <span class="badge badge-success align-middle ml-1" style="font-size:11px">Completed</span>
                    @else
                        <span class="badge badge-warning align-middle ml-1" style="font-size:11px">In progress &middot; step {{ $response->last_step ?: 1 }} of {{ \App\Models\DmcSponsorSurvey::TOTAL_STEPS }}</span>
                    @endif
                </h4>
                <div class="text-muted small">
                    {{ $response->company ?: '—' }} &middot;
                    @if ($response->isCompleted())
                        Submitted {{ optional($response->completed_at ?: $response->created_at)->format('d M Y H:i') ?: '—' }}
                    @else
                        Started {{ optional($response->created_at)->format('d M Y H:i') ?: '—' }} &middot; Last saved {{ optional($response->updated_at)->format('d M Y H:i') ?: '—' }}
                    @endif
                </div>
            </div>
            <a href="{{ route('admin.sponsor-surveys.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1"></i>Back to responses</a>
        </div>
        @foreach ($sections as $heading => $fields)
            <div class="card"><div class="card-header"><h4>{{ $heading }}</h4></div>
                <div class="card-body py-2"><dl class="row mb-0">
                    @foreach ($fields as $label => $value)
                        <dt class="col-md-4 text-muted py-2" style="font-size:12px">{{ $label }}</dt>
                        <dd class="col-md-8 py-2 mb-0" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ trim((string) $value) !== '' ? $value : '—' }}</dd>
                    @endforeach
                </dl></div>
            </div>
        @endforeach
        @unless ($storesNewAnswers)
            <p class="small text-muted">Q4 and Q7 will show here once the 2026_12_22 migration has run.</p>
        @endunless
    </div>
</section></div>
@endsection
