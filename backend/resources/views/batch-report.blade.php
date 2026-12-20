<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Batch {{ $batch->batch_code }} — Pintar Tani</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --paper:#fbf8f2; --ink:#1f2a22; --muted:#556158; --rule:#d9d6cd; --accent:#3f7a4a; }
        *{box-sizing:border-box;} body{margin:0;background:var(--paper);color:var(--ink);font-family:"IBM Plex Sans",system-ui,sans-serif;line-height:1.5;}
        .wrap{max-width:980px;margin:0 auto;padding:28px 20px 40px;}
        h1{font-family:"Fraunces",Georgia,serif;margin:0;font-size:2rem;}
        .kicker{font-family:"IBM Plex Mono",monospace;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);}
        .head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;border-bottom:1px solid var(--rule);padding-bottom:16px;margin-bottom:18px;flex-wrap:wrap;}
        .btn{font:inherit;font-size:14px;padding:8px 14px;border-radius:8px;border:1px solid #9aa79d;background:#fff;color:var(--ink);text-decoration:none;cursor:pointer;}
        .btn-primary{background:var(--accent);color:#fff;border-color:var(--accent);}
        .grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:16px 0;}
        .card{border:1px solid var(--rule);border-radius:10px;padding:14px;background:#fffdf8;}
        .label{font-size:12px;color:var(--muted);margin-bottom:4px;}
        .value{font-family:"IBM Plex Mono",monospace;font-size:1.2rem;font-variant-numeric:tabular-nums;}
        .value-lg{font-size:1.6rem;font-weight:600;}
        .section{margin-top:20px;}
        .section h2{font-family:"Fraunces",Georgia,serif;font-size:1.2rem;margin:0 0 10px;}
        table{width:100%;border-collapse:collapse;font-size:14px;}
        th,td{padding:8px 6px;border-bottom:1px solid var(--rule);text-align:left;vertical-align:top;}
        th{font-size:12px;color:var(--muted);font-weight:600;}
        .chart-wrap{height:280px;border:1px solid var(--rule);border-radius:10px;padding:10px;background:#fffdf8;}
        .muted{color:var(--muted);font-size:13px;}
        .badge{display:inline-block;padding:3px 8px;border-radius:999px;font-size:11px;font-family:"IBM Plex Mono",monospace;border:1px solid #9aa79d;}
        .footer{margin-top:28px;padding-top:12px;border-top:1px solid var(--rule);font-size:12px;color:var(--muted);display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;}
        @media (max-width:800px){.grid{grid-template-columns:1fr 1fr;}}
        @media (max-width:520px){.grid{grid-template-columns:1fr;}}
        @media print{.no-print{display:none!important;} body{background:#fff;} .card,.chart-wrap{background:#fff;}}
    </style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <div>
            <p class="kicker">Pintar Tani · Laporan Batch Pengeringan</p>
            <h1>{{ $batch->batch_code }}</h1>
            <p class="muted">{{ $batch->commodity?->name ?? '-' }} · {{ $batch->prep_method ?? '-' }} · <span class="badge">{{ $batch->status }}</span></p>
        </div>
        <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn" href="/">← Dashboard</a>
            <a class="btn" href="/api/batches/{{ $batch->id }}/export-csv">Unduh CSV</a>
            <button class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="grid">
        <div class="card"><p class="label">Berat awal</p><p class="value value-lg">{{ $p['initial_weight'] }} g</p></div>
        <div class="card"><p class="label">Berat akhir</p><p class="value value-lg">{{ $p['final_weight'] ?? $p['current_weight'] }} g</p></div>
        <div class="card"><p class="label">Susut aktual</p><p class="value value-lg">{{ $p['shrinkage_pct'] ?? '—' }} %</p><p class="muted">Target susut {{ $batch->commodity?->target_shrinkage_pct ?? '—' }}%</p></div>
        <div class="card"><p class="label">Durasi</p><p class="value value-lg">
            @php $m=$p['duration_minutes']??0; $h=intdiv((int)$m,60); $mm=((int)$m)%60; @endphp
            {{ $h>0 ? $h.'j '.$mm.'m' : $mm.'m' }}
        </p><p class="muted">{{ optional($batch->started_at)->format('d M Y H:i') }} — {{ optional($batch->ended_at)->format('d M Y H:i') ?? 'berjalan' }}</p></div>
    </div>

    <div class="grid">
        <div class="card"><p class="label">Target berat kering</p><p class="value">{{ $p['target_weight'] ?? '—' }} g</p></div>
        <div class="card"><p class="label">Laju pengeringan rata-rata (jendela akhir)</p><p class="value">{{ $p['drying_rate_g_per_h'] ?? '—' }} g/jam</p></div>
        <div class="card"><p class="label">Rating kualitas</p><p class="value">{{ $batch->rating ? $batch->rating.' / 5' : '—' }}</p></div>
        <div class="card"><p class="label">Sampel telemetri</p><p class="value">{{ $p['samples'] ?? 0 }}</p></div>
    </div>

    <div class="section">
        <h2>Kurva pengeringan</h2>
        <div class="chart-wrap"><canvas id="curve"></canvas></div>
    </div>

    <div class="section">
        <h2>Distribusi mode aktuator</h2>
        <table>
            <thead><tr><th>Mode</th><th>Jumlah sampel</th><th>Persentase</th></tr></thead>
            <tbody>
            @foreach(($p['mode_distribution'] ?? []) as $d)
                <tr><td>{{ $d['mode'] }}</td><td>{{ $d['count'] }}</td><td>{{ $d['pct'] }}%</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Catatan kualitas</h2>
        <div class="card"><p style="margin:0;white-space:pre-wrap;">{{ $batch->quality_notes ?: '—' }}</p></div>
    </div>

    <div class="section">
        <h2>Parameter komoditas</h2>
        <table>
            <tbody>
                <tr><th>Komoditas</th><td>{{ $batch->commodity?->name ?? '-' }}</td></tr>
                <tr><th>Target RH akhir</th><td>{{ $batch->commodity?->target_rh ?? '-' }} %</td></tr>
                <tr><th>Suhu maksimal</th><td>{{ $batch->commodity?->max_temp ?? '-' }} °C</td></tr>
                <tr><th>Target susut bobot</th><td>{{ $batch->commodity?->target_shrinkage_pct ?? '-' }} %</td></tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <span>Pintar Tani — Smart Agricultural Seed Dryer (IoT + Random Forest)</span>
        <span>Dicetak {{ now()->format('d M Y H:i') }}</span>
    </div>
</div>
<script>
    const curve = @json($p['curve'] ?? []);
    new Chart(document.getElementById('curve').getContext('2d'), {
        type: 'line',
        data: { labels: curve.map(p=>p.t), datasets: [
            { label:'Berat (g)', data: curve.map(p=>p.berat), borderColor:'#5a7a57', backgroundColor:'rgba(90,122,87,0.08)', borderWidth:2, tension:0.35, fill:true, pointRadius:0, yAxisID:'y' },
            { label:'Suhu Dalam (°C)', data: curve.map(p=>p.suhu_in), borderColor:'#b0785a', borderWidth:1.5, tension:0.35, pointRadius:0, yAxisID:'y1' },
            { label:'RH Dalam (%)', data: curve.map(p=>p.rh_in), borderColor:'#6a8a78', borderWidth:1.5, borderDash:[4,3], tension:0.35, pointRadius:0, yAxisID:'y1' }
        ]},
        options: { responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false},
            scales:{ x:{grid:{display:false}}, y:{type:'linear',position:'left',title:{display:true,text:'gram'}}, y1:{type:'linear',position:'right',grid:{drawOnChartArea:false},title:{display:true,text:'°C / %'}} },
            plugins:{ legend:{position:'bottom'} }
        }
    });
</script>
</body>
</html>
