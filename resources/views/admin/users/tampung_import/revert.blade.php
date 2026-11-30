@extends('layouts.inspire.master')

@section('content')
    <div class="content-wrapper">
        <section class="section">
            <div class="section-header">
                <h1>Revert Data Tampung Import</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item"><a href="{{ route('users') }}">Users Management</a></div>
                    <div class="breadcrumb-item"><a href="{{ route('users.tampung_import.preview', $token) }}">Import from Data Tampung</a></div>
                    <div class="breadcrumb-item active">Revert</div>
                </div>
            </div>

            <div class="section-body">
                @include('admin.users.tampung_import.partials._revert_panel')
                @include('admin.users.tampung_import.partials._revert_table')
            </div>
        </section>
    </div>
@endsection

@include('admin.users.tampung_import.partials._revert_scripts')
