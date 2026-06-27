<?php
// detail.php
require_once __DIR__ . '/config/database.php';

$id = intval($_GET['id'] ?? 0);

try {
    // 1. Ambil data utama URL
    $stmt = $pdo->prepare("SELECT * FROM urls WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $url = $stmt->fetch();

    if (!$url) {
        die("<h3>Link tidak ditemukan!</h3> <a href='index.php'>Kembali</a>");
    }

    // 2. Ambil statistik Browser
    $stmt_browser = $pdo->prepare("SELECT browser, COUNT(*) as total FROM click_analytics WHERE url_id = :id GROUP BY browser");
    $stmt_browser->execute([':id' => $id]);
    $browsers = $stmt_browser->fetchAll();

    // 3. Ambil statistik OS
    $stmt_os = $pdo->prepare("SELECT os, COUNT(*) as total FROM click_analytics WHERE url_id = :id GROUP BY os");
    $stmt_os->execute([':id' => $id]);
    $os_data = $stmt_os->fetchAll();

    // 4. Hitung total klik keseluruhan untuk link ini
    $stmt_total = $pdo->prepare("SELECT COUNT(*) FROM click_analytics WHERE url_id = :id");
    $stmt_total->execute([':id' => $id]);
    $total_clicks = $stmt_total->fetchColumn();

// ... kode query pdo kamu di atas tetap sama ...

} catch (\PDOException $e) {
    die("Error: " . $e->getMessage());
}

// REVISI DI SINI: Berikan array kosong [] sebagai jaminan kalau databasemu belum ada klik
$browser_labels = !empty($browsers) ? array_column($browsers, 'browser') : [];
$browser_totals = !empty($browsers) ? array_map('intval', array_column($browsers, 'total')) : [];

$os_labels = !empty($os_data) ? array_column($os_data, 'os') : [];
$os_totals = !empty($os_data) ? array_map('intval', array_column($os_data, 'total')) : [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Analytics - SqueezeLink</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Load Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-dark: #0f172a;
            --bg-card: #1e293b;
            --accent-purple: #a855f7;
            --accent-blue: #3b82f6;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            padding: 2rem 1rem;
        }

        .container { max-width: 900px; margin: 0 auto; }
        
        .btn-back {
            display: inline-block;
            color: var(--text-muted);
            text-decoration: none;
            margin-bottom: 1.5rem;
            font-weight: 500;
            transition: color 0.2s;
        }
        .btn-back:hover { color: var(--text-main); }

        .card {
            background-color: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 2rem;
        }

        h2, h4 { margin-bottom: 0.5rem; }
        .url-box {
            background: #0f172a;
            padding: 1rem;
            border-radius: 8px;
            font-family: monospace;
            word-break: break-all;
            margin-top: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .grid-charts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .chart-box {
            background: #0f172a;
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
        }

        .badge-clicks {
            background: rgba(168, 85, 247, 0.2);
            color: var(--accent-purple);
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            display: inline-block;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>

<div class="container">
    <a href="index.php" class="btn-back">← Kembali ke Dashboard</a>

    <div class="card">
        <h2><span style="color: var(--accent-purple);">/<?= htmlspecialchars($url['short_code']) ?></span> - Detail Analytics</h2>
        <p class="text-muted">Memantau asal lalu lintas kunjungan link secara real-time.</p>
        
        <div class="badge-clicks"><?= $total_clicks ?> Total Klik</div>

        <div class="url-box">
            <span style="color: var(--text-muted);">Link Asli:</span><br>
            <a href="<?= htmlspecialchars($url['long_url']) ?>" target="_blank" style="color: var(--accent-blue); text-decoration: none;"><?= htmlspecialchars($url['long_url']) ?></a>
        </div>
    </div>

    <div class="grid-charts">
        <div class="card chart-box">
            <h4 style="margin-bottom: 1.5rem;">Pembagian Browser</h4>
            <canvas id="browserChart"></canvas>
        </div>

        <div class="card chart-box">
            <h4 style="margin-bottom: 1.5rem;">Pembagian Sistem Operasi</h4>
            <canvas id="osChart"></canvas>
        </div>
    </div>
</div>

<script>
// Format json_encode langsung mencetak array valid [] meskipun data kosong, jadi JS tidak crash!
const browserLabels = <?= json_encode($browser_labels) ?>;
const browserData = <?= json_encode($browser_totals) ?>;

const osLabels = <?= json_encode($os_labels) ?>;
const osData = <?= json_encode($os_totals) ?>;

// --- LOGIKA CHART BROWSER ---
const ctxBrowser = document.getElementById('browserChart').getContext('2d');
new Chart(ctxBrowser, {
    type: 'doughnut',
    data: {
        labels: browserLabels.length > 0 ? browserLabels : ['Belum ada data klik'],
        datasets: [{
            data: browserData.length > 0 ? browserData : [1],
            backgroundColor: browserLabels.length > 0 ? ['#a855f7', '#3b82f6', '#22c55e', '#eab308', '#ef4444', '#6366f1'] : ['#334155'],
            borderWidth: 0
        }]
    },
    options: { 
        responsive: true,
        plugins: { legend: { labels: { color: '#fff' } } } 
    }
});

// --- LOGIKA CHART OS ---
const ctxOs = document.getElementById('osChart').getContext('2d');
new Chart(ctxOs, {
    type: 'pie',
    data: {
        labels: osLabels.length > 0 ? osLabels : ['Belum ada data klik'],
        datasets: [{
            data: osData.length > 0 ? osData : [1],
            backgroundColor: osLabels.length > 0 ? ['#3b82f6', '#22c55e', '#ec4899', '#f97316', '#a855f7', '#64748b'] : ['#334155'],
            borderWidth: 0
        }]
    },
    options: { 
        responsive: true,
        plugins: { legend: { labels: { color: '#fff' } } } 
    }
});
</script>

</body>
</html>