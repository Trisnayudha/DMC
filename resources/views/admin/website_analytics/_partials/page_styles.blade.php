{{-- Website Analytics page styles (filter bar, tables, trend). Shared tokens live in styles.blade.php. --}}
<style>
        .ga-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px 16px;
            margin-bottom: 16px;
        }

        .ga-seg {
            display: inline-flex;
            border: 1px solid var(--ga-border);
            border-radius: 8px;
            overflow: hidden;
            background: var(--ga-surface);
        }

        .ga-seg-item {
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ga-text-secondary);
            border-right: 1px solid var(--ga-border);
        }

        .ga-seg-item:last-child {
            border-right: 0;
        }

        .ga-seg-item:hover {
            text-decoration: none;
            background: #f5f5f2;
            color: var(--ga-text-primary);
        }

        .ga-seg-item.is-active {
            background: var(--ga-series-1);
            color: #fff;
        }

        button.ga-seg-item {
            border-top: 0;
            border-bottom: 0;
            border-left: 0;
            background: transparent;
            cursor: pointer;
            line-height: inherit;
        }

        button.ga-seg-item.is-active {
            background: var(--ga-series-1);
        }

        .ga-custom-range {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }

        .ga-custom-range[hidden] {
            display: none;
        }

        .ga-custom-range input[type="date"] {
            width: auto;
            height: 36px;
            padding: 4px 10px;
        }

        .ga-apply {
            height: 36px;
            padding: 0 16px;
        }

        .ga-page-select {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }

        .ga-page-select select {
            min-width: 220px;
            height: 36px;
            padding: 4px 10px;
        }

        .ga-filter-label {
            margin: 0;
            font-size: 13px;
            font-weight: 600;
            color: var(--ga-text-secondary);
        }

        .ga-updated-at {
            margin-left: auto;
            font-size: 12px;
            color: var(--ga-text-muted);
        }

        .ga-note {
            font-size: 13px;
            color: var(--ga-text-secondary);
            background: #f4f8fd;
            border: 1px solid var(--ga-series-1-100);
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }

        .ga-note i {
            color: var(--ga-series-1);
            margin-right: 4px;
        }

        .ga-page-title {
            display: flex;
            align-items: baseline;
            gap: 12px;
            margin-bottom: 12px;
        }

        .ga-page-title h2 {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            color: var(--ga-text-primary);
        }

        .ga-back {
            font-size: 13px;
            font-weight: 600;
        }

        .ga-hint {
            font-size: 12px;
            color: var(--ga-text-muted);
            margin: 0 0 10px;
            line-height: 1.5;
        }

        .ga-bar-list--tall {
            max-height: 480px;
        }

        .ga-table-wrap {
            overflow-x: auto;
            max-height: 520px;
            overflow-y: auto;
        }

        .ga-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .ga-table th {
            position: sticky;
            top: 0;
            background: var(--ga-surface);
            z-index: 2;
            font-size: 12px;
            font-weight: 600;
            color: var(--ga-text-muted);
            text-transform: none;
            border-bottom: 1px solid var(--ga-gridline);
            padding: 8px 10px;
            white-space: nowrap;
        }

        .ga-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #f0efea;
            color: var(--ga-text-primary);
            vertical-align: middle;
        }

        .ga-table tbody tr:hover td {
            background: #fafaf7;
        }

        .ga-num {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .ga-row-link {
            cursor: pointer;
        }

        .ga-cell-bar {
            position: relative;
            min-width: 200px;
        }

        .ga-cell-bar-fill {
            position: absolute;
            top: 4px;
            bottom: 4px;
            left: 0;
            background: var(--ga-series-1-100);
            border-radius: 4px;
            z-index: 0;
        }

        .ga-cell-bar-text {
            position: relative;
            z-index: 1;
            font-weight: 600;
            padding-left: 6px;
        }

        .ga-cta-name {
            font-weight: 600;
        }

        .ga-subtext {
            display: block;
            font-size: 11px;
            color: var(--ga-text-muted);
        }

        .ga-pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f0efea;
            color: var(--ga-text-secondary);
            margin: 1px 2px 1px 0;
            white-space: nowrap;
        }

        .ga-pill--bad {
            background: #fde8e8;
            color: #b42318;
        }

        .ga-text-bad {
            color: #b42318;
            font-weight: 600;
        }

        .ga-share {
            display: flex;
            align-items: center;
            gap: 6px;
            justify-content: flex-end;
        }

        .ga-share-track {
            width: 60px;
            height: 6px;
            background: #f0efea;
            border-radius: 3px;
            overflow: hidden;
        }

        .ga-share-fill {
            height: 100%;
            background: var(--ga-series-1);
        }

        .ga-search {
            margin-left: auto;
            max-width: 220px;
            height: 30px;
            font-size: 13px;
            padding: 4px 10px;
        }

        .ga-link {
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        /* ===== Trend ===== */
        .ga-trend-head {
            margin: 8px 0 12px;
        }

        .ga-trend-head h3 {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 2px;
            color: var(--ga-text-primary);
        }

        .ga-stat-value--md {
            font-size: 30px;
        }

        .ga-change {
            font-weight: 700;
            color: var(--ga-text-secondary);
        }

        .ga-change--up {
            color: #0a7d0a;
        }

        .ga-change--down {
            color: #b42318;
        }

        .ga-chart-box {
            position: relative;
            height: 280px;
        }

        .ga-legend-swatch {
            display: inline-block;
            width: 14px;
            height: 3px;
            background: var(--ga-series-1);
            vertical-align: middle;
            margin: 0 4px 0 8px;
        }

        .ga-legend-swatch--prev {
            background: repeating-linear-gradient(90deg, var(--ga-baseline) 0 4px, transparent 4px 7px);
        }

        .ga-peak {
            padding: 10px 0;
            border-bottom: 1px solid #f0efea;
        }

        .ga-peak:first-child {
            padding-top: 0;
        }

        .ga-peak-label {
            font-size: 12px;
            color: var(--ga-text-muted);
        }

        .ga-peak-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--ga-text-primary);
            font-variant-numeric: tabular-nums;
        }

        .ga-peak-value--sm {
            font-size: 16px;
        }

        .ga-peak-list {
            padding: 6px 0 10px;
            border-bottom: 1px solid #f0efea;
            font-size: 13px;
            color: var(--ga-text-secondary);
        }

        .ga-peak-list div {
            display: flex;
            justify-content: space-between;
            padding: 2px 0;
            font-variant-numeric: tabular-nums;
        }

        .ga-hint--foot {
            margin: 10px 0 0;
        }

        .ga-heatmap-wrap {
            overflow-x: auto;
        }

        .ga-heatmap {
            width: 100%;
            border-collapse: separate;
            border-spacing: 2px;
            font-size: 11px;
        }

        .ga-heatmap th {
            font-weight: 600;
            color: var(--ga-text-muted);
            text-align: left;
            padding: 0 4px 0 0;
            white-space: nowrap;
        }

        .ga-heatmap td {
            height: 22px;
            min-width: 14px;
            border-radius: 3px;
        }
    </style>
