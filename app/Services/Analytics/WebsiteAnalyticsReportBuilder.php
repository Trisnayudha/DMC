<?php

namespace App\Services\Analytics;

use Carbon\Carbon;

/**
 * Turns raw GoogleAnalyticsService rows into what the Website Analytics page shows:
 * the per-page table, section reach, CTA shares, KPI tiles and the trend block.
 * Pure array work, no API calls. No arrow functions: production runs PHP 7.4.
 */
class WebsiteAnalyticsReportBuilder
{
    /** Views per menu joined with CTA clicks & form results per menu. Key: menu name. */
    public function pageTable(array $pageViews, array $buttonClicks, array $formResults): array
    {
        $pages = [];
        foreach ($pageViews as $row) {
            $pages[$row['menu']] = array_merge($this->emptyPageRow($row['menu']), [
                'views' => $row['views'],
                'users' => $row['users'],
                'paths' => $row['paths'],
                'path_count' => $row['path_count'],
            ]);
        }

        foreach ($buttonClicks as $row) {
            if (!$this->isNotSet($row['menu'])) {
                $this->ensurePage($pages, $row['menu']);
                $pages[$row['menu']]['clicks'] += $row['clicks'];
            }
        }

        foreach ($formResults as $row) {
            if (!$this->isNotSet($row['menu'])) {
                $this->ensurePage($pages, $row['menu']);
                $pages[$row['menu']]['form_success'] += $row['success'];
                $pages[$row['menu']]['form_error'] += $row['error'];
            }
        }

        foreach ($pages as &$page) {
            $page['ctr'] = $page['views'] > 0 ? round($page['clicks'] / $page['views'] * 100, 1) : null;
        }
        unset($page);

        uasort($pages, function ($a, $b) {
            return $b['views'] <=> $a['views'];
        });

        return $pages;
    }

    public function ensurePage(array &$pages, string $menu): void
    {
        if (!isset($pages[$menu])) {
            $pages[$menu] = $this->emptyPageRow($menu);
        }
    }

    /**
     * Sections seen + reach rate (users who saw the section ÷ users who opened the page).
     * Without a selected page the rows stay per menu+section (merging across menus is meaningless).
     */
    public function sections(array $sectionViews, ?string $menu, ?array $selectedPage): array
    {
        $rows = $this->filterByMenu($sectionViews, $menu);
        $pageUsers = $selectedPage ? $selectedPage['users'] : 0;

        foreach ($rows as &$row) {
            // Capped at 100%: page users can be an approximation (max per URL).
            $row['reach_rate'] = $pageUsers > 0 ? min(100, round($row['users'] / $pageUsers * 100, 1)) : null;
        }
        unset($row);

        usort($rows, function ($a, $b) {
            return $b['users'] <=> $a['users'];
        });

        return $rows;
    }

    /** CTA clicks plus their share (%) of all clicks under the active filter. */
    public function ctas(array $buttonClicks, ?string $menu): array
    {
        $rows = $this->filterByMenu($buttonClicks, $menu);
        $total = array_sum(array_column($rows, 'clicks'));

        foreach ($rows as &$row) {
            $row['share'] = $total > 0 ? round($row['clicks'] / $total * 100, 1) : 0;
        }
        unset($row);

        usort($rows, function ($a, $b) {
            return $b['clicks'] <=> $a['clicks'];
        });

        return $rows;
    }

    /** KPI tiles for the whole website or the selected page. */
    public function kpi(array $pageViews, ?array $selectedPage, array $ctas, array $forms): array
    {
        $views = $selectedPage ? $selectedPage['views'] : array_sum(array_column($pageViews, 'views'));
        $clicks = array_sum(array_column($ctas, 'clicks'));
        $success = array_sum(array_column($forms, 'success'));
        $error = array_sum(array_column($forms, 'error'));

        return [
            'views' => $views,
            'users' => $selectedPage ? $selectedPage['users'] : null,
            'clicks' => $clicks,
            'ctr' => $views > 0 ? round($clicks / $views * 100, 1) : null,
            'form_success' => $success,
            'form_error' => $error,
            'form_success_rate' => ($success + $error) > 0 ? round($success / ($success + $error) * 100, 1) : null,
        ];
    }

    /**
     * Raw menuTrend -> totals & % change vs the previous period, chart series (previous period
     * aligned by day number), busiest hours/day and channel shares.
     */
    public function trend(array $raw): array
    {
        $periods = $raw['periods'];
        $current = $this->periodSeries($raw['daily'], $periods['current']);
        $previous = $this->periodSeries($raw['daily'], $periods['previous']);

        $views = ['current' => $this->sum($current, 'views'), 'previous' => $this->sum($previous, 'views')];
        $users = $raw['users'];
        $engagement = ['current' => $this->sum($current, 'engagement'), 'previous' => $this->sum($previous, 'engagement')];
        $dayCount = max(1, count($current));

        $avgTime = [
            'current' => $users['current'] > 0 ? $engagement['current'] / $users['current'] : null,
            'previous' => $users['previous'] > 0 ? $engagement['previous'] / $users['previous'] : null,
        ];

        return array_merge([
            'periods' => $periods,
            'views' => $views + ['change' => $this->percentChange($views['current'], $views['previous'])],
            'users' => $users + ['change' => $this->percentChange($users['current'], $users['previous'])],
            'avg_daily_views' => [
                'current' => round($views['current'] / $dayCount, 1),
                'previous' => round($views['previous'] / $dayCount, 1),
            ],
            'avg_time' => $avgTime + ['change' => $this->percentChange($avgTime['current'], $avgTime['previous'])],
            'best_day' => $this->bestDay($current),
            'chart' => [
                'labels' => array_column($current, 'date'),
                'current' => array_column($current, 'views'),
                'previous' => array_column($previous, 'views'),
                'previous_dates' => array_column($previous, 'date'),
            ],
            'channels' => $this->channelShares($raw['channels']),
        ], $this->peakTimes($raw['heatmap']));
    }

    private function bestDay(array $series): ?array
    {
        $best = null;
        foreach ($series as $point) {
            if ($point['views'] > 0 && ($best === null || $point['views'] > $best['views'])) {
                $best = $point;
            }
        }

        return $best;
    }

    /** Busiest hours / day / slot from the heatmap [day 0=Sunday..6][hour 0..23]. */
    private function peakTimes(array $heatmap): array
    {
        $hourTotals = array_fill(0, 24, 0);
        $dayTotals = array_fill(0, 7, 0);
        $peakSlot = null;
        foreach ($heatmap as $dow => $hours) {
            foreach ($hours as $hour => $count) {
                $hourTotals[$hour] += $count;
                $dayTotals[$dow] += $count;
                if ($count > 0 && ($peakSlot === null || $count > $peakSlot['views'])) {
                    $peakSlot = ['day' => $dow, 'hour' => $hour, 'views' => $count];
                }
            }
        }
        $total = array_sum($hourTotals);

        $topHours = [];
        $peakDay = null;
        if ($total > 0) {
            $sorted = $hourTotals;
            arsort($sorted);
            foreach (array_slice($sorted, 0, 3, true) as $hour => $count) {
                if ($count > 0) {
                    $topHours[] = ['hour' => $hour, 'views' => $count, 'share' => round($count / $total * 100, 1)];
                }
            }
            $peakDow = array_search(max($dayTotals), $dayTotals, true);
            $peakDay = ['day' => $peakDow, 'views' => $dayTotals[$peakDow], 'share' => round($dayTotals[$peakDow] / $total * 100, 1)];
        }

        return [
            'heatmap' => $heatmap,
            'heatmap_max' => max(1, $peakSlot ? $peakSlot['views'] : 1),
            'hour_totals' => $hourTotals,
            'top_hours' => $topHours,
            'peak_day' => $peakDay,
            'peak_slot' => $peakSlot,
        ];
    }

    private function channelShares(array $channels): array
    {
        $total = array_sum(array_column($channels, 'views'));
        foreach ($channels as &$channel) {
            $channel['share'] = $total > 0 ? round($channel['views'] / $total * 100, 1) : 0;
        }
        unset($channel);

        return $channels;
    }

    /** Complete daily series (days without data = 0) for [start, end]. */
    private function periodSeries(array $daily, array $period): array
    {
        $series = [];
        $date = Carbon::parse($period[0]);
        $end = Carbon::parse($period[1]);
        while ($date->lte($end)) {
            $key = $date->toDateString();
            $series[] = [
                'date' => $key,
                'views' => isset($daily[$key]) ? $daily[$key]['views'] : 0,
                'engagement' => isset($daily[$key]) ? $daily[$key]['engagement'] : 0,
            ];
            $date->addDay();
        }

        return $series;
    }

    private function sum(array $series, string $key)
    {
        return array_sum(array_column($series, $key));
    }

    /** % change; null when it cannot be computed (previous is 0 / empty). */
    private function percentChange($current, $previous): ?float
    {
        if ($current === null || $previous === null || $previous == 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    public function filterByMenu(array $rows, ?string $menu): array
    {
        if ($menu === null) {
            return array_values($rows);
        }

        return array_values(array_filter($rows, function ($row) use ($menu) {
            return $row['menu'] === $menu;
        }));
    }

    public function emptyPageRow(string $menu): array
    {
        return [
            'menu' => $menu,
            'views' => 0,
            'users' => 0,
            'clicks' => 0,
            'ctr' => null,
            'form_success' => 0,
            'form_error' => 0,
            'paths' => [],
            'path_count' => 0,
        ];
    }

    private function isNotSet($value): bool
    {
        return $value === null || $value === '' || $value === '(not set)';
    }
}
