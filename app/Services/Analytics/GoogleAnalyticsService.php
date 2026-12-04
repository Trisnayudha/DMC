<?php

namespace App\Services\Analytics;

use Google\Analytics\Data\V1beta\Client\BetaAnalyticsDataClient;
use Google\Analytics\Data\V1beta\DateRange;
use Google\Analytics\Data\V1beta\Dimension;
use Google\Analytics\Data\V1beta\Filter;
use Google\Analytics\Data\V1beta\Filter\InListFilter;
use Google\Analytics\Data\V1beta\Filter\StringFilter;
use Google\Analytics\Data\V1beta\Filter\StringFilter\MatchType;
use Google\Analytics\Data\V1beta\FilterExpression;
use Google\Analytics\Data\V1beta\FilterExpressionList;
use Google\Analytics\Data\V1beta\Metric;
use Google\Analytics\Data\V1beta\OrderBy;
use Google\Analytics\Data\V1beta\OrderBy\MetricOrderBy;
use Google\Analytics\Data\V1beta\RunReportRequest;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads GA4 for the djakarta-miningclub.com website through the Google Analytics Data API
 * (menu "Website Analytics"): views per page (menu), section_view, cta_click and
 * form_success/form_error sent by the website's tracking script.
 *
 * Ported from the Indonesia Miner backend (same structure); only PRODUCTION_HOSTS and
 * menuPathPatterns() are DMC-specific. Every public method returns null when the credentials
 * are missing or the API call fails, so the page can show a notice instead of a fatal error.
 * No arrow functions / PHP 8 syntax: production runs PHP 7.4.
 */
class GoogleAnalyticsService
{
    /**
     * Production hostnames. The live site is served on www, the GA4 stream is registered without
     * it, so both are listed. localhost / preview / translate-proxy traffic is dropped.
     * membership.djakarta-miningclub.com is intentionally not included (separate decision).
     */
    private const PRODUCTION_HOSTS = ['djakarta-miningclub.com', 'www.djakarta-miningclub.com'];

    /**
     * pagePath regexes (RE2, anchored) left out of every report. /dmc/{year}/{slug} are news URLs
     * of the old website that now return 404 (the article lives at /news/{slug}); that traffic is
     * not counted as website performance.
     */
    private const EXCLUDED_PATHS = ['^/dmc/.*$'];

    /**
     * Null when GA is ready to be called, otherwise the reason it is not (shown on the page,
     * since nothing is logged in that case). Never exposes the key's content.
     */
    public function configurationProblem(): ?string
    {
        $credentialsPath = config('services.google_analytics.credentials_path');

        if (!config('services.google_analytics.property_id')) {
            return 'GA4_PROPERTY_ID is not set in .env.';
        }
        if (!$credentialsPath) {
            return 'GA4_CREDENTIALS_PATH is not set in .env (absolute path to the service account JSON key).';
        }
        if (!file_exists($credentialsPath)) {
            return 'The service account key file set in GA4_CREDENTIALS_PATH was not found on this server.';
        }

        return null;
    }

    private function client(): ?BetaAnalyticsDataClient
    {
        if ($this->configurationProblem() !== null) {
            return null;
        }
        $credentialsPath = config('services.google_analytics.credentials_path');

        return new BetaAnalyticsDataClient([
            'credentials' => $credentialsPath,
            // REST transport: works without ext-grpc on the server.
            'transport' => 'rest',
        ]);
    }

    private function property(): string
    {
        return 'properties/' . config('services.google_analytics.property_id');
    }

    /**
     * Path -> menu name, identical to the page_menu values the website sends (tracking doc
     * 01-tracking-landing-page-dmc.md, section 2). GA's built-in page_view does not carry
     * page_menu, so per-menu page reports group pagePath in PHP with these patterns.
     */
    public function resolveMenuName(string $path): string
    {
        $path = '/' . ltrim(strtok($path, '?#') ?: '/', '/');
        $path = rtrim($path, '/') ?: '/';

        foreach ($this->menuPathPatterns() as $menu => $pattern) {
            if (preg_match('#^' . $pattern . '$#', $path)) {
                return $menu;
            }
        }

        return $path;
    }

    /**
     * Menu -> pagePath regex (no delimiter/anchors; valid in both PCRE and GA's RE2).
     * Order matters: detail patterns must come before their listing pattern.
     * Must stay identical to the website's tracking menu table — change both together.
     */
    private function menuPathPatterns(): array
    {
        return [
            'Home' => '/',
            'Event Detail' => '/events/[^/]+/?', // before 'Our Events'
            'Our Events' => '/events(/.*)?',
            'News Detail' => '/news/[^/]+/?', // before 'News'
            'News' => '/news(/.*)?',
            'Sponsors' => '/sponsors(/.*)?',
            'Event Gallery' => '/event-gallery(/.*)?',
            'Brochure' => '/brochure(/.*)?',
            'About' => '/about(/.*)?',
            'Check Membership' => '/check-membership(/.*)?',
            'Contact' => '/contact(/.*)?',
        ];
    }

    /**
     * Listing menus whose pattern also matches their detail menu's URLs.
     * menuPathFilter() excludes the detail pattern so the two are not double-counted.
     */
    private function detailMenuExclusions(): array
    {
        return [
            'Our Events' => 'Event Detail',
            'News' => 'News Detail',
        ];
    }

    /**
     * Unique visitors of one menu (all its URLs together) in $period [start, end] (Y-m-d).
     * Used for menus with many URLs (e.g. News Detail), because totalUsers per pagePath
     * cannot be summed. A menu outside the map is matched to its exact path.
     */
    public function menuVisitors(array $period, string $menu): ?int
    {
        return $this->run('menuVisitors', function (BetaAnalyticsDataClient $client) use ($period, $menu) {
            $response = $client->runReport(
                $this->request($period)
                    ->setMetrics([$this->metric('totalUsers')])
                    ->setDimensionFilter($this->menuPathFilter($menu))
            );
            foreach ($response->getRows() as $row) {
                return (int) $row->getMetricValues()[0]->getValue();
            }

            return 0;
        });
    }

    /**
     * Trend of one menu (null = the whole website): current vs previous period, views per day,
     * busiest hours/days and traffic sources. 4 API calls.
     * $current & $previous: [start, end] (Y-m-d).
     */
    public function menuTrend(array $current, array $previous, ?string $menu): ?array
    {
        return $this->run('menuTrend', function (BetaAnalyticsDataClient $client) use ($current, $previous, $menu) {
            $periods = ['current' => $current, 'previous' => $previous];
            $filter = $this->menuPathFilter($menu);

            return [
                'periods' => $periods,
                'daily' => $this->trendDaily($client, [$previous[0], $current[1]], $filter),
                'users' => $this->trendUsers($client, $periods, $filter),
                'heatmap' => $this->trendHeatmap($client, $current, $filter),
                'channels' => $this->trendChannels($client, $current, $filter),
            ];
        });
    }

    /** Views & engagement time per day over both periods. Key: 'Y-m-d'. */
    private function trendDaily(BetaAnalyticsDataClient $client, array $period, FilterExpression $filter): array
    {
        $response = $client->runReport(
            $this->request($period)
                ->setDimensions([$this->dimension('date')])
                ->setMetrics([$this->metric('screenPageViews'), $this->metric('userEngagementDuration')])
                ->setDimensionFilter($filter)
                ->setLimit(1000)
        );

        $daily = [];
        foreach ($response->getRows() as $row) {
            $raw = $row->getDimensionValues()[0]->getValue(); // YYYYMMDD
            $date = substr($raw, 0, 4) . '-' . substr($raw, 4, 2) . '-' . substr($raw, 6, 2);
            $daily[$date] = [
                'views' => (int) $row->getMetricValues()[0]->getValue(),
                'engagement' => (float) $row->getMetricValues()[1]->getValue(),
            ];
        }

        return $daily;
    }

    /** Unique visitors per period (cannot be summed from daily numbers). */
    private function trendUsers(BetaAnalyticsDataClient $client, array $periods, FilterExpression $filter): array
    {
        $response = $client->runReport(
            (new RunReportRequest())
                ->setProperty($this->property())
                ->setDateRanges([
                    $this->dateRange($periods['current'], 'current'),
                    $this->dateRange($periods['previous'], 'previous'),
                ])
                ->setMetrics([$this->metric('totalUsers')])
                ->setDimensionFilter($filter)
        );

        $users = ['current' => 0, 'previous' => 0];
        $i = 0;
        foreach ($response->getRows() as $row) {
            $dims = $row->getDimensionValues();
            // With >1 date range GA adds a dateRange dimension holding the range name.
            $name = count($dims) > 0 ? $dims[count($dims) - 1]->getValue() : ($i === 0 ? 'current' : 'previous');
            if (isset($users[$name])) {
                $users[$name] = (int) $row->getMetricValues()[0]->getValue();
            }
            $i++;
        }

        return $users;
    }

    /** Views per day-of-week x hour: [0=Sunday..6][0..23]. */
    private function trendHeatmap(BetaAnalyticsDataClient $client, array $period, FilterExpression $filter): array
    {
        $response = $client->runReport(
            $this->request($period)
                ->setDimensions([$this->dimension('dayOfWeek'), $this->dimension('hour')])
                ->setMetrics([$this->metric('screenPageViews')])
                ->setDimensionFilter($filter)
                ->setLimit(1000)
        );

        $heatmap = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($response->getRows() as $row) {
            $dow = (int) $row->getDimensionValues()[0]->getValue();
            $hour = (int) $row->getDimensionValues()[1]->getValue();
            if ($dow >= 0 && $dow <= 6 && $hour >= 0 && $hour <= 23) {
                $heatmap[$dow][$hour] += (int) $row->getMetricValues()[0]->getValue();
            }
        }

        return $heatmap;
    }

    /** Traffic sources (default channel group). */
    private function trendChannels(BetaAnalyticsDataClient $client, array $period, FilterExpression $filter): array
    {
        $response = $client->runReport(
            $this->request($period)
                ->setDimensions([$this->dimension('sessionDefaultChannelGroup')])
                ->setMetrics([$this->metric('screenPageViews'), $this->metric('totalUsers')])
                ->setDimensionFilter($filter)
                ->setOrderBys([$this->orderByMetricDesc('screenPageViews')])
                ->setLimit(20)
        );

        $channels = [];
        foreach ($response->getRows() as $row) {
            $channels[] = [
                'channel' => $row->getDimensionValues()[0]->getValue(),
                'views' => (int) $row->getMetricValues()[0]->getValue(),
                'users' => (int) $row->getMetricValues()[1]->getValue(),
            ];
        }

        return $channels;
    }

    /**
     * Views + users per menu in $period, plus the top URLs of each menu.
     * Return: [['menu','views','users','path_count','paths' => [['path','views','users'], ...]], ...]
     */
    public function pageViewsByMenu(array $period): ?array
    {
        return $this->run('pageViewsByMenu', function (BetaAnalyticsDataClient $client) use ($period) {
            $response = $client->runReport(
                $this->request($period)
                    ->setDimensions([$this->dimension('pagePath')])
                    ->setMetrics([$this->metric('screenPageViews'), $this->metric('totalUsers')])
                    ->setDimensionFilter($this->andFilters($this->siteFilters()))
                    ->setLimit(100000)
            );

            $byMenu = [];
            foreach ($response->getRows() as $row) {
                $path = $row->getDimensionValues()[0]->getValue();
                $menu = $this->resolveMenuName($path);
                $views = (int) $row->getMetricValues()[0]->getValue();
                $users = (int) $row->getMetricValues()[1]->getValue();

                if (!isset($byMenu[$menu])) {
                    $byMenu[$menu] = ['menu' => $menu, 'views' => 0, 'users' => 0, 'paths' => []];
                }
                $byMenu[$menu]['views'] += $views;
                // totalUsers cannot be summed across pagePaths without double-counting the same
                // person; max is a safe approximation (exact for single-URL menus). Multi-URL
                // menus get their real number from menuVisitors() in the controller.
                $byMenu[$menu]['users'] = max($byMenu[$menu]['users'], $users);
                $byMenu[$menu]['paths'][] = ['path' => $path, 'views' => $views, 'users' => $users];
            }

            foreach ($byMenu as &$item) {
                usort($item['paths'], function ($a, $b) {
                    return $b['views'] <=> $a['views'];
                });
                $item['path_count'] = count($item['paths']);
                $item['paths'] = array_slice($item['paths'], 0, 15);
            }
            unset($item);

            $result = array_values($byMenu);
            usort($result, function ($a, $b) {
                return $b['views'] <=> $a['views'];
            });

            return $result;
        });
    }

    /**
     * section_view per menu & section in $period.
     * Return: [['menu','section','views','users'], ...]
     */
    public function sectionViews(array $period, ?string $menu = null): ?array
    {
        return $this->run('sectionViews', function (BetaAnalyticsDataClient $client) use ($period, $menu) {
            $response = $client->runReport(
                $this->request($period)
                    ->setDimensions([
                        $this->dimension('customEvent:page_menu'),
                        $this->dimension('customEvent:section'),
                    ])
                    ->setMetrics([$this->metric('eventCount'), $this->metric('totalUsers')])
                    ->setDimensionFilter($this->eventFilters(['section_view'], $menu))
                    ->setLimit(10000)
            );

            $rows = [];
            foreach ($response->getRows() as $row) {
                $d = $row->getDimensionValues();
                $m = $row->getMetricValues();
                $rows[] = [
                    'menu' => $d[0]->getValue(),
                    'section' => $d[1]->getValue(),
                    'views' => (int) $m[0]->getValue(),
                    'users' => (int) $m[1]->getValue(),
                ];
            }

            return $rows;
        });
    }

    /**
     * cta_click per menu, section, button & link_type in $period, most clicked first.
     * Return: [['menu','section','button','link_type','clicks','users'], ...]
     */
    public function buttonClicks(array $period, ?string $menu = null): ?array
    {
        return $this->run('buttonClicks', function (BetaAnalyticsDataClient $client) use ($period, $menu) {
            $response = $client->runReport(
                $this->request($period)
                    ->setDimensions([
                        $this->dimension('customEvent:page_menu'),
                        $this->dimension('customEvent:section'),
                        $this->dimension('customEvent:button_name'),
                        $this->dimension('customEvent:link_type'),
                    ])
                    ->setMetrics([$this->metric('eventCount'), $this->metric('totalUsers')])
                    ->setDimensionFilter($this->eventFilters(['cta_click'], $menu))
                    ->setOrderBys([$this->orderByMetricDesc('eventCount')])
                    ->setLimit(10000)
            );

            $rows = [];
            foreach ($response->getRows() as $row) {
                $d = $row->getDimensionValues();
                $m = $row->getMetricValues();
                $rows[] = [
                    'menu' => $d[0]->getValue(),
                    'section' => $d[1]->getValue(),
                    'button' => $d[2]->getValue(),
                    'link_type' => $d[3]->getValue(),
                    'clicks' => (int) $m[0]->getValue(),
                    'users' => (int) $m[1]->getValue(),
                ];
            }

            return $rows;
        });
    }

    /**
     * form_success vs form_error per form_name & menu in $period, errors split by http_status.
     * Return: [['form_name','menu','success','error','error_statuses' => [status => count]], ...]
     */
    public function formResults(array $period): ?array
    {
        return $this->run('formResults', function (BetaAnalyticsDataClient $client) use ($period) {
            $response = $client->runReport(
                $this->request($period)
                    ->setDimensions([
                        $this->dimension('eventName'),
                        $this->dimension('customEvent:form_name'),
                        $this->dimension('customEvent:page_menu'),
                        $this->dimension('customEvent:http_status'),
                    ])
                    ->setMetrics([$this->metric('eventCount')])
                    ->setDimensionFilter($this->eventFilters(['form_success', 'form_error'], null))
                    ->setLimit(10000)
            );

            $byForm = [];
            foreach ($response->getRows() as $row) {
                $d = $row->getDimensionValues();
                $formName = $d[1]->getValue();
                $menu = $d[2]->getValue();
                $status = $d[3]->getValue();
                $count = (int) $row->getMetricValues()[0]->getValue();

                $key = $formName . '|' . $menu;
                if (!isset($byForm[$key])) {
                    $byForm[$key] = ['form_name' => $formName, 'menu' => $menu, 'success' => 0, 'error' => 0, 'error_statuses' => []];
                }
                if ($d[0]->getValue() === 'form_success') {
                    $byForm[$key]['success'] += $count;
                } else {
                    $byForm[$key]['error'] += $count;
                    $byForm[$key]['error_statuses'][$status] = ($byForm[$key]['error_statuses'][$status] ?? 0) + $count;
                }
            }

            $result = array_values($byForm);
            usort($result, function ($a, $b) {
                return ($b['success'] + $b['error']) <=> ($a['success'] + $a['error']);
            });

            return $result;
        });
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Opens a client, runs $report, always closes the client. Returns null (and logs) when
     * GA is not configured or the call fails.
     */
    private function run(string $name, callable $report)
    {
        $client = $this->client();
        if (!$client) {
            return null;
        }

        try {
            return $report($client);
        } catch (Throwable $e) {
            Log::warning('GA4 ' . $name . ' failed: ' . $e->getMessage());
            return null;
        } finally {
            $client->close();
        }
    }

    private function request(array $period): RunReportRequest
    {
        return (new RunReportRequest())
            ->setProperty($this->property())
            ->setDateRanges([$this->dateRange($period)]);
    }

    /** GA date range from [start, end] (Y-m-d, inclusive). */
    private function dateRange(array $period, ?string $name = null): DateRange
    {
        $range = (new DateRange())->setStartDate($period[0])->setEndDate($period[1]);
        if ($name !== null) {
            $range->setName($name);
        }

        return $range;
    }

    private function dimension(string $name): Dimension
    {
        return (new Dimension())->setName($name);
    }

    private function metric(string $name): Metric
    {
        return (new Metric())->setName($name);
    }

    private function orderByMetricDesc(string $metric): OrderBy
    {
        return (new OrderBy())->setDesc(true)->setMetric((new MetricOrderBy())->setMetricName($metric));
    }

    /** Filters every report shares: production hosts only, excluded paths left out. */
    private function siteFilters(): array
    {
        $filters = [$this->productionHostFilter()];
        foreach (self::EXCLUDED_PATHS as $regex) {
            $filters[] = (new FilterExpression())->setNotExpression($this->pagePathRegexFilter($regex));
        }

        return $filters;
    }

    private function productionHostFilter(): FilterExpression
    {
        return (new FilterExpression())->setFilter(
            (new Filter())
                ->setFieldName('hostName')
                ->setInListFilter((new InListFilter())->setValues(self::PRODUCTION_HOSTS))
        );
    }

    private function eventNameFilter(array $eventNames): FilterExpression
    {
        $filter = (new Filter())->setFieldName('eventName');
        if (count($eventNames) === 1) {
            $filter->setStringFilter((new StringFilter())->setValue($eventNames[0]));
        } else {
            $filter->setInListFilter((new InListFilter())->setValues($eventNames));
        }

        return (new FilterExpression())->setFilter($filter);
    }

    private function eventFilters(array $eventNames, ?string $menu): FilterExpression
    {
        $filters = array_merge([$this->eventNameFilter($eventNames)], $this->siteFilters());
        if ($menu) {
            $filters[] = (new FilterExpression())->setFilter(
                (new Filter())
                    ->setFieldName('customEvent:page_menu')
                    ->setStringFilter((new StringFilter())->setValue($menu))
            );
        }

        return $this->andFilters($filters);
    }

    /** Production hosts + every URL of a menu. $menu null = the whole website. */
    private function menuPathFilter(?string $menu): FilterExpression
    {
        $filters = $this->siteFilters();
        if ($menu === null) {
            return $this->andFilters($filters);
        }

        $patterns = $this->menuPathPatterns();
        $filters[] = $this->pagePathRegexFilter(isset($patterns[$menu])
            ? '^' . $patterns[$menu] . '/?$'
            : '^' . preg_quote(rtrim($menu, '/'), null) . '/?$');

        $exclusions = $this->detailMenuExclusions();
        if (isset($exclusions[$menu])) {
            // e.g. the News pattern also matches /news/{slug}: leave News Detail out.
            $filters[] = (new FilterExpression())->setNotExpression(
                $this->pagePathRegexFilter('^' . $patterns[$exclusions[$menu]] . '/?$')
            );
        }

        return $this->andFilters($filters);
    }

    private function pagePathRegexFilter(string $regex): FilterExpression
    {
        return (new FilterExpression())->setFilter(
            (new Filter())
                ->setFieldName('pagePath')
                ->setStringFilter((new StringFilter())->setMatchType(MatchType::FULL_REGEXP)->setValue($regex))
        );
    }

    /** Joins filters with AND. */
    private function andFilters(array $filters): FilterExpression
    {
        if (count($filters) === 1) {
            return $filters[0];
        }

        return (new FilterExpression())->setAndGroup(
            (new FilterExpressionList())->setExpressions($filters)
        );
    }
}
