<?php
// index.php
require_once __DIR__ . '/config/database.php';

$short_url = '';
$error = '';

// 1. LOGIKA UTAMA: Proses ketika user mengirim URL panjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['long_url'])) {
    $long_url = trim($_POST['long_url']);

    // Validasi URL dasar
    if (filter_var($long_url, FILTER_VALIDATE_URL)) {
        try {
            // Cek apakah URL panjang tersebut sudah pernah dipendekkan sebelumnya
            $stmt = $pdo->prepare("SELECT short_code FROM urls WHERE long_url = :long_url");
            $stmt->execute([':long_url' => $long_url]);
            $existing = $stmt->fetch();

            if ($existing) {
                // Jika sudah ada, pakai kode yang lama
                $code = $existing['short_code'];
            } else {
                // Jika belum ada, acak 5 karakter unik (huruf kecil, besar, angka)
                $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                do {
                    $code = '';
                    for ($i = 0; $i < 5; $i++) {
                        $code .= $chars[rand(0, strlen($chars) - 1)];
                    }
                    // Pastikan kode acak ini belum pernah ada di database
                    $stmt_check = $pdo->prepare("SELECT id FROM urls WHERE short_code = :code");
                    $stmt_check->execute([':code' => $code]);
                } while ($stmt_check->fetch());

                // Masukkan data baru ke tabel urls
                $stmt_insert = $pdo->prepare("INSERT INTO urls (long_url, short_code) VALUES (:long_url, :code)");
                $stmt_insert->execute([':long_url' => $long_url, ':code' => $code]);
            }

            // Susun URL pendek untuk ditampilkan ke user
            $short_url = "http://localhost/url-shortener/" . $code;

        } catch (\PDOException $e) {
            $error = "Gagal memproses data ke database: " . $e->getMessage();
        }
    } else {
        $error = "Format URL yang kamu masukkan tidak valid! Pastikan pakai http:// atau https://";
    }
}

// 2. LOGIKA DASHBOARD: Ambil semua riwayat link beserta jumlah kliknya
try {
    $query = "SELECT u.id, u.long_url, u.short_code, u.created_at, COUNT(c.id) as total_clicks 
              FROM urls u 
              LEFT JOIN click_analytics c ON u.id = c.url_id 
              GROUP BY u.id 
              ORDER BY u.created_at DESC";
    $stmt_dashboard = $pdo->query($query);
    $all_links = $stmt_dashboard->fetchAll();
} catch (\PDOException $e) {
    $all_links = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SqueezeLink | Premium URL Shortener & Analytics</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* --- ROOT VARIABLES --- */
        :root {
            --bg-dark: #0f172a;
            --bg-card: #1e293b;
            --accent-purple: #a855f7;
            --accent-blue: #3b82f6;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --success: #22c55e;
            --error: #ef4444;
        }

        /* --- RESET & BASE STYLE --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            padding: 2rem 1rem;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        /* --- HEADER SECTION --- */
        header {
            text-align: center;
            margin-bottom: 3rem;
        }

        header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(to right, var(--accent-purple), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        header p {
            color: var(--text-muted);
            font-size: 1.1rem;
        }

        /* --- CARD STYLE (COMPONENTS) --- */
        .card {
            background-color: var(--bg-card);
            padding: 2.5rem;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
            margin-bottom: 3rem;
        }

        /* --- FORM STYLING --- */
        .form-group {
            display: flex;
            gap: 1rem;
        }

        input[type="url"] {
            flex: 1;
            background-color: #0f172a;
            border: 2px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 1.5rem;
            border-radius: 10px;
            color: var(--text-main);
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        input[type="url"]:focus {
            outline: none;
            border-color: var(--accent-purple);
            box-shadow: 0 0 15px rgba(168, 85, 247, 0.2);
        }

        button {
            background: linear-gradient(to right, var(--accent-purple), var(--accent-blue));
            color: #fff;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
        }

        /* --- ALERT STYLES --- */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        .alert-error {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--error);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        /* --- RESULT BOX --- */
        .result-box {
            background-color: rgba(168, 85, 247, 0.08);
            border: 1px dashed var(--accent-purple);
            padding: 1.5rem;
            border-radius: 12px;
            margin-top: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .result-box p {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 0.3rem;
        }

        .result-box a {
            color: var(--text-main);
            font-size: 1.2rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }

        .result-box a:hover {
            color: var(--accent-blue);
        }

        .btn-copy {
            background: #0f172a;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 0.6rem 1.2rem;
            font-size: 0.9rem;
        }

        /* --- DASHBOARD ANALYTICS TABLE --- */
        .dashboard-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dashboard-title span {
            background-color: rgba(59, 130, 246, 0.2);
            color: var(--accent-blue);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            background-color: #0f172a;
            color: var(--text-muted);
            padding: 1rem;
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.05);
        }

        td {
            padding: 1.2rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.95rem;
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        tr:hover td {
            background-color: rgba(255, 255, 255, 0.02);
        }

        .badge-click {
            background-color: rgba(34, 197, 94, 0.15);
            color: var(--success);
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-block;
        }

        .link-short {
            color: var(--accent-purple);
            text-decoration: none;
            font-weight: 500;
        }
        .link-short:hover {
            text-decoration: underline;
        }

        .text-muted-td {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        @media (max-width: 768px) {
            .form-group {
                flex-direction: column;
            }
            button {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <header>
            <h1>SqueezeLink!</h1>
            <p>Shorten your URL and track beautiful live analytics traffic data</p>
        </header>

        <div class="card">
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <div class="form-group">
                    <input type="url" name="long_url" placeholder="Tempel link panjang kamu di sini (e.g. https://google.com/maps/...)" required autocomplete="off">
                    <button type="submit">Squeeze Link!</button>
                </div>
            </form>

            <?php if (!empty($short_url)): ?>
                <div class="result-box">
                    <div>
                        <p>Link pendek kamu berhasil dibuat:</p>
                        <a href="<?= $short_url ?>" target="_blank" id="shortUrlText"><?= $short_url ?></a>
                    </div>
                    <button class="btn-copy" onclick="copyLink()">Salin Link</button>
                </div>
            <?php endif; ?>
        </div>

        <h2 class="dashboard-title">Live Analytics Log <span><?= count($all_links) ?> Total Link</span></h2>
        <div class="card" style="padding: 1.5rem;">
            <div class="table-container">
                <?php if (count($all_links) > 0): ?>
                  <table>
    <thead>
        <tr>
            <th>URL Asli (Long URL)</th>
            <th>Link Pendek</th>
            <th>Tanggal Dibuat</th>
            <th style="text-align: center;">Total Klik</th>
            <th style="text-align: center;">Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($all_links as $link): ?>
            <?php $s_url = "http://localhost/url-shortener/" . $link['short_code']; ?>
            <tr>
                <td title="<?= htmlspecialchars($link['long_url']) ?>">
                    <?= htmlspecialchars($link['long_url']) ?>
                </td>
                <td>
                    <a href="<?= $s_url ?>" target="_blank" class="link-short">
                        /<?= htmlspecialchars($link['short_code']) ?>
                    </a>
                </td>
                <td class="text-muted-td">
                    <?= date('d M Y, H:i', strtotime($link['created_at'])) ?>
                </td>
                <td style="text-align: center;">
                    <span class="badge-click"><?= $link['total_clicks'] ?> Klik</span>
                </td>
                <td style="text-align: center;">
                    <a href="detail.php?id=<?= $link['id'] ?>" class="btn-copy" style="text-decoration: none; display: inline-block; font-size: 0.8rem; padding: 0.4rem 0.8rem;">
                        📊 Detail Grafik
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
                <?php else: ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Belum ada link yang diperas. Ayo buat sekarang!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function copyLink() {
            var linkText = document.getElementById("shortUrlText").innerText;
            navigator.clipboard.writeText(linkText).then(function() {
                var btn = document.querySelector(".btn-copy");
                btn.innerText = "Tersalin! ✓";
                btn.style.backgroundColor = "var(--success)";
                btn.style.color = "#fff";
                setTimeout(function() {
                    btn.innerText = "Salin Link";
                    btn.style.backgroundColor = "#0f172a";
                    btn.style.color = "var(--text-main)";
                }, 2000);
            });
        }
    </script>
</body>
</html>