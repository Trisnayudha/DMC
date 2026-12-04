<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\GoogleAnalyticsService;
use App\Services\Analytics\WebsiteAnalyticsReportBuilder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Menu "Website Analytics": djakarta-miningclub.com performance per page (menu), sections seen,
 * CTA buttons clicked and form submit results, read from GA4 for the marketing team.
 *
 * GA data is fetched once per date range for all menus (4 API calls, cached 30 minutes) and then
 * filtered per menu in PHP, so switching pages does not add API calls. Read-only: no DB writes.
 * No arrow functions / PHP 8 syntax: production runs PHP 7.4.
 */
class WebsiteAnalyticsController extends Controller
{
    private const DAY_OPTIONS = [7, 30, 90];
    private const CACHE_MINUTES = 30;
    private const MAX_VISITOR_LOOKUPS = 10;
    // Max custom range; the trend report fetches 2x the range (period + comparison).
    private const MAX_CUSTOM_DAYS = 366;
    // Earliest date the GA4 Data API accepts.
    private const GA_MIN_DATE = '2015-08-14';

    /** @var GoogleAnalyticsService */
    private $ga;

    /** @var WebsiteAnalyticsReportBuilder */
    private $report;

    public function __construct(GoogleAnalyticsService $ga, WebsiteAnalyticsReportBuilder $report)
    {
        $this->ga = $ga;
        $this->report = $report;
    }

    public function index(Request $request)
    {
        $filter = $this->resolvePeriod($request);
        $period = $filter['period'];
        $menu = trim((string) $request->query('menu', ''));
        $menu = $menu !== '' ? $menu : null;

        $raw = $this->fetchRawReports($period);
        $gaUnavailable = $raw['pageViews'] === null && $raw['sectionViews'] === null
            && $raw['buttonClicks'] === null && $raw['formResults'] === null;
        $raw = array_map(function ($rows) {
            return $rows ?? [];
        }, $raw);

        $pages = $this->report->pageTable($raw['pageViews'], $raw['buttonClicks'], $raw['formResults']);
        $menuOptions = array_keys($pages);
        sort($menuOptions);
        if ($menu !== null) {
            $this->report->ensurePage($pages, $menu);
        }
        $pages = $this->withUniqueVisitors($pages, $period, $menu);
        $selectedPage = $menu !== null ? $pages[$menu] : null;

        $ctas = $this->report->ctas($raw['buttonClicks'], $menu);
        $forms = $this->report->filterByMenu($raw['formResults'], $menu);
        $rawTrend = $gaUnavailable ? null : $this->fetchTrend($filter['trend'], $menu);

        return view('admin.website_analytics.index', [
            'days' => $filter['days'],
            'period' => $period,
            'isCustom' => $filter['custom'],
            'periodParams' => $filter['params'],
            'dateError' => $filter['error'],
            'gaMinDate' => self::GA_MIN_DATE,
            'today' => now()->toDateString(),
            'dayOptions' => self::DAY_OPTIONS,
            'selectedMenu' => $menu,
            'menuOptions' => $menuOptions,
            'gaUnavailable' => $gaUnavailable,
            'gaConfigProblem' => $gaUnavailable ? $this->ga->configurationProblem() : null,
            'kpi' => $this->report->kpi($raw['pageViews'], $selectedPage, $ctas, $forms),
            'pages' => array_values($pages),
            'selectedPage' => $selectedPage,
            'sections' => $this->report->sections($raw['sectionViews'], $menu, $selectedPage),
            'ctas' => $ctas,
            'forms' => $forms,
            'trend' => $rawTrend ? $this->report->trend($rawTrend) : null,
            'cacheMinutes' => self::CACHE_MINUTES,
        ]);
    }

    /** The 4 period-wide reports, each cached separately (null = GA unavailable). */
    private function fetchRawReports(array $period): array
    {
        $key = $period[0] . '_' . $period[1];
        $ga = $this->ga;

        return [
            'pageViews' => $this->remember('pageviews_' . $key, function () use ($ga, $period) {
                return $ga->pageViewsByMenu($period);
            }),
            'sectionViews' => $this->remember('sections_' . $key, function () use ($ga, $period) {
                return $ga->sectionViews($period);
            }),
            'buttonClicks' => $this->remember('buttons_' . $key, function () use ($ga, $period) {
                return $ga->buttonClicks($period);
            }),
            'formResults' => $this->remember('forms_' . $key, function () use ($ga, $period) {
                return $ga->formResults($period);
            }),
        ];
    }

    /**
     * Users per menu from pageViewsByMenu = max per URL (approximation). For multi-URL menus
     * (e.g. News Detail) that is far below the real number, so ask GA for the unique count.
     * Limited to the top 10 multi-URL menus (+ the selected one) to keep API calls low.
     */
    private function withUniqueVisitors(array $pages, array $period, ?string $menu): array
    {
        $key = $period[0] . '_' . $period[1];
        $ga = $this->ga;
        $lookups = 0;

        foreach ($pages as $name => $page) {
            if ($page['path_count'] <= 1) {
                continue;
            }
            if (++$lookups > self::MAX_VISITOR_LOOKUPS && $name !== $menu) {
                continue;
            }
            $visitors = $this->remember('visitors_' . $key . '_' . md5($name), function () use ($ga, $period, $name) {
                return $ga->menuVisitors($period, $name);
            });
            if ($visitors !== null) {
                $pages[$name]['users'] = $visitors;
            }
        }

        return $pages;
    }

    /** Trend (this vs previous period, daily chart, busy hours, sources) for the menu / whole site. */
    private function fetchTrend(array $periods, ?string $menu): ?array
    {
        $ga = $this->ga;
        $key = 'trend_' . implode('_', $periods['current']) . '_' . implode('_', $periods['previous'])
            . '_' . md5($menu ?? '__all__');

        return $this->remember($key, function () use ($ga, $periods, $menu) {
            return $ga->menuTrend($periods['current'], $periods['previous'], $menu);
        });
    }

    /**
     * Cache wrapper. A null result (GA unreachable) is not cached, so the page recovers on the
     * next load once the credentials/connection are fixed instead of waiting 30 minutes.
     */
    private function remember(string $key, callable $callback)
    {
        $cacheKey = 'dmc_ga4_website_' . $key;
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $value = $callback();
        if ($value !== null) {
            Cache::put($cacheKey, $value, now()->addMinutes(self::CACHE_MINUTES));
        }

        return $value;
    }

    /**
     * Period from the query string: ?start=Y-m-d&end=Y-m-d (custom) or ?days=7|30|90 (preset).
     *
     * Preset N days: main data = N days ago to today; trend = N full days up to yesterday vs the
     * N days before. Custom: main data & trend = exactly the chosen range, compared with a range
     * of the same length right before it. An invalid custom range falls back to 30 days + error.
     */
    private function resolvePeriod(Request $request): array
    {
        $startRaw = trim((string) $request->query('start', ''));
        $endRaw = trim((string) $request->query('end', ''));
        $error = null;

        if ($startRaw !== '' || $endRaw !== '') {
            $custom = $this->customPeriod($startRaw, $endRaw);
            if (is_array($custom)) {
                return $custom;
            }
            $error = $custom;
        }

        $today = now()->startOfDay();
        $days = (int) $request->query('days', 30);
        if (!in_array($days, self::DAY_OPTIONS, true)) {
            $days = 30;
        }

        return [
            'custom' => false,
            'days' => $days,
            'period' => [$today->copy()->subDays($days)->toDateString(), $today->toDateString()],
            'trend' => [
                'current' => [$today->copy()->subDays($days)->toDateString(), $today->copy()->subDay()->toDateString()],
                'previous' => [$today->copy()->subDays($days * 2)->toDateString(), $today->copy()->subDays($days + 1)->toDateString()],
            ],
            'params' => ['days' => $days],
            'error' => $error,
        ];
    }

    /** Valid custom range -> period array; invalid -> error message string. */
    private function customPeriod(string $startRaw, string $endRaw)
    {
        $start = $this->parseDate($startRaw);
        $end = $this->parseDate($endRaw);
        if (!$start || !$end) {
            return 'Please pick both a start date and an end date.';
        }
        if ($start->gt($end)) {
            $swap = $start;
            $start = $end;
            $end = $swap;
        }

        $length = $start->diffInDays($end) + 1;
        $gaMin = Carbon::parse(self::GA_MIN_DATE);
        if ($end->gt(now()->startOfDay())) {
            return 'The end date cannot be in the future.';
        }
        if ($start->lt($gaMin)) {
            return 'Google Analytics has no data before ' . $gaMin->format('j M Y') . '.';
        }
        if ($length > self::MAX_CUSTOM_DAYS) {
            return 'The date range can be at most ' . self::MAX_CUSTOM_DAYS . ' days.';
        }

        $range = [$start->toDateString(), $end->toDateString()];

        return [
            'custom' => true,
            'days' => null,
            'period' => $range,
            'trend' => [
                'current' => $range,
                'previous' => [
                    $start->copy()->subDays($length)->toDateString(),
                    $start->copy()->subDay()->toDateString(),
                ],
            ],
            'params' => ['start' => $range[0], 'end' => $range[1]],
            'error' => null,
        ];
    }

    /** A valid Y-m-d -> Carbon (start of day), otherwise null. */
    private function parseDate(string $value): ?Carbon
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$date || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date->startOfDay();
    }
}
