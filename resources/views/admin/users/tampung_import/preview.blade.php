@extends('layouts.inspire.master')

@section('content')
    @php
        $statusClass = [
            'NEW' => 'success', 'ACTIVATE' => 'primary', 'ALREADY_ACTIVE' => 'secondary', 'PHONE_MATCH' => 'warning',
            'REVIEW' => 'warning', 'CONFLICT' => 'danger', 'DUPLICATE' => 'light', 'INVALID' => 'danger',
        ];
        $toImport = $counts['NEW'] + $counts['ACTIVATE'];
    @endphp
    <div class="content-wrapper">
        <section class="section">
            <div class="section-header">
                <h1>Import from Data Tampung</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></div>
                    <div class="breadcrumb-item"><a href="{{ route('users') }}">Users Management</a></div>
                    <div class="breadcrumb-item active">Import from Data Tampung</div>
                </div>
            </div>

            <div class="section-body">
                @if ($committed)
                    <div class="alert alert-info">
                        This file has already been (partly) imported. Rows that were imported now show as
                        <strong>ALREADY_ACTIVE</strong>; running the import again only processes what is left.
                    </div>
                @endif
                @unless ($mailchimpOk)
                    <div class="alert alert-warning">
                        The Mailchimp audience could not be loaded, so Mailchimp subscription is disabled for this run.
                    </div>
                @endunless

                @include('admin.users.tampung_import.partials._summary')
                @include('admin.users.tampung_import.partials._table')
            </div>
        </section>
    </div>
@endsection

@include('admin.users.tampung_import.partials._scripts')
