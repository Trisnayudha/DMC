{{-- Base GA dashboard tokens & cards for the Website Analytics page (ported from the Indonesia Miner backend). --}}
    <style>
        .ga-dashboard {
            --ga-surface: #ffffff;
            --ga-text-primary: #0b0b0b;
            --ga-text-secondary: #52514e;
            --ga-text-muted: #898781;
            --ga-gridline: #e1e0d9;
            --ga-baseline: #c3c2b7;
            --ga-border: rgba(11, 11, 11, 0.10);
            --ga-series-1: #2a78d6;
            --ga-series-1-100: #cde2fb;
            --ga-series-1-150: #b7d3f6;
            --ga-good: #0ca30c;
            font-family: "Nunito", -apple-system, "Segoe UI", sans-serif;
            color: var(--ga-text-primary);
        }

        .ga-subhead {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--ga-text-secondary);
            font-size: 13px;
            margin-bottom: 16px;
        }

        .ga-updated-at {
            margin-left: auto;
            color: var(--ga-text-muted);
        }

        .ga-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--ga-good);
            flex: 0 0 auto;
            box-shadow: 0 0 0 rgba(12, 163, 12, 0.5);
            animation: ga-pulse 2s infinite;
        }

        .ga-live-dot--sm {
            width: 6px;
            height: 6px;
        }

        @keyframes ga-pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(12, 163, 12, 0.45);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(12, 163, 12, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(12, 163, 12, 0);
            }
        }

        .ga-card {
            background: var(--ga-surface);
            border: 1px solid var(--ga-border);
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(11, 11, 11, 0.04);
        }

        .ga-card-header {
            display: flex;
            align-items: baseline;
            gap: 8px;
            padding: 16px 20px 0;
        }

        .ga-card-header h4 {
            font-size: 15px;
            font-weight: 700;
            margin: 0;
            color: var(--ga-text-primary);
        }

        .ga-card-header-sub {
            font-size: 12px;
            color: var(--ga-text-muted);
        }

        .ga-card-body {
            padding: 12px 20px 20px;
        }

        .ga-stat-tile {
            padding: 20px;
        }

        .ga-stat-tile--hero {
            border-color: var(--ga-series-1-150);
        }

        .ga-stat-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--ga-text-secondary);
            margin-bottom: 6px;
        }

        .ga-stat-value {
            font-size: 40px;
            font-weight: 700;
            line-height: 1.1;
            color: var(--ga-text-primary);
            font-variant-numeric: proportional-nums;
        }

        .ga-stat-sub {
            margin-top: 6px;
            font-size: 12px;
            color: var(--ga-text-muted);
        }

        .ga-bar-list {
            display: flex;
            flex-direction: column;
            gap: 2px;
            max-height: 320px;
            overflow-y: auto;
        }

        .ga-bar-row {
            position: relative;
            /* Jangan menyusut saat list panjang di-scroll (baris jadi terpotong). */
            flex: 0 0 auto;
            border-radius: 6px;
            overflow: hidden;
            padding: 8px 10px;
        }

        .ga-bar-fill {
            position: absolute;
            inset: 0;
            width: 0;
            background: var(--ga-series-1-100);
            z-index: 0;
            transition: width .4s ease;
        }

        .ga-bar-content {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .ga-bar-label {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            color: var(--ga-text-primary);
        }

        .ga-bar-value {
            flex: 0 0 auto;
            font-size: 13px;
            font-weight: 600;
            color: var(--ga-text-secondary);
            font-variant-numeric: tabular-nums;
        }

        .ga-empty {
            color: var(--ga-text-muted);
            font-size: 13px;
            padding: 8px 10px;
        }
    </style>
