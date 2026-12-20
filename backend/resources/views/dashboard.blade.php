<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pintar Tani — Pemantau Pengering Benih IoT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Hallmark · genre: editorial · macrostructure: Bento Grid · theme: Garden · enrichment: none · nav: N1a · footer: Ft2 */
        /* Hallmark · pre-emit critique: P5 H5 E5 S5 R5 V5 */
        :root {
            --color-paper:        oklch(97.2% 0.011 95);
            --color-paper-2:      oklch(94.8% 0.014 95);
            --color-surface:      oklch(98.5% 0.008 95);
            --color-rule:         oklch(86.0% 0.016 95);
            --color-rule-strong:  oklch(75.0% 0.020 95);
            --color-neutral:      oklch(54.0% 0.018 110);
            --color-muted:        oklch(42.0% 0.022 125);
            --color-ink:          oklch(21.0% 0.026 145);

            --color-accent:       oklch(46.0% 0.135 148);
            --color-accent-ink:   oklch(98.0% 0.008 95);
            --color-accent-soft:  oklch(93.5% 0.032 148);
            --color-focus:        oklch(48.0% 0.155 148);

            --color-exhaust:      oklch(47.0% 0.125 225);
            --color-exhaust-soft: oklch(94.0% 0.028 225);
            --color-recirc:       oklch(54.0% 0.135 72);
            --color-recirc-soft:  oklch(95.0% 0.035 78);
            --color-hold:         oklch(48.0% 0.130 28);
            --color-hold-soft:    oklch(94.5% 0.026 28);

            --font-display: "Fraunces", Georgia, serif;
            --font-body:    "IBM Plex Sans", system-ui, -apple-system, sans-serif;
            --font-outlier: "IBM Plex Mono", ui-monospace, monospace;

            --space-3xs: 0.25rem;
            --space-2xs: 0.5rem;
            --space-xs:  0.75rem;
            --space-sm:  1rem;
            --space-md:  1.5rem;
            --space-lg:  2rem;
            --space-xl:  3rem;

            --text-xs:      0.75rem;
            --text-sm:      0.875rem;
            --text-base:    1rem;
            --text-md:      1.125rem;
            --text-lg:      1.375rem;
            --text-xl:      1.75rem;
            --text-display: clamp(1.5rem, 2.2vw + 0.85rem, 2.35rem);

            --radius-card: 12px;
            --radius-btn:  8px;
            --radius-pill: 999px;
            --rule-hair:   1px solid var(--color-rule);

            --ease-out:    cubic-bezier(0.16, 1, 0.3, 1);
            --dur-fast:    100ms;
            --dur-short:   180ms;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            overflow-x: clip;
            background-color: var(--color-paper);
            color: var(--color-ink);
            font-family: var(--font-body);
            font-size: var(--text-base);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4 {
            margin: 0;
            font-style: normal;
            font-weight: 700;
            color: var(--color-ink);
            overflow-wrap: anywhere;
            min-width: 0;
        }

        p {
            margin: 0;
        }

        /* Focus ring: instant, high contrast, zero animation */
        :focus-visible {
            outline: 2px solid var(--color-focus);
            outline-offset: 2px;
        }

        /* Layout Shell */
        .page-shell {
            max-width: 80rem;
            margin-inline: auto;
            padding-inline: clamp(1rem, 3vw, 2.25rem);
            padding-block: var(--space-md) var(--space-lg);
            display: flex;
            flex-direction: column;
            gap: var(--space-md);
        }

        /* Navigation — N1a (Wordmark + 2 actions) */
        .nav-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-sm);
            padding-bottom: var(--space-sm);
            border-bottom: var(--rule-hair);
        }

        .brand {
            display: flex;
            flex-direction: column;
            gap: var(--space-3xs);
            min-width: 0;
        }

        .brand__title {
            font-family: var(--font-display);
            font-size: var(--text-xl);
            line-height: 1.15;
            letter-spacing: -0.015em;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2xs);
        }

        .brand__mark {
            color: var(--color-accent);
            flex-shrink: 0;
        }

        .brand__sub {
            font-size: var(--text-sm);
            color: var(--color-muted);
        }

        .nav-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: var(--space-xs);
        }

        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: var(--space-2xs);
            padding: 0.4rem 0.85rem;
            border-radius: var(--radius-pill);
            border: var(--rule-hair);
            background-color: var(--color-surface);
            font-size: var(--text-xs);
            font-weight: 600;
            color: var(--color-muted);
            white-space: nowrap;
        }

        .live-pill__dot {
            width: 8px;
            height: 8px;
            border-radius: var(--radius-pill);
            background-color: var(--color-accent);
            flex-shrink: 0;
        }

        .live-pill[data-online="false"] .live-pill__dot {
            background-color: var(--color-hold);
        }

        @keyframes pulse-live {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.35; }
        }

        .live-pill[data-online="true"] .live-pill__dot {
            animation: pulse-live 2.2s var(--ease-out) infinite;
        }

        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: var(--space-2xs);
            padding: 0.45rem 0.95rem;
            border-radius: var(--radius-btn);
            border: 1px solid var(--color-rule-strong);
            background-color: var(--color-surface);
            color: var(--color-ink);
            font-family: var(--font-body);
            font-size: var(--text-xs);
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color var(--dur-short) var(--ease-out),
                        border-color var(--dur-short) var(--ease-out),
                        transform var(--dur-short) var(--ease-out);
        }

        @media (hover: hover) and (pointer: fine) {
            .btn-export:hover {
                background-color: var(--color-paper-2);
                border-color: var(--color-ink);
                transform: translateY(-1px);
            }
        }

        .btn-export:active {
            transform: translateY(0);
        }

        /* Bento Grid — Asymmetric Spans */
        .bento-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: var(--space-sm);
        }

        @media (min-width: 48rem) {
            .bento-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: var(--space-md);
            }
            .span-2 { grid-column: span 2; }
            .span-3 { grid-column: span 3; }
            .span-4 { grid-column: span 4; }
        }

        .cell {
            background-color: var(--color-surface);
            border: var(--rule-hair);
            border-radius: var(--radius-card);
            padding: var(--space-md);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: var(--space-sm);
            min-width: 0;
        }

        .cell--tinted {
            background-color: var(--color-paper-2);
        }

        .cell__head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-2xs);
        }

        .cell__kicker {
            font-size: var(--text-xs);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--color-muted);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: var(--radius-pill);
            font-size: var(--text-xs);
            font-weight: 600;
            border: var(--rule-hair);
            background-color: var(--color-paper);
            color: var(--color-muted);
            white-space: nowrap;
        }

        .badge--accent {
            background-color: var(--color-accent-soft);
            border-color: var(--color-accent);
            color: var(--color-accent);
        }

        .badge--warn {
            background-color: var(--color-recirc-soft);
            border-color: var(--color-recirc);
            color: var(--color-recirc);
        }

        /* Active Mode Hero Cell */
        .mode-display {
            display: flex;
            align-items: center;
            gap: var(--space-sm);
        }

        .mode-icon-wrap {
            width: 3rem;
            height: 3rem;
            border-radius: var(--radius-btn);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            background-color: var(--color-paper-2);
            color: var(--color-ink);
            border: var(--rule-hair);
        }

        .mode-icon-wrap[data-mode="EXHAUST"] {
            background-color: var(--color-exhaust-soft);
            color: var(--color-exhaust);
            border-color: var(--color-exhaust);
        }

        .mode-icon-wrap[data-mode="RECIRCULATE"] {
            background-color: var(--color-recirc-soft);
            color: var(--color-recirc);
            border-color: var(--color-recirc);
        }

        .mode-icon-wrap[data-mode="HOLD"] {
            background-color: var(--color-hold-soft);
            color: var(--color-hold);
            border-color: var(--color-hold);
        }

        .mode-name {
            font-family: var(--font-display);
            font-size: var(--text-display);
            line-height: 1.08;
            letter-spacing: -0.02em;
        }

        .mode-desc {
            font-size: var(--text-sm);
            color: var(--color-muted);
            max-width: 54ch;
        }

        .actuator-strip {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-sm);
            padding-top: var(--space-sm);
            border-top: var(--rule-hair);
        }

        .actuator-item__label {
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        .actuator-item__val {
            font-family: var(--font-outlier);
            font-size: var(--text-sm);
            font-weight: 600;
            color: var(--color-ink);
        }

        /* Control Console */
        .control-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: var(--space-2xs);
        }

        @media (min-width: 30rem) {
            .control-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .ctrl-btn {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.2rem;
            padding: 0.75rem 0.9rem;
            border-radius: var(--radius-btn);
            border: var(--rule-hair);
            background-color: var(--color-paper);
            color: var(--color-ink);
            font-family: var(--font-body);
            text-align: left;
            cursor: pointer;
            transition: background-color var(--dur-short) var(--ease-out),
                        border-color var(--dur-short) var(--ease-out),
                        transform var(--dur-short) var(--ease-out);
        }

        .ctrl-btn__top {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: var(--text-sm);
            font-weight: 600;
            white-space: nowrap;
        }

        .ctrl-btn__sub {
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        @media (hover: hover) and (pointer: fine) {
            .ctrl-btn:hover:not(:disabled) {
                background-color: var(--color-paper-2);
                border-color: var(--color-rule-strong);
                transform: translateY(-1px);
            }
        }

        .ctrl-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .ctrl-btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .ctrl-btn[aria-pressed="true"] {
            background-color: var(--color-accent-soft);
            border-color: var(--color-accent);
        }

        .ctrl-btn[aria-pressed="true"] .ctrl-btn__top {
            color: var(--color-accent);
        }

        .ctrl-btn[data-state="loading"] {
            opacity: 0.7;
            cursor: progress;
        }

        /* Manual test toggles (masih di dalam panel Kendali Aktuator) */
        .manual-toggles {
            display: grid;
            gap: var(--space-2xs);
        }

        .toggle-row {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            align-items: center;
            gap: var(--space-2xs);
        }

        .toggle-row__label {
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        .toggle-pair {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-2xs);
        }

        .ctrl-btn--toggle {
            align-items: center;
            text-align: center;
            padding: 0.5rem 0.65rem;
        }

        .ctrl-btn--toggle .ctrl-btn__top {
            justify-content: center;
            width: 100%;
            font-size: var(--text-xs);
        }

        .toggle-hint {
            margin: 0;
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        .ctrl-error {
            font-size: var(--text-xs);
            color: var(--color-hold);
            min-height: 1.1em;
        }

        /* Microclimate Pair Cell (Dalam vs Luar) */
        .climate-compare {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: var(--space-sm);
        }

        @media (min-width: 30rem) {
            .climate-compare {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .climate-col {
            display: flex;
            flex-direction: column;
            gap: var(--space-xs);
        }

        @media (min-width: 30rem) {
            .climate-col + .climate-col {
                padding-left: var(--space-sm);
                border-left: var(--rule-hair);
            }
        }

        .climate-col__title {
            font-size: var(--text-xs);
            font-weight: 600;
            color: var(--color-muted);
        }

        .metric-pair {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: var(--space-xs);
        }

        .metric-num {
            font-family: var(--font-outlier);
            font-variant-numeric: tabular-nums;
            font-size: var(--text-xl);
            font-weight: 600;
            line-height: 1.1;
            color: var(--color-ink);
        }

        .metric-unit {
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        .metric-meta {
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        /* Single Sensor Cells (LDR & Load Cell) */
        .single-metric {
            font-family: var(--font-outlier);
            font-variant-numeric: tabular-nums;
            font-size: var(--text-2xl, 2rem);
            font-weight: 600;
            line-height: 1.1;
            color: var(--color-ink);
        }

        /* Batch panel (v2) */
        .alert-stack { display: flex; flex-direction: column; gap: var(--space-2xs); }
        .alert { padding: 0.7rem 0.9rem; border-radius: var(--radius-btn); border: 1px solid var(--color-rule); font-size: var(--text-sm); line-height: 1.45; }
        .alert--warn { background: oklch(96.5% 0.03 78); border-color: oklch(82% 0.08 78); color: oklch(38% 0.07 60); }
        .alert--danger { background: oklch(96% 0.03 25); border-color: oklch(82% 0.09 25); color: oklch(38% 0.1 25); }
        .alert--success { background: var(--color-accent-soft); border-color: oklch(78% 0.07 148); color: oklch(32% 0.07 148); }
        .alert--info { background: var(--color-exhaust-soft); border-color: oklch(82% 0.06 225); color: oklch(34% 0.07 225); }
        .batch-grid { display: grid; grid-template-columns: 1.1fr 1fr 1fr 1fr; gap: var(--space-sm); align-items: end; }
        .field { display: flex; flex-direction: column; gap: 0.3rem; min-width: 0; }
        .field label { font-size: var(--text-xs); color: var(--color-muted); font-weight: 600; letter-spacing: 0.01em; }
        .field input, .field select, .field textarea { font: inherit; font-size: var(--text-sm); color: var(--color-ink); background: var(--color-surface); border: 1px solid var(--color-rule-strong); border-radius: 8px; padding: 0.6rem 0.7rem; min-width: 0; width: 100%; }
        .field textarea { resize: vertical; min-height: 4.2rem; }
        .btn { font: inherit; font-size: var(--text-sm); font-weight: 600; padding: 0.65rem 1rem; border-radius: 8px; border: 1px solid var(--color-rule-strong); background: var(--color-surface); color: var(--color-ink); cursor: pointer; min-height: 2.6rem; white-space: nowrap; }
        .btn:hover { background: var(--color-paper-2); }
        .btn--primary { background: var(--color-accent); color: var(--color-accent-ink); border-color: var(--color-accent); }
        .btn--primary:hover { filter: brightness(0.95); background: var(--color-accent); }
        .btn--danger { color: var(--color-hold); border-color: oklch(82% 0.07 28); background: var(--color-hold-soft); }
        .btn-row { display: flex; flex-wrap: wrap; gap: var(--space-2xs); align-items: center; }
        .batch-meta { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: var(--space-sm); margin-top: var(--space-sm); }
        .meta-block { min-width: 0; }
        .meta-label { font-size: var(--text-xs); color: var(--color-neutral); margin-bottom: 0.15rem; }
        .meta-value { font-family: var(--font-outlier); font-size: 1.05rem; color: var(--color-ink); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .meta-value--lg { font-size: 1.35rem; font-weight: 600; }
        .progress-track { height: 10px; background: oklch(90% 0.015 95); border-radius: 999px; overflow: hidden; border: 1px solid var(--color-rule); margin-top: 0.35rem; }
        .progress-fill { height: 100%; background: var(--color-accent); width: 0%; transition: width 300ms var(--ease-out); }
        .batch-finish { display: grid; grid-template-columns: 1fr 1fr 2fr auto; gap: var(--space-sm); align-items: end; margin-top: var(--space-sm); padding-top: var(--space-sm); border-top: var(--rule-hair); }
        .muted { color: var(--color-neutral); font-size: var(--text-sm); }
        .dist-bar { display: flex; height: 10px; border-radius: 999px; overflow: hidden; border: 1px solid var(--color-rule); margin-top: 0.4rem; background: oklch(92% 0.01 95); }
        .dist-bar span { display: block; height: 100%; min-width: 0; }
        .dist-legend { display: flex; flex-wrap: wrap; gap: 0.4rem 0.8rem; margin-top: 0.4rem; font-size: 0.72rem; color: var(--color-muted); font-family: var(--font-outlier); }
        .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 4px; vertical-align: middle; }
        @media (max-width: 1100px) { .batch-grid, .batch-meta, .batch-finish { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 700px) { .batch-grid, .batch-meta, .batch-finish { grid-template-columns: 1fr; } }

                /* Charts & Summary */
        .chart-wrap {
            position: relative;
            width: 100%;
            min-height: 230px;
        }

        .chart-wrap--sm {
            min-height: 140px;
        }

        .summary-list {
            display: flex;
            flex-direction: column;
            gap: var(--space-2xs);
        }

        .summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-block: 0.4rem;
            border-bottom: var(--rule-hair);
            font-size: var(--text-sm);
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-row__count {
            font-family: var(--font-outlier);
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            color: var(--color-ink);
        }

        /* Footer — Ft2 (Inline-rule single line) */
        .foot-line {
            margin-top: var(--space-xs);
            padding-top: var(--space-sm);
            border-top: var(--rule-hair);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: var(--space-xs);
            font-size: var(--text-xs);
            color: var(--color-muted);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    <div class="page-shell">
        <!-- Nav: N1a Wordmark + 2 Actions -->
        <header class="nav-bar">
            <div class="brand">
                <h1 class="brand__title">
                    <svg class="brand__mark" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M7 20h10" />
                        <path d="M10 20c5.5-2.5.8-6.4 3-10" />
                        <path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z" />
                        <path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z" />
                    </svg>
                    Pintar Tani
                </h1>
                <p class="brand__sub">Pengering Benih Cerdas · Pemantau Mikroklimat &amp; Kendali Random Forest</p>
            </div>
            <nav class="nav-actions" aria-label="Utilitas utama">
                <span id="live-badge" class="live-pill" data-online="false" aria-live="polite">
                    <span class="live-pill__dot" aria-hidden="true"></span>
                    <span id="live-text">Menghubungkan…</span>
                </span>
                <a href="/api/export-csv" class="btn-export">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    Unduh CSV
                </a>
            </nav>
        </header>

        <!-- Alerts (v2) -->
        <div id="alert-stack" class="alert-stack" aria-live="polite"></div>

        <!-- Main Bento Grid -->
        <main class="bento-grid">

            <!-- Cell 0 (4x1): Batch Pengeringan (v2) -->
            <section class="cell span-4" aria-labelledby="heading-batch">
                <div class="cell__head">
                    <span id="heading-batch" class="cell__kicker">Batch Pengeringan</span>
                    <span id="batch-status-badge" class="badge">TIDAK ADA BATCH AKTIF</span>
                </div>

                <div id="batch-start-panel">
                    <p class="muted" style="margin-bottom:var(--space-sm);">Mulai sesi pengeringan per komoditas. Data sensor yang masuk saat batch aktif otomatis ditautkan ke batch ini (tanpa ubah firmware).</p>
                    <div class="batch-grid">
                        <div class="field">
                            <label for="batch-commodity">Komoditas</label>
                            <select id="batch-commodity"></select>
                        </div>
                        <div class="field">
                            <label for="batch-weight">Berat awal (gram)</label>
                            <input id="batch-weight" type="number" min="1" step="0.1" placeholder="contoh: 500">
                        </div>
                        <div class="field">
                            <label for="batch-prep">Metode persiapan</label>
                            <select id="batch-prep">
                                <option value="Utuh">Utuh</option>
                                <option value="Belah">Belah</option>
                                <option value="Iris">Iris</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>&nbsp;</label>
                            <button type="button" class="btn btn--primary" onclick="startBatch(this)">Mulai Batch</button>
                        </div>
                    </div>
                    <p id="batch-hint" class="muted" style="margin-top:var(--space-xs);"></p>
                    <p class="muted" style="margin-top:0.25rem;">Inovasi v2: saat batch aktif, guardrail AUTO di backend menerapkan profil komoditas (overheat/target/anti-kondensasi/stagnasi) — tanpa ubah firmware/kalibrasi ESP32. Peringatan kritis & risiko jamur juga dikirim gratis via Telegram Bot (panduan: <code>backend/TELEGRAM_SETUP.md</code>).</p>
                </div>

                <div id="batch-active-panel" style="display:none;">
                    <div class="batch-meta">
                        <div class="meta-block">
                            <p class="meta-label">Komoditas / Kode</p>
                            <p id="b-commodity" class="meta-value">—</p>
                            <p id="b-code" class="muted">—</p>
                        </div>
                        <div class="meta-block">
                            <p class="meta-label">Berat (awal → sekarang / target)</p>
                            <p id="b-weights" class="meta-value meta-value--lg">—</p>
                            <div class="progress-track" aria-label="Progress menuju target">
                                <div id="b-progress" class="progress-fill"></div>
                            </div>
                            <p id="b-progress-text" class="muted" style="margin-top:0.25rem;">—</p>
                        </div>
                        <div class="meta-block">
                            <p class="meta-label">Laju susut & ETA</p>
                            <p id="b-rate" class="meta-value">— g/jam</p>
                            <p id="b-eta" class="muted">ETA: —</p>
                        </div>
                        <div class="meta-block">
                            <p class="meta-label">Durasi & Susut aktual</p>
                            <p id="b-duration" class="meta-value">—</p>
                            <p id="b-shrink" class="muted">Susut: —</p>
                        </div>
                    </div>

                    <div style="margin-top:var(--space-sm);">
                        <p class="meta-label">Distribusi mode aktuator (batch ini)</p>
                        <div class="dist-bar" id="b-dist-bar">
                            <span style="width:0%;background:var(--color-exhaust);"></span>
                            <span style="width:0%;background:var(--color-recirc);"></span>
                            <span style="width:0%;background:var(--color-hold);"></span>
                        </div>
                        <div class="dist-legend" id="b-dist-legend">
                            <span><span class="dot" style="background:var(--color-exhaust);"></span>EXHAUST 0%</span>
                            <span><span class="dot" style="background:var(--color-recirc);"></span>RECIRCULATE 0%</span>
                            <span><span class="dot" style="background:var(--color-hold);"></span>HOLD 0%</span>
                        </div>
                    </div>

                    <div class="batch-finish">
                        <div class="field">
                            <label for="finish-weight">Berat akhir (g, opsional)</label>
                            <input id="finish-weight" type="number" min="0" step="0.1" placeholder="otomatis: berat terakhir">
                        </div>
                        <div class="field">
                            <label for="finish-rating">Rating kualitas (1-5)</label>
                            <select id="finish-rating">
                                <option value="">(opsional)</option>
                                <option value="5">5 - Sangat baik</option>
                                <option value="4">4 - Baik</option>
                                <option value="3">3 - Cukup</option>
                                <option value="2">2 - Kurang</option>
                                <option value="1">1 - Buruk</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="finish-notes">Catatan kualitas</label>
                            <textarea id="finish-notes" placeholder="contoh: Warna tetap merah cerah, tidak berjamur."></textarea>
                        </div>
                        <div class="btn-row">
                            <button type="button" class="btn btn--primary" onclick="finishBatch(this)">Selesaikan Batch</button>
                            <button type="button" class="btn btn--danger" onclick="abortBatch(this)">Batalkan</button>
                        </div>
                    </div>
                    <p id="batch-action-msg" class="muted" style="margin-top:var(--space-xs);" role="status" aria-live="polite"></p>
                </div>
            </section>

            <!-- Cell 1 (2x1): Keputusan Sistem & Status Aktuator -->
            <section class="cell span-2" aria-labelledby="heading-decision">
                <div class="cell__head">
                    <span id="heading-decision" class="cell__kicker">Keputusan Sistem Aktif</span>
                    <span id="sumber-badge" class="badge">Sumber: —</span>
                </div>

                <div class="mode-display">
                    <div id="mode-icon-wrap" class="mode-icon-wrap" data-mode="HOLD" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                    </div>
                    <div>
                        <div id="active-mode" class="mode-name">—</div>
                        <p id="mode-desc" class="mode-desc">Menunggu data telemetri dari sensor…</p>
                    </div>
                </div>

                <div class="actuator-strip">
                    <div>
                        <p class="actuator-item__label">Katup Servo (GPIO 13)</p>
                        <p id="servo-status" class="actuator-item__val">—</p>
                    </div>
                    <div>
                        <p class="actuator-item__label">Kipas DC (GPIO 25)</p>
                        <p id="fan-status" class="actuator-item__val">—</p>
                    </div>
                </div>
            </section>

            <!-- Cell 2 (2x1): Panel Kendali Aktuator -->
            <section class="cell cell--tinted span-2" aria-labelledby="heading-control">
                <div class="cell__head">
                    <span id="heading-control" class="cell__kicker">Kendali Aktuator</span>
                    <span id="control-state-badge" class="badge badge--accent">MODE: AUTO</span>
                </div>

                <div class="control-grid" role="group" aria-label="Pilih mode operasi aktuator">
                    <button type="button" class="ctrl-btn" data-ctrl-type="AUTO" data-ctrl-mode="HOLD" aria-pressed="true" onclick="setControl('AUTO', 'HOLD', this)">
                        <span class="ctrl-btn__top">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="3" />
                                <path d="M12 1v6m0 6v6m11-7h-6m-6 0H1" />
                            </svg>
                            Otomatis (AI RF)
                        </span>
                        <span class="ctrl-btn__sub">Keputusan mengikuti model Random Forest</span>
                    </button>

                    <div class="manual-toggles" role="group" aria-label="Uji manual ventilasi dan kipas">
                        <div class="toggle-row">
                            <span class="toggle-row__label" id="label-ventilasi">Ventilasi</span>
                            <div class="toggle-pair" role="group" aria-labelledby="label-ventilasi">
                                <button type="button" class="ctrl-btn ctrl-btn--toggle" data-ctrl-type="MANUAL" data-toggle="vent" data-toggle-value="TUTUP" aria-pressed="true" onclick="setManualToggle('vent', 'TUTUP', this)">
                                    <span class="ctrl-btn__top">Tutup 90°</span>
                                </button>
                                <button type="button" class="ctrl-btn ctrl-btn--toggle" data-ctrl-type="MANUAL" data-toggle="vent" data-toggle-value="BUKA" aria-pressed="false" onclick="setManualToggle('vent', 'BUKA', this)">
                                    <span class="ctrl-btn__top">Buka 0°</span>
                                </button>
                            </div>
                        </div>

                        <div class="toggle-row">
                            <span class="toggle-row__label" id="label-kipas">Kipas</span>
                            <div class="toggle-pair" role="group" aria-labelledby="label-kipas">
                                <button type="button" class="ctrl-btn ctrl-btn--toggle" data-ctrl-type="MANUAL" data-toggle="fan" data-toggle-value="OFF" aria-pressed="true" onclick="setManualToggle('fan', 'OFF', this)">
                                    <span class="ctrl-btn__top">OFF</span>
                                </button>
                                <button type="button" class="ctrl-btn ctrl-btn--toggle" data-ctrl-type="MANUAL" data-toggle="fan" data-toggle-value="ON" aria-pressed="false" onclick="setManualToggle('fan', 'ON', this)">
                                    <span class="ctrl-btn__top">ON</span>
                                </button>
                            </div>
                        </div>

                        <p id="manual-hint" class="toggle-hint">Toggle mengikuti keputusan AI. Klik salah satu untuk mengambil alih.</p>
                    </div>
                </div>

                <p id="ctrl-error" class="ctrl-error" role="status" aria-live="polite"></p>
            </section>

            <!-- Cell 3 (2x1): Perbandingan Mikroklimat Dalam vs Luar -->
            <section class="cell span-2" aria-labelledby="heading-climate">
                <div class="cell__head">
                    <span id="heading-climate" class="cell__kicker">Mikroklimat Dalam vs Luar</span>
                    <span id="val-delta-rh" class="badge">ΔRH: — %</span>
                </div>

                <div class="climate-compare">
                    <div class="climate-col">
                        <span class="climate-col__title">Dalam Boks · DHT22_IN (GPIO 4)</span>
                        <div class="metric-pair">
                            <span class="metric-meta">Suhu</span>
                            <span id="val-suhu-in" class="metric-num">— °C</span>
                        </div>
                        <div class="metric-pair">
                            <span class="metric-meta">Kelembapan</span>
                            <span id="val-rh-in" class="metric-num">— %</span>
                        </div>
                    </div>

                    <div class="climate-col">
                        <span class="climate-col__title">Lingkungan Luar · DHT22_OUT (GPIO 16)</span>
                        <div class="metric-pair">
                            <span class="metric-meta">Suhu</span>
                            <span id="val-suhu-out" class="metric-num">— °C</span>
                        </div>
                        <div class="metric-pair">
                            <span class="metric-meta">Kelembapan</span>
                            <span id="val-rh-out" class="metric-num">— %</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cell 4 (1x1): Sensor Cahaya LDR -->
            <section class="cell" aria-labelledby="heading-ldr">
                <div class="cell__head">
                    <span id="heading-ldr" class="cell__kicker">Cahaya (LDR)</span>
                    <span id="val-cahaya" class="badge">—</span>
                </div>
                <div>
                    <div id="val-ldr" class="single-metric">—</div>
                    <p class="metric-meta">GPIO 34 ADC · Ambang 1200</p>
                </div>
            </section>

            <!-- Cell 5 (1x1): Berat Benih HX711 -->
            <section class="cell" aria-labelledby="heading-weight">
                <div class="cell__head">
                    <span id="heading-weight" class="cell__kicker">Berat Benih</span>
                    <span class="badge">HX711</span>
                </div>
                <div>
                    <div id="val-berat" class="single-metric">— g</div>
                    <p class="metric-meta">Load Cell 1 kg (Simulasi / Serial)</p>
                </div>
            </section>

            <!-- Cell 6 (3x1): Grafik Tren Kelembapan & Suhu -->
            <section class="cell span-3" aria-labelledby="heading-chart-climate">
                <div class="cell__head">
                    <h2 id="heading-chart-climate" class="cell__kicker">Tren Kelembapan (IN vs OUT) &amp; Suhu Dalam</h2>
                    <span class="metric-meta">25 pembacaan terakhir</span>
                </div>
                <div class="chart-wrap">
                    <canvas id="climateChart"></canvas>
                </div>
            </section>

            <!-- Cell 7 (2x1): Kurva Pengeringan Batch -->
            <section class="cell span-2" aria-labelledby="heading-drying">
                <div class="cell__head">
                    <h2 id="heading-drying" class="cell__kicker">Kurva Pengeringan Batch Aktif</h2>
                    <span class="metric-meta" id="drying-chart-meta">berat · suhu · RH</span>
                </div>
                <div class="chart-wrap">
                    <canvas id="dryingChart"></canvas>
                </div>
            </section>

            <!-- Cell 8 (2x1): Statistik Rekaman & Riwayat Batch -->
            <section class="cell span-2" aria-labelledby="heading-stats">
                <div class="cell__head">
                    <h2 id="heading-stats" class="cell__kicker">Ringkasan Data & Riwayat Batch</h2>
                    <span class="badge"><span id="total-records">0</span> baris</span>
                </div>

                <div id="label-summary-list" class="summary-list">
                    <div class="summary-row">
                        <span class="metric-meta">Menunggu data…</span>
                    </div>
                </div>

                <div class="chart-wrap chart-wrap--sm" style="margin-bottom:var(--space-sm);">
                    <canvas id="weightChart"></canvas>
                </div>

                <div id="batch-history" class="summary-list" style="max-height:220px;">
                    <div class="summary-row"><span class="metric-meta">Belum ada riwayat batch.</span></div>
                </div>
            </section>
        </main>

        <!-- Footer: Ft2 Inline single line -->
        <footer class="foot-line">
            <span>Pintar Tani · Smart Agricultural Seed Dryer</span>
            <span>ESP32 DevKit V1 · Random Forest · Laravel + MariaDB</span>
        </footer>
    </div>

    <script>
        const MODE_INFO = {
            EXHAUST: {
                desc: 'Katup dibuka 0° dan kipas menyala membuang udara lembap keluar boks.',
                servo: '0° (TERBUKA)',
                fan: 'ON (MENYALA)',
                icon: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/></svg>'
            },
            RECIRCULATE: {
                desc: 'Katup ditutup 90° menahan udara lembap luar; kipas mengaduk panas internal.',
                servo: '90° (TERTUTUP)',
                fan: 'ON (MENYALA)',
                icon: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>'
            },
            HOLD: {
                desc: 'Katup ditutup 90° rapat dan kipas mati untuk mencegah re-humidification.',
                servo: '90° (TERTUTUP)',
                fan: 'OFF (MATI)',
                icon: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>'
            }
        };

        Chart.defaults.font.family = '"IBM Plex Sans", system-ui, sans-serif';
        Chart.defaults.color = '#556158';

        const climateChart = new Chart(document.getElementById('climateChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'RH Dalam (%)',
                        data: [],
                        borderColor: '#2f7a53',
                        backgroundColor: 'rgba(47, 122, 83, 0.08)',
                        borderWidth: 2,
                        pointRadius: 2,
                        tension: 0.25,
                        fill: false
                    },
                    {
                        label: 'RH Luar (%)',
                        data: [],
                        borderColor: '#3a7199',
                        borderWidth: 2,
                        borderDash: [5, 4],
                        pointRadius: 2,
                        tension: 0.25,
                        fill: false
                    },
                    {
                        label: 'Suhu Dalam (°C)',
                        data: [],
                        borderColor: '#b86824',
                        borderWidth: 2,
                        pointRadius: 2,
                        tension: 0.25,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                scales: {
                    x: {
                        ticks: { maxTicksLimit: 7 },
                        grid: { display: false }
                    },
                    y: {
                        grid: { color: 'rgba(130, 128, 114, 0.2)' }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, usePointStyle: true }
                    }
                }
            }
        });

        const weightChart = new Chart(document.getElementById('weightChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Berat (g)',
                    data: [],
                    borderColor: '#2f7a53',
                    backgroundColor: 'rgba(47, 122, 83, 0.12)',
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.25,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                scales: {
                    x: { display: false },
                    y: {
                        ticks: { maxTicksLimit: 4 },
                        grid: { color: 'rgba(130, 128, 114, 0.2)' }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });

        const dryingChart = new Chart(document.getElementById('dryingChart').getContext('2d'), {
            type: 'line',
            data: { labels: [], datasets: [
                { label: 'Berat (g)', data: [], borderColor: '#5a7a57', backgroundColor: 'rgba(90,122,87,0.08)', borderWidth: 2, tension: 0.35, fill: true, pointRadius: 0, yAxisID: 'y' },
                { label: 'Suhu Dalam (°C)', data: [], borderColor: '#b0785a', backgroundColor: 'transparent', borderWidth: 1.5, tension: 0.35, pointRadius: 0, yAxisID: 'y1' },
                { label: 'RH Dalam (%)', data: [], borderColor: '#6a8a78', backgroundColor: 'transparent', borderWidth: 1.5, borderDash: [4,3], tension: 0.35, pointRadius: 0, yAxisID: 'y1' }
            ]},
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, border: { color: 'rgba(85,97,88,0.25)' }, ticks: { maxTicksLimit: 8, font: { size: 10 } } },
                    y: { type: 'linear', position: 'left', grid: { color: 'rgba(85,97,88,0.08)' }, border: { display: false }, ticks: { font: { size: 10 } }, title: { display: true, text: 'gram', font: { size: 10 } } },
                    y1: { type: 'linear', position: 'right', grid: { drawOnChartArea: false }, border: { display: false }, ticks: { font: { size: 10 } }, title: { display: true, text: '°C / %', font: { size: 10 } } }
                },
                plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, pointStyle: 'circle', font: { size: 10 } } } }
            }
        });

        function modeToToggle(mode) {
            if (mode === 'EXHAUST') return { vent: 'BUKA', fan: 'ON' };
            if (mode === 'RECIRCULATE') return { vent: 'TUTUP', fan: 'ON' };
            return { vent: 'TUTUP', fan: 'OFF' };
        }

        function bacaToggleSaatIni() {
            const cari = grup =>
                document.querySelector(`.ctrl-btn[data-toggle="${grup}"][aria-pressed="true"]`)?.dataset.toggleValue
                || (grup === 'vent' ? 'TUTUP' : 'OFF');
            return { vent: cari('vent'), fan: cari('fan') };
        }

        function syncControlButtons(controlType, manualMode, activeMode = null) {
            const modeTampilan = controlType === 'MANUAL'
                ? manualMode
                : (activeMode || manualMode || 'HOLD');
            const toggle = modeToToggle(modeTampilan);

            document.querySelectorAll('.ctrl-btn').forEach(btn => {
                if (btn.dataset.toggle) {
                    btn.setAttribute('aria-pressed', btn.dataset.toggleValue === toggle[btn.dataset.toggle] ? 'true' : 'false');
                    return;
                }
                const isAuto = controlType === 'AUTO' && btn.dataset.ctrlType === 'AUTO';
                btn.setAttribute('aria-pressed', isAuto ? 'true' : 'false');
            });

            const badge = document.getElementById('control-state-badge');
            if (controlType === 'AUTO') {
                badge.textContent = 'MODE: AUTO (AI RF)';
                badge.className = 'badge badge--accent';
            } else {
                badge.textContent = `MODE: MANUAL (${manualMode})`;
                badge.className = 'badge badge--warn';
            }

            const hint = document.getElementById('manual-hint');
            if (hint) {
                hint.textContent = controlType === 'AUTO'
                    ? 'Toggle mengikuti keputusan AI. Klik salah satu untuk mengambil alih.'
                    : `Manual aktif: ${manualMode}. AI tetap berjalan, tetapi aktuator mengikuti pilihan ini.`;
            }
        }

        function setManualToggle(grup, nilai, btnEl) {
            const saat = bacaToggleSaatIni();
            let vent = saat.vent;
            let fan = saat.fan;

            if (grup === 'vent') {
                vent = nilai;
                // EXHAUST wajib kipas ON; jangan biarkan kombinasi Buka + OFF.
                if (vent === 'BUKA' && fan === 'OFF') fan = 'ON';
            } else {
                fan = nilai;
                if (fan === 'OFF' && vent === 'BUKA') vent = 'TUTUP';
            }

            const mode = (vent === 'TUTUP' && fan === 'OFF') ? 'HOLD'
                : (vent === 'TUTUP') ? 'RECIRCULATE'
                : 'EXHAUST';

            setControl('MANUAL', mode, btnEl);
        }

        let commoditiesCache = [];
        let activeBatchId = null;

        function esc(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

        async function loadCommodities() {
            try {
                const res = await fetch('/api/commodities');
                const data = await res.json();
                commoditiesCache = data.commodities || [];
                const sel = document.getElementById('batch-commodity');
                sel.innerHTML = commoditiesCache.map(c => `<option value="${c.id}" data-prep="${esc(c.default_prep_method||'Utuh')}" data-shrink="${c.target_shrinkage_pct}" data-max="${c.max_temp}" data-rh="${c.target_rh}">${esc(c.name)}</option>`).join('');
                onCommodityChange();
            } catch (e) { /* ignore */ }
        }

        function onCommodityChange() {
            const sel = document.getElementById('batch-commodity');
            const opt = sel.options[sel.selectedIndex];
            if (!opt) return;
            document.getElementById('batch-prep').value = opt.dataset.prep || 'Utuh';
            const hint = document.getElementById('batch-hint');
            hint.textContent = `Target: RH akhir ${opt.dataset.rh}% · suhu maks ${opt.dataset.max}°C · susut ${opt.dataset.shrink}%. Target berat dihitung otomatis dari berat awal.`;
        }
        document.addEventListener('change', (e) => { if (e.target && e.target.id === 'batch-commodity') onCommodityChange(); });

        function renderAlerts(alerts) {
            const el = document.getElementById('alert-stack');
            if (!alerts || !alerts.length) { el.innerHTML = ''; return; }
            el.innerHTML = alerts.map(a => `<div class="alert alert--${a.level === 'danger' ? 'danger' : a.level === 'warn' ? 'warn' : a.level === 'success' ? 'success' : 'info'}">${esc(a.message)}</div>`).join('');
        }

        function fmtDur(mins) {
            if (mins == null) return '—';
            const h = Math.floor(mins/60), m = mins%60;
            return h > 0 ? `${h}j ${m}m` : `${m}m`;
        }

        function renderBatch(batch) {
            const badge = document.getElementById('batch-status-badge');
            const startPanel = document.getElementById('batch-start-panel');
            const activePanel = document.getElementById('batch-active-panel');
            if (!batch) {
                activeBatchId = null;
                badge.textContent = 'TIDAK ADA BATCH AKTIF';
                badge.className = 'badge';
                startPanel.style.display = '';
                activePanel.style.display = 'none';
                return;
            }
            activeBatchId = batch.id;
            badge.textContent = batch.status === 'active' ? `AKTIF · ${batch.batch_code}` : `SELESAI · ${batch.batch_code}`;
            badge.className = 'badge ' + (batch.status === 'active' ? 'badge--accent' : '');
            startPanel.style.display = batch.status === 'active' ? 'none' : '';
            activePanel.style.display = '';

            document.getElementById('b-commodity').textContent = (batch.commodity?.name || '-') + (batch.prep_method ? ` (${batch.prep_method})` : '');
            document.getElementById('b-code').textContent = batch.batch_code + (batch.commodity ? ` · max ${batch.commodity.max_temp}°C · target RH ${batch.commodity.target_rh}%` : '');
            const cur = batch.current_weight ?? batch.final_weight;
            document.getElementById('b-weights').textContent = `${batch.initial_weight}g → ${cur ?? '—'}g / ${batch.target_weight ?? '—'}g`;
            const prog = batch.progress_pct ?? 0;
            document.getElementById('b-progress').style.width = `${Math.max(0, Math.min(100, prog))}%`;
            document.getElementById('b-progress-text').textContent = `Progress ${prog ?? 0}% menuju target kering`;
            const rate = batch.drying_rate_g_per_h;
            document.getElementById('b-rate').textContent = (rate == null ? '—' : `${rate} g/jam`) ;
            document.getElementById('b-eta').textContent = batch.eta_text ? `ETA: ${batch.eta_text}` : (batch.status === 'completed' ? 'Batch selesai.' : 'ETA: menunggu laju susut stabil…');
            document.getElementById('b-duration').textContent = fmtDur(batch.duration_minutes);
            document.getElementById('b-shrink').textContent = batch.shrinkage_pct != null ? `Susut: ${batch.shrinkage_pct}% (target ${batch.commodity?.target_shrinkage_pct ?? '—'}%)` : 'Susut: —';

            const dist = batch.mode_distribution || [];
            const map = {EXHAUST:0, RECIRCULATE:0, HOLD:0};
            dist.forEach(d => { map[d.mode] = d.pct || 0; });
            const bar = document.getElementById('b-dist-bar');
            bar.children[0].style.width = map.EXHAUST + '%';
            bar.children[1].style.width = map.RECIRCULATE + '%';
            bar.children[2].style.width = map.HOLD + '%';
            bar.children[0].style.background = 'var(--color-exhaust)';
            bar.children[1].style.background = 'var(--color-recirc)';
            bar.children[2].style.background = 'var(--color-hold)';
            document.getElementById('b-dist-legend').innerHTML =
                `<span><span class="dot" style="background:var(--color-exhaust);"></span>EXHAUST ${map.EXHAUST}%</span>
                 <span><span class="dot" style="background:var(--color-recirc);"></span>RECIRCULATE ${map.RECIRCULATE}%</span>
                 <span><span class="dot" style="background:var(--color-hold);"></span>HOLD ${map.HOLD}%</span>`;
        }

        async function startBatch(btn) {
            const commodity_id = document.getElementById('batch-commodity').value;
            const initial_weight = parseFloat(document.getElementById('batch-weight').value);
            const prep_method = document.getElementById('batch-prep').value;
            const msg = document.getElementById('batch-hint');
            if (!commodity_id || !(initial_weight > 0)) { msg.textContent = 'Pilih komoditas dan isi berat awal (> 0).'; return; }
            btn.disabled = true;
            try {
                const res = await fetch('/api/batches/start', { method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'}, body: JSON.stringify({ commodity_id, initial_weight, prep_method }) });
                const data = await res.json();
                if (!res.ok) { msg.textContent = data.message || 'Gagal memulai batch.'; return; }
                msg.textContent = 'Batch dimulai.';
                document.getElementById('batch-weight').value = '';
                await loadBatchHistory();
                fetchDashboardData();
            } catch (e) { msg.textContent = 'Gagal menghubungi server.'; }
            finally { btn.disabled = false; }
        }

        async function finishBatch(btn) {
            if (!activeBatchId) return;
            if (!confirm('Selesaikan batch ini dan simpan ringkasan?')) return;
            const body = {};
            const fw = document.getElementById('finish-weight').value;
            const rating = document.getElementById('finish-rating').value;
            const notes = document.getElementById('finish-notes').value;
            if (fw !== '') body.final_weight = parseFloat(fw);
            if (rating !== '') body.rating = parseInt(rating, 10);
            if (notes.trim() !== '') body.quality_notes = notes.trim();
            btn.disabled = true;
            const msg = document.getElementById('batch-action-msg');
            try {
                const res = await fetch(`/api/batches/${activeBatchId}/finish`, { method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'}, body: JSON.stringify(body) });
                const data = await res.json();
                if (!res.ok) { msg.textContent = data.message || 'Gagal menyelesaikan batch.'; return; }
                msg.textContent = `Batch selesai. Laporan: /batch/${activeBatchId}/report`;
                document.getElementById('finish-weight').value = '';
                document.getElementById('finish-rating').value = '';
                document.getElementById('finish-notes').value = '';
                await loadBatchHistory();
                fetchDashboardData();
            } catch (e) { msg.textContent = 'Gagal menghubungi server.'; }
            finally { btn.disabled = false; }
        }

        async function abortBatch(btn) {
            if (!activeBatchId) return;
            if (!confirm('Batalkan batch aktif ini? Data telemetri tetap tersimpan.')) return;
            btn.disabled = true;
            try {
                const res = await fetch(`/api/batches/${activeBatchId}/abort`, { method:'POST', headers:{'Accept':'application/json'} });
                const data = await res.json();
                const msg = document.getElementById('batch-action-msg');
                msg.textContent = res.ok ? 'Batch dibatalkan.' : (data.message || 'Gagal membatalkan.');
                await loadBatchHistory();
                fetchDashboardData();
            } catch (e) { document.getElementById('batch-action-msg').textContent = 'Gagal menghubungi server.'; }
            finally { btn.disabled = false; }
        }

        async function loadBatchHistory() {
            try {
                const res = await fetch('/api/batches');
                const data = await res.json();
                const el = document.getElementById('batch-history');
                const items = data.batches || [];
                if (!items.length) { el.innerHTML = '<div class="summary-row"><span class="metric-meta">Belum ada riwayat batch.</span></div>'; return; }
                el.innerHTML = items.slice(0,8).map(b => {
                    const w = b.final_weight ?? b.current_weight ?? '—';
                    const status = b.status === 'active' ? '<span class="badge badge--accent">AKTIF</span>' : '<span class="badge">SELESAI</span>';
                    return `<div class="summary-row" style="gap:0.5rem;align-items:flex-start;">
                        <span style="min-width:0;">
                            <strong>${esc(b.batch_code)}</strong> · ${esc(b.commodity?.name || '-')}<br>
                            <span class="metric-meta">${b.initial_weight}g → ${w}g · susut ${b.shrinkage_pct ?? '—'}% · ${fmtDur(b.duration_minutes)}</span>
                        </span>
                        <span style="display:flex;gap:0.4rem;align-items:center;flex-shrink:0;">
                            ${status}
                            <a class="btn" style="padding:0.3rem 0.6rem;min-height:0;font-size:0.72rem;text-decoration:none;" href="/api/batches/${b.id}/export-csv">CSV</a>
                            <a class="btn" style="padding:0.3rem 0.6rem;min-height:0;font-size:0.72rem;text-decoration:none;" href="/batch/${b.id}/report" target="_blank">Laporan</a>
                        </span>
                    </div>`;
                }).join('');
            } catch (e) { /* ignore */ }
        }

        async function loadDryingCurve(batchId) {
            try {
                const res = await fetch(`/api/batches/${batchId}`);
                const data = await res.json();
                const curve = data.batch?.curve || [];
                dryingChart.data.labels = curve.map(p => p.t);
                dryingChart.data.datasets[0].data = curve.map(p => p.berat);
                dryingChart.data.datasets[1].data = curve.map(p => p.suhu_in);
                dryingChart.data.datasets[2].data = curve.map(p => p.rh_in);
                dryingChart.update();
                document.getElementById('drying-chart-meta').textContent = `${curve.length} titik · ${data.batch?.batch_code || ''}`;
            } catch (e) { /* ignore */ }
        }

        async function fetchDashboardData() {
            const liveBadge = document.getElementById('live-badge');
            const liveText = document.getElementById('live-text');

            try {
                const res = await fetch('/api/latest?limit=25');
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                if (data.status !== 'success') return;

                liveBadge.dataset.online = 'true';
                liveText.textContent = 'Live · 2s';
                document.getElementById('total-records').textContent = data.total_records;

                const kontrol = data.control || { control_type: 'AUTO', manual_mode: 'HOLD' };
                const activeMode = data.latest?.mode_aktuator || 'HOLD';
                // Saat MANUAL, kartu status mengikuti pilihan user seketika,
                // bukan menunggu telemetri berikutnya dari ESP32.
                const modeTampilan = kontrol.control_type === 'MANUAL'
                    ? kontrol.manual_mode
                    : activeMode;
                syncControlButtons(kontrol.control_type, kontrol.manual_mode, activeMode);

                const summaryDiv = document.getElementById('label-summary-list');
                const summary = data.label_summary || [];
                summaryDiv.innerHTML = summary.length
                    ? summary.map(item => `
                        <div class="summary-row">
                            <span>${item.mode_aktuator}</span>
                            <span class="summary-row__count">${item.jumlah}</span>
                        </div>
                    `).join('')
                    : '<div class="summary-row"><span class="metric-meta">Belum ada rekaman.</span></div>';

                renderAlerts(data.alerts || []);
                renderBatch(data.active_batch || null);
                // inovasi kecil: prefill berat awal dari pembacaan HX711 saat belum ada batch aktif
                if (!data.active_batch && data.latest && data.latest.berat_gram > 0) {
                    const w = document.getElementById('batch-weight');
                    if (w && !w.value) w.placeholder = `contoh: ${data.latest.berat_gram} (berat HX711 sekarang)`;
                }
                if (data.active_batch && data.active_batch.id) {
                    // refresh kurva berkala (setiap poll) — ringan karena downsample server-side
                    loadDryingCurve(data.active_batch.id);
                } else {
                    dryingChart.data.labels = []; dryingChart.data.datasets.forEach(d=>d.data=[]); dryingChart.update();
                    document.getElementById('drying-chart-meta').textContent = 'tidak ada batch aktif';
                }

                const latest = data.latest;
                if (latest) {
                    document.getElementById('val-suhu-in').textContent = `${latest.suhu_in} °C`;
                    document.getElementById('val-rh-in').textContent = `${latest.rh_in} %`;
                    document.getElementById('val-suhu-out').textContent = `${latest.suhu_out} °C`;
                    document.getElementById('val-rh-out').textContent = `${latest.rh_out} %`;
                    document.getElementById('val-delta-rh').textContent = `ΔRH: ${latest.delta_rh} %`;
                    document.getElementById('val-ldr').textContent = latest.ldr_value;
                    document.getElementById('val-cahaya').textContent = latest.status_cahaya;
                    document.getElementById('val-berat').textContent = `${latest.berat_gram} g`;

                    const mode = modeTampilan;
                    const info = MODE_INFO[mode] || MODE_INFO.HOLD;
                    document.getElementById('active-mode').textContent = mode;
                    document.getElementById('mode-desc').textContent = info.desc;
                    document.getElementById('servo-status').textContent = info.servo;
                    document.getElementById('fan-status').textContent = info.fan;
                    document.getElementById('sumber-badge').textContent =
                        `Sumber: ${kontrol.control_type === 'MANUAL' ? 'MANUAL_WEB' : latest.sumber_keputusan}`;

                    // API bisa hidup walau bridge serial mati. Tandai data basi
                    // supaya "Live" tidak menyesatkan saat ESP tidak mengirim.
                    const umur = latest.created_at
                        ? Math.max(0, Math.round((Date.now() - new Date(latest.created_at).getTime()) / 1000))
                        : 0;
                    if (umur > 12) {
                        liveBadge.dataset.online = 'false';
                        liveText.textContent = `Menunggu ESP · ${umur}s`;
                    }

                    const iconWrap = document.getElementById('mode-icon-wrap');
                    iconWrap.dataset.mode = mode;
                    iconWrap.innerHTML = info.icon;
                }

                const hist = data.history || [];
                const labels = hist.map(r => new Date(r.created_at).toLocaleTimeString('id-ID'));
                climateChart.data.labels = labels;
                climateChart.data.datasets[0].data = hist.map(r => r.rh_in);
                climateChart.data.datasets[1].data = hist.map(r => r.rh_out);
                climateChart.data.datasets[2].data = hist.map(r => r.suhu_in);
                climateChart.update();

                weightChart.data.labels = labels;
                weightChart.data.datasets[0].data = hist.map(r => r.berat_gram);
                weightChart.update();
            } catch (err) {
                liveBadge.dataset.online = 'false';
                liveText.textContent = 'Terputus';
            }
        }

        async function setControl(controlType, manualMode, btnEl) {
            const errEl = document.getElementById('ctrl-error');
            errEl.textContent = '';

            const prevPressed = Array.from(document.querySelectorAll('.ctrl-btn'))
                .map(b => [b, b.getAttribute('aria-pressed')]);
            const prevBadgeText = document.getElementById('control-state-badge').textContent;
            const prevBadgeClass = document.getElementById('control-state-badge').className;
            const prevHintText = document.getElementById('manual-hint').textContent;

            // Optimistic update
            syncControlButtons(controlType, manualMode);
            if (btnEl) btnEl.dataset.state = 'loading';

            try {
                const res = await fetch('/api/control', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        control_type: controlType,
                        manual_mode: manualMode
                    })
                });
                if (!res.ok) throw new Error(`Gagal mengubah mode (HTTP ${res.status})`);
                if (btnEl) delete btnEl.dataset.state;
                fetchDashboardData();
            } catch (err) {
                // Rollback on failure
                prevPressed.forEach(([b, state]) => b.setAttribute('aria-pressed', state));
                const badge = document.getElementById('control-state-badge');
                badge.textContent = prevBadgeText;
                badge.className = prevBadgeClass;
                document.getElementById('manual-hint').textContent = prevHintText;
                if (btnEl) delete btnEl.dataset.state;
                errEl.textContent = 'Gagal menyimpan perubahan mode. Periksa koneksi server.';
            }
        }

        loadCommodities();
        loadBatchHistory();
        fetchDashboardData();
        setInterval(fetchDashboardData, 2000);
        setInterval(loadBatchHistory, 15000);
    </script>
</body>

</html>
