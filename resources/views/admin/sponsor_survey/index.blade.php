@extends('layouts.inspire.master')

@section('content')
<div class="content-wrapper">
    <section class="section">
        <div class="section-header">
            <h1>Sponsor Survey</h1>
            <div class="section-header-breadcrumb"><div class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></div><div class="breadcrumb-item active">Sponsor Survey</div></div>
        </div>
        <div class="section-body">
            <div class="card"><div class="card-body pb-0">@include('admin.sponsor_survey._partials.filters')</div></div>
            @include('admin.sponsor_survey._partials.summary')
            @include('admin.sponsor_survey._partials.table')
        </div>
    </section>
</div>
@endsection
