@extends('layouts.inspire.master')

@php
    $num = function ($n) {
        return $n === null ? '-' : number_format($n);
    };
    $pct = function ($n) {
        return $n === null ? '-' : rtrim(rtrim(number_format($n, 1), '0'), '.') . '%';
    };
    $isNotSet = function ($v) {
        return $v === null || $v === '' || $v === '(not set)';
    };
    // "speakers-section" -> "Speakers Section"
    $sectionLabel = function ($v) use ($isNotSet) {
        if ($isNotSet($v)) {
            return 'Not tracked';
        }
        return ucwords(trim(preg_replace('/[\s_-]+/', ' ', $v)));
    };
    $textOrNotSet = function ($v) use ($isNotSet) {
        return $isNotSet($v) ? 'Not tracked' : $v;
    };
    $linkTypeLabels = [
        'internal' => 'Internal page',
        'external' => 'External site',
        'anchor' => 'Same page (scroll)',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'mailto' => 'Email',
        'phone' => 'Phone',
        'tel' => 'Phone',
        'download' => 'File download',
        'button' => 'Button (no link)',
    ];
    $linkTypeLabel = function ($v) use ($isNotSet, $linkTypeLabels) {
        if ($isNotSet($v)) {
            return 'Not tracked';
        }
        $key = strtolower($v);
        return $linkTypeLabels[$key] ?? ucwords(str_replace(['-', '_'], ' ', $v));
    };
    $pageUrl = function ($menu = null) use ($periodParams) {
        $params = $periodParams;
        if ($menu !== null) {
            $params['menu'] = $menu;
        }
        return route('admin.website-analytics.index', $params);
    };

    $pagesMaxViews = max(1, collect($pages)->max('views') ?? 1);
    $ctaMaxClicks = max(1, collect($ctas)->max('clicks') ?? 1);
    $fmtShortDate = function ($date) {
        return \Carbon\Carbon::parse($date)->format('j M Y');
    };
    $periodLabel = $isCustom
        ? ($period[0] === $period[1] ? $fmtShortDate($period[0]) : $fmtShortDate($period[0]) . ' – ' . $fmtShortDate($period[1]))
        : 'last ' . $days . ' days';
@endphp

@section('content')
    <div class="content-wrapper">
        <section class="section">
            <div class="section-header">
                <h1>Website Analytics</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></div>
                    <div class="breadcrumb-item active">Website Analytics</div>
                </div>
            </div>

            <div class="section-body ga-dashboard">
                {{-- ===== FILTER BAR ===== --}}
                <div class="ga-filter-bar">
                    <div class="ga-seg" role="group" aria-label="Period">
                        @foreach ($dayOptions as $opt)
                            <a href="{{ route('admin.website-analytics.index', array_filter(['days' => $opt, 'menu' => $selectedMenu])) }}"
                                class="ga-seg-item {{ !$isCustom && $days === $opt ? 'is-active' : '' }}">{{ $opt }} days</a>
                        @endforeach
                        <button type="button" class="ga-seg-item {{ $isCustom ? 'is-active' : '' }}" id="ga-custom-toggle"
                            aria-expanded="{{ $isCustom || $dateError ? 'true' : 'false' }}" aria-controls="ga-custom-range">
                            <i class="far fa-calendar-alt"></i> Custom
                        </button>
                    </div>

                    <form method="GET" action="{{ route('admin.website-analytics.index') }}" class="ga-custom-range"
                        id="ga-custom-range" {{ $isCustom || $dateError ? '' : 'hidden' }}>
                        @if ($selectedMenu)
                            <input type="hidden" name="menu" value="{{ $selectedMenu }}">
                        @endif
                        <label for="ga-start" class="ga-filter-label">From</label>
                        <input type="date" id="ga-start" name="start" class="form-control" required
                            min="{{ $gaMinDate }}" max="{{ $today }}" value="{{ request('start', $isCustom ? $period[0] : '') }}">
                        <label for="ga-end" class="ga-filter-label">to</label>
                        <input type="date" id="ga-end" name="end" class="form-control" required
                            min="{{ $gaMinDate }}" max="{{ $today }}" value="{{ request('end', $isCustom ? $period[1] : '') }}">
                        <button type="submit" class="btn btn-primary ga-apply">Apply</button>
                    </form>

                    <form method="GET" action="{{ route('admin.website-analytics.index') }}" class="ga-page-select">
                        @foreach ($periodParams as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <label for="ga-menu" class="ga-filter-label">Page</label>
                        <select id="ga-menu" name="menu" class="form-control" onchange="this.form.submit()">
                            <option value="">All pages</option>
                            @foreach ($menuOptions as $m)
                                <option value="{{ $m }}" {{ $selectedMenu === $m ? 'selected' : '' }}>{{ $m }}</option>
                            @endforeach
                        </select>
                    </form>

                    <span class="ga-updated-at">Source: Google Analytics (GA4) &middot; refreshed every {{ $cacheMinutes }} minutes</span>
                </div>

                @if ($dateError)
                    <div class="alert alert-danger">
                        {{ $dateError }} Showing the last {{ $days }} days instead.
                    </div>
                @endif

                @if ($gaUnavailable)
                    <div class="alert alert-warning">
                        @if ($gaConfigProblem)
                            Google Analytics is not connected yet: {{ $gaConfigProblem }}
                            The service account also needs Viewer access on the GA4 property.
                        @else
                            Google Analytics data could not be loaded. Check the GA4 API credentials/connection
                            (see <code>storage/logs/laravel.log</code> for error details).
                        @endif
                    </div>
                @else
                    <div class="ga-note">
                        <i class="fas fa-info-circle"></i>
                        Page views, visitors, trends and traffic sources come from standard GA tracking.
                        CTA clicks, section views and form results only appear once event tracking is live
                        on djakarta-miningclub.com; earlier data shows as <em>Not tracked</em>,
                        and new data takes 24&ndash;48 hours to appear in GA.
                    </div>

                    @if ($selectedPage)
                        <div class="ga-page-title">
                            <a href="{{ $pageUrl() }}" class="ga-back"><i class="fas fa-arrow-left"></i> All pages</a>
                            <h2>{{ $selectedMenu }}</h2>
                            <span class="ga-card-header-sub">{{ $periodLabel }}</span>
                        </div>
                    @endif

                    {{-- ===== KPI TILES ===== --}}
                    <div class="row">
                        <div class="col-lg-3 col-md-6">
                            <div class="ga-card ga-stat-tile">
                                <div class="ga-stat-label">Page views</div>
                                <div class="ga-stat-value">{{ $num($kpi['views']) }}</div>
                                <div class="ga-stat-sub">
                                    @if ($kpi['users'] !== null)
                                        {{ $num($kpi['users']) }} visitors &middot;
                                    @endif
                                    {{ $periodLabel }}
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="ga-card ga-stat-tile">
                                <div class="ga-stat-label">CTA clicks</div>
                                <div class="ga-stat-value">{{ $num($kpi['clicks']) }}</div>
                                <div class="ga-stat-sub">total button/link clicks tracked</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="ga-card ga-stat-tile">
                                <div class="ga-stat-label">Click rate</div>
                                <div class="ga-stat-value">{{ $pct($kpi['ctr']) }}</div>
                                <div class="ga-stat-sub">CTA clicks per 100 page views</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="ga-card ga-stat-tile">
                                <div class="ga-stat-label">Form submissions</div>
                                <div class="ga-stat-value">{{ $num($kpi['form_success']) }}</div>
                                <div class="ga-stat-sub">
                                    successful &middot;
                                    <span class="{{ $kpi['form_error'] > 0 ? 'ga-text-bad' : '' }}">{{ $num($kpi['form_error']) }} failed</span>
                                    @if ($kpi['form_success_rate'] !== null)
                                        &middot; {{ $pct($kpi['form_success_rate']) }} success
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ===== TREND & PEAK TIMES ===== --}}
                    @if ($trend)
                        @include('admin.website_analytics._partials.trend')
                    @endif

                    @if (!$selectedPage)
                        {{-- ===== PERFORMANCE PER PAGE ===== --}}
                        <div class="ga-card">
                            <div class="ga-card-header">
                                <h4>Performance per page</h4>
                                <span class="ga-card-header-sub">{{ $periodLabel }} &middot; click a page to see its sections and CTAs</span>
                            </div>
                            <div class="ga-card-body">
                                <div class="ga-table-wrap">
                                    <table class="ga-table">
                                        <thead>
                                            <tr>
                                                <th>Page</th>
                                                <th class="text-right">Views</th>
                                                <th class="text-right">Visitors</th>
                                                <th class="text-right">CTA clicks</th>
                                                <th class="text-right" title="CTA clicks per 100 page views">Click rate</th>
                                                <th class="text-right">Forms OK</th>
                                                <th class="text-right">Forms failed</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($pages as $p)
                                                <tr class="ga-row-link" data-href="{{ $pageUrl($p['menu']) }}">
                                                    <td class="ga-cell-bar">
                                                        <div class="ga-cell-bar-fill" style="width: {{ round($p['views'] / $pagesMaxViews * 100) }}%"></div>
                                                        <span class="ga-cell-bar-text">{{ $p['menu'] }}</span>
                                                    </td>
                                                    <td class="text-right ga-num">{{ $num($p['views']) }}</td>
                                                    <td class="text-right ga-num">{{ $num($p['users']) }}</td>
                                                    <td class="text-right ga-num">{{ $num($p['clicks']) }}</td>
                                                    <td class="text-right ga-num">{{ $pct($p['ctr']) }}</td>
                                                    <td class="text-right ga-num">{{ $num($p['form_success']) }}</td>
                                                    <td class="text-right ga-num {{ $p['form_error'] > 0 ? 'ga-text-bad' : '' }}">{{ $num($p['form_error']) }}</td>
                                                    <td class="text-right"><a href="{{ $pageUrl($p['menu']) }}" class="ga-link">Detail <i class="fas fa-chevron-right"></i></a></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="8" class="ga-empty">No data available.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="row">
                            {{-- ===== SECTION REACH ===== --}}
                            <div class="col-lg-5 col-md-12">
                                <div class="ga-card">
                                    <div class="ga-card-header">
                                        <h4>How far visitors scroll</h4>
                                        <span class="ga-card-header-sub">sections seen</span>
                                    </div>
                                    <div class="ga-card-body">
                                        <p class="ga-hint">
                                            Share of this page's visitors who reached each section.
                                            Sections with a low percentage are rarely seen &mdash; avoid placing
                                            important CTAs there.
                                        </p>
                                        <div class="ga-bar-list ga-bar-list--tall">
                                            @forelse ($sections as $s)
                                                <div class="ga-bar-row" title="{{ $num($s['users']) }} visitors · {{ $num($s['views']) }} views">
                                                    <div class="ga-bar-fill" style="width: {{ $s['reach_rate'] ?? 0 }}%"></div>
                                                    <div class="ga-bar-content">
                                                        <span class="ga-bar-label">{{ $sectionLabel($s['section']) }}</span>
                                                        <span class="ga-bar-value">
                                                            {{ $s['reach_rate'] !== null ? $pct($s['reach_rate']) : $num($s['users']) . ' visitors' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="ga-empty">No section data for this page yet.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>

                                @if ($selectedPage['path_count'] > 1)
                                    <div class="ga-card">
                                        <div class="ga-card-header">
                                            <h4>URLs in this page</h4>
                                            <span class="ga-card-header-sub">
                                                top {{ count($selectedPage['paths']) }} of {{ $num($selectedPage['path_count']) }}
                                            </span>
                                        </div>
                                        <div class="ga-card-body ga-bar-list">
                                            @php $pathMax = max(1, collect($selectedPage['paths'])->max('views') ?? 1); @endphp
                                            @foreach ($selectedPage['paths'] as $path)
                                                <div class="ga-bar-row" title="{{ $path['path'] }}">
                                                    <div class="ga-bar-fill" style="width: {{ round($path['views'] / $pathMax * 100) }}%"></div>
                                                    <div class="ga-bar-content">
                                                        <span class="ga-bar-label">{{ $path['path'] }}</span>
                                                        <span class="ga-bar-value">{{ $num($path['views']) }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- ===== CTA ON THIS PAGE ===== --}}
                            <div class="col-lg-7 col-md-12">
                                @include('admin.website_analytics._partials.cta_table', [
                                    'title' => 'CTA clicks on this page',
                                    'subtitle' => $periodLabel,
                                    'showPage' => false,
                                ])
                            </div>
                        </div>
                    @endif

                    @if (!$selectedPage)
                        @include('admin.website_analytics._partials.cta_table', [
                            'title' => 'Top CTA clicks',
                            'subtitle' => 'all pages · ' . $periodLabel,
                            'showPage' => true,
                        ])
                    @endif

                    {{-- ===== FORMS ===== --}}
                    <div class="ga-card">
                        <div class="ga-card-header">
                            <h4>Form submissions</h4>
                            <span class="ga-card-header-sub">{{ $periodLabel }}</span>
                        </div>
                        <div class="ga-card-body">
                            <p class="ga-hint">
                                <em>Failed</em> = the visitor clicked submit but the form was not sent (e.g. a
                                validation or server error). A high failed count should be checked by the IT team.
                            </p>
                            <div class="ga-table-wrap">
                                <table class="ga-table">
                                    <thead>
                                        <tr>
                                            <th>Form</th>
                                            @if (!$selectedPage)
                                                <th>Page</th>
                                            @endif
                                            <th class="text-right">Successful</th>
                                            <th class="text-right">Failed</th>
                                            <th class="text-right">Success rate</th>
                                            <th>Failure reasons</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($forms as $f)
                                            @php
                                                $formTotal = $f['success'] + $f['error'];
                                                $formRate = $formTotal > 0 ? round($f['success'] / $formTotal * 100, 1) : null;
                                            @endphp
                                            <tr>
                                                <td>{{ $sectionLabel($f['form_name']) }}</td>
                                                @if (!$selectedPage)
                                                    <td>{{ $textOrNotSet($f['menu']) }}</td>
                                                @endif
                                                <td class="text-right ga-num">{{ $num($f['success']) }}</td>
                                                <td class="text-right ga-num {{ $f['error'] > 0 ? 'ga-text-bad' : '' }}">{{ $num($f['error']) }}</td>
                                                <td class="text-right ga-num">{{ $pct($formRate) }}</td>
                                                <td>
                                                    @foreach ($f['error_statuses'] as $status => $count)
                                                        <span class="ga-pill ga-pill--bad" title="HTTP status {{ $status }}">
                                                            {{ $isNotSet($status) ? 'unknown' : $status }} &times; {{ $num($count) }}
                                                        </span>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="ga-empty">No form submissions tracked yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection

@push('top')
    @include('admin.website_analytics._partials.styles')
    @include('admin.website_analytics._partials.page_styles')
@endpush

@push('bottom')
    @include('admin.website_analytics._partials.scripts')
@endpush
