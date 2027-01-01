<?php
/**
 * Cron Job Auto-Latih Ulang Model AWS Machine Learning
 * Jadwal rekomendasi cPanel Cron: 0 21 * * 0 (Setiap Hari Minggu pukul 21:00 WIB)
 *
 * Cara pakai:
 * 1. CLI cPanel Cron:
 *    /usr/local/bin/php /home/USER/public_html/ppg_cron_ml.php
 * 2. URL Cron (curl/wget):
 *    https://auliya.kur2021.my.id/ppg_cron_ml.php?key=c8f4a92e7b1d6034e5a8f12c9d70b3e6
 */
date_default_timezone_set('Asia/Jakarta');

$isCli = (PHP_SAPI === 'cli');
$cronSecret = 'c8f4a92e7b1d6034e5a8f12c9d70b3e6';

if (!$isCli) {
    header('Content-Type: application/json; charset=utf-8');
    $key = $_GET['key'] ?? '';
    if (!hash_equals($cronSecret, (string)$key)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Akses ditolak: key cron tidak valid.']);
        exit;
    }
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/PpgModel.php';

try {
    $db = new Database();
    $model = new PpgModel($db->getConnection());
    $state = $model->trainEwsMlModel();

    $output = [
        'success' => true,
        'message' => 'Auto-latih ulang model AWS ML berhasil dijalankan.',
        'schedule' => 'Setiap Minggu pukul 21:00 WIB',
        'mode' => $state['mode'] ?? 'cold_start',
        'sample_count' => (int)($state['sample_count'] ?? 0),
        'positive_count' => (int)($state['positive_count'] ?? 0),
        'accuracy' => (float)($state['accuracy'] ?? 0),
        'last_trained_at' => $state['last_trained_at'] ?? date('Y-m-d H:i:s'),
        'next_scheduled_at' => PpgModel::getNextSundayNightFormatted(),
    ];

    if ($isCli) {
        echo "[" . date('Y-m-d H:i:s') . "] AWS ML Auto-Train OK | Mode: {$output['mode']} | Sampel: {$output['sample_count']} | Akurasi: {$output['accuracy']}%\n";
    } else {
        echo json_encode($output, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
} catch (Exception $e) {
    if (!$isCli) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } else {
        fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] ERROR: " . $e->getMessage() . "\n");
        exit(1);
    }
}
