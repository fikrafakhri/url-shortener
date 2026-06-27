<?php
// redirect.php
require_once __DIR__ . '/config/database.php';

// 1. Ambil kode unik dari URL parameter (hasil buatan .htaccess)
$short_code = $_GET['code'] ?? '';

if (empty($short_code)) {
    header("Location: index.php");
    exit;
}

try {
    // 2. Cari di database, apakah kode acak ini terdaftar?
    $stmt = $pdo->prepare("SELECT id, long_url FROM urls WHERE short_code = :code");
    $stmt->execute([':code' => $short_code]);
    $url_data = $stmt->fetch();

    if ($url_data) {
        $url_id = $url_data['id'];
        $long_url = $url_data['long_url'];

        // 3. ANALYTICS ENGINE: Deteksi Browser & OS Pengklik secara real-time
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Jaringan deteksi OS sederhana namun akurat
        $os = "Unknown OS";
        $os_array = [
            '/windows nt 10/i'      => 'Windows 10/11',
            '/windows nt 6.3/i'     => 'Windows 8.1',
            '/windows nt 6.2/i'     => 'Windows 8',
            '/windows nt 6.1/i'     => 'Windows 7',
            '/macintosh|mac os x/i' => 'macOS',
            '/android/i'            => 'Android',
            '/iphone|ipad/i'        => 'iOS',
            '/linux/i'              => 'Linux'
        ];
        foreach ($os_array as $regex => $value) {
            if (preg_match($regex, $user_agent)) { $os = $value; break; }
        }

        // Jaringan deteksi Browser
        $browser = "Unknown Browser";
        $browser_array = [
            '/msie/i'      => 'Internet Explorer',
            '/firefox/i'   => 'Mozilla Firefox',
            '/safari/i'    => 'Safari',
            '/chrome/i'    => 'Google Chrome',
            '/edge/i'      => 'Microsoft Edge',
            '/opera|opr/i' => 'Opera',
            '/netscape/i'  => 'Netscape'
        ];
        foreach ($browser_array as $regex => $value) {
            if (preg_match($regex, $user_agent)) { $browser = $value; break; }
        }

        // 4. SIMPAN STATISTIK: Masukkan data deteksi ke tabel click_analytics
        $stmt_analytics = $pdo->prepare("INSERT INTO click_analytics (url_id, browser, os) VALUES (:url_id, :browser, :os)");
        $stmt_analytics->execute([
            ':url_id'  => $url_id,
            ':browser' => $browser,
            ':os'      => $os
        ]);

        // 5. REDIREKSI: Lempar user secara instan ke alamat asli
        header("Location: " . $long_url);
        exit;

    } else {
        // Jika kode tidak ada di database, tendang ke halaman utama atau beri pesan error
        echo "<h3>Maaf, Link Pendek Tidak Valid atau Sudah Dihapus!</h3> <a href='index.php'>Kembali ke Beranda</a>";
    }

} catch (\PDOException $e) {
    echo "Terjadi kesalahan sistem: " . $e->getMessage();
}