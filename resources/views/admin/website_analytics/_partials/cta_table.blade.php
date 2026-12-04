{{--
    CTA click table for the Website Analytics page.
    Needs: $ctas, $ctaMaxClicks, $title, $subtitle, $showPage, plus the $num/$pct/$sectionLabel/
    $textOrNotSet/$linkTypeLabel/$pageUrl helpers defined in index.blade.php.
--}}
@php $ctaTableId = 'ga-cta-table-' . ($showPage ? 'all' : 'page'); @endphp
<div class="ga-card">
    <div class="ga-card-header">
        <h4>{{ $title }}</h4>
        <span class="ga-card-header-sub">{{ $subtitle }}</span>
        <input type="search" class="form-control ga-search" placeholder="Search button / section…"
            data-ga-search="{{ $ctaTableId }}">
    </div>
    <div class="ga-card-body">
        <p class="ga-hint">
            <strong>Button</strong> = the text of the button/link visitors clicked. <strong>Section</strong> = the
            part of the page where the button sits. <strong>Goes to</strong> = the type of link destination.
            <strong>Share</strong> = this button's share of all CTA clicks {{ $showPage ? 'on the website' : 'on this page' }}.
        </p>
        <div class="ga-table-wrap">
            <table class="ga-table" id="{{ $ctaTableId }}">
                <thead>
                    <tr>
                        <th>Button</th>
                        @if ($showPage)
                            <th>Page</th>
                        @endif
                        <th>Section</th>
                        <th>Goes to</th>
                        <th class="text-right">Clicks</th>
                        <th class="text-right">Visitors</th>
                        <th class="text-right">Share</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ctas as $c)
                        <tr data-search="{{ strtolower($c['button'] . ' ' . $c['section'] . ' ' . $c['menu']) }}">
                            <td><span class="ga-cta-name">{{ $textOrNotSet($c['button']) }}</span></td>
                            @if ($showPage)
                                <td>
                                    @if ($textOrNotSet($c['menu']) === 'Not tracked')
                                        Not tracked
                                    @else
                                        <a href="{{ $pageUrl($c['menu']) }}" class="ga-link">{{ $c['menu'] }}</a>
                                    @endif
                                </td>
                            @endif
                            <td>{{ $sectionLabel($c['section']) }}</td>
                            <td><span class="ga-pill">{{ $linkTypeLabel($c['link_type']) }}</span></td>
                            <td class="text-right ga-num">{{ $num($c['clicks']) }}</td>
                            <td class="text-right ga-num">{{ $num($c['users']) }}</td>
                            <td class="text-right">
                                <div class="ga-share">
                                    <div class="ga-share-track">
                                        <div class="ga-share-fill" style="width: {{ round($c['clicks'] / $ctaMaxClicks * 100) }}%"></div>
                                    </div>
                                    <span class="ga-num">{{ $pct($c['share']) }}</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showPage ? 7 : 6 }}" class="ga-empty">No CTA clicks tracked yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
