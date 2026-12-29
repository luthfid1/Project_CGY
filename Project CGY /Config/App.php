<?php
/**
 * Konfigurasi Aplikasi & Helper Global
 * Green Hill Taman Si Bolang — Ngamprah, Jawa Barat
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

define('APP_NAME', 'Green Hill Taman Si Bolang');
define('APP_TAGLINE', 'Hunian Tropis Sejuk di Perbukitan Ngamprah');
define('APP_LOCATION', 'Jl. Raya Taman Si Bolang No. 88, Ngamprah, Kab. Bandung Barat, Jawa Barat 40552');
define('APP_PHONE', '0812-2345-6789');
define('APP_WA_OFFICE', '6281223456789');
define('APP_EMAIL', 'halo@greenhillsibolang.id');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/Uploads');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

// Deteksi Base URL otomatis (aman untuk folder dengan spasi seperti "Project CGY ")
function base_url(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($scriptName), '/');
    // Encode spasi pada segmen path
    $segments = array_map('rawurlencode', array_filter(explode('/', $dir), 'strlen'));
    $encodedDir = empty($segments) ? '' : '/' . implode('/', $segments);
    $cleanPath = ltrim($path, '/');
    return $encodedDir . ($cleanPath !== '' ? '/' . $cleanPath : '/');
}

function asset_url(string $path): string
{
    return base_url('Assets/' . ltrim($path, '/'));
}

function upload_url(string $path): string
{
    return base_url('Uploads/' . ltrim($path, '/'));
}

function route_url(string $page, array $params = []): string
{
    $query = array_merge(['page' => $page], $params);
    return base_url('index.php?' . http_build_query($query));
}

// XSS Escaping
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Format Rupiah
function rupiah(float|int|string|null $amount, bool $withPrefix = true): string
{
    $num = (float)($amount ?? 0);
    $formatted = number_format($num, 0, ',', '.');
    return $withPrefix ? 'Rp' . $formatted : $formatted;
}

// Format Rupiah singkat (Jt / M)
function rupiah_short(float|int|string|null $amount): string
{
    $num = (float)($amount ?? 0);
    if ($num >= 1_000_000_000) {
        return 'Rp' . rtrim(rtrim(number_format($num / 1_000_000_000, 2, ',', '.'), '0'), ',') . ' M';
    }
    if ($num >= 1_000_000) {
        return 'Rp' . rtrim(rtrim(number_format($num / 1_000_000, 1, ',', '.'), '0'), ',') . ' Jt';
    }
    return rupiah($num);
}

// Format Tanggal Indonesia
function tgl_indo(?string $datetime, bool $withTime = false): string
{
    if (empty($datetime)) return '-';
    $ts = strtotime($datetime);
    if (!$ts) return '-';
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $out = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' ' . date('H:i', $ts) . ' WIB';
    }
    return $out;
}

// Normalisasi nomor WA ke format 628...
function normalize_wa(?string $phone): string
{
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if ($digits === '') return APP_WA_OFFICE;
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8')) {
        return '62' . $digits;
    }
    return $digits;
}

function wa_link(?string $phone, string $message = ''): string
{
    $number = normalize_wa($phone);
    return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

// CSRF Protection
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Auth Helpers
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user && in_array($user['role'] ?? '', $roles, true);
}

// Flash Messages
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// Label & Badge Status Unit
function unit_status_meta(string $status): array
{
    return match ($status) {
        'tersedia'   => ['label' => 'Tersedia', 'class' => 'badge-available'],
        'booked'     => ['label' => 'Booked / Hold', 'class' => 'badge-hold'],
        'proses_kpr' => ['label' => 'Proses KPR', 'class' => 'badge-process'],
        'terjual'    => ['label' => 'Terjual', 'class' => 'badge-sold'],
        'nonaktif'   => ['label' => 'Nonaktif', 'class' => 'badge-muted'],
        default      => ['label' => ucfirst($status), 'class' => 'badge-muted'],
    };
}

// Label & Urutan Pipeline Pembelian 7+1 Tahap
function pipeline_steps(): array
{
    return [
        'booking_pending' => ['step' => 1, 'label' => 'Booking Fee (Hold)', 'short' => 'Booking'],
        'booking_paid'    => ['step' => 2, 'label' => 'Booking Terverifikasi', 'short' => 'Lunas BF'],
        'pemberkasan'     => ['step' => 3, 'label' => 'Pemberkasan KPR', 'short' => 'Berkas'],
        'slik_checking'   => ['step' => 4, 'label' => 'BI Checking / SLIK OJK', 'short' => 'SLIK OJK'],
        'sp3k'            => ['step' => 5, 'label' => 'SP3K (Persetujuan Bank)', 'short' => 'SP3K'],
        'akad_ppjb'       => ['step' => 6, 'label' => 'Akad Kredit / PPJB', 'short' => 'Akad'],
        'bast'            => ['step' => 7, 'label' => 'Serah Terima Kunci (BAST)', 'short' => 'BAST'],
    ];
}

function pipeline_meta(string $status): array
{
    $map = [
        'booking_pending'        => ['label' => 'Menunggu Bayar Booking Fee', 'class' => 'badge-warning', 'step' => 1],
        'booking_paid'           => ['label' => 'Booking Fee Terverifikasi', 'class' => 'badge-info', 'step' => 2],
        'pemberkasan'            => ['label' => 'Pemberkasan KPR', 'class' => 'badge-info', 'step' => 3],
        'slik_checking'          => ['label' => 'BI Checking / SLIK OJK', 'class' => 'badge-process', 'step' => 4],
        'sp3k'                   => ['label' => 'SP3K Disetujui Bank', 'class' => 'badge-process', 'step' => 5],
        'akad_ppjb'              => ['label' => 'Akad Kredit / PPJB', 'class' => 'badge-available', 'step' => 6],
        'bast'                   => ['label' => 'Serah Terima Kunci (BAST)', 'class' => 'badge-success', 'step' => 7],
        'cancelled_by_customer'  => ['label' => 'Dibatalkan Pembeli (Hangus)', 'class' => 'badge-danger', 'step' => 0],
        'cancelled_kpr_rejected' => ['label' => 'Ditolak Bank / KPR (Refund)', 'class' => 'badge-danger', 'step' => 0],
        'expired'                => ['label' => 'Kadaluarsa (Unit Dilepas)', 'class' => 'badge-muted', 'step' => 0],
        'refunded'               => ['label' => 'Refund Selesai', 'class' => 'badge-muted', 'step' => 0],
    ];
    return $map[$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'badge-muted', 'step' => 0];
}

function survey_status_meta(string $status): array
{
    return match ($status) {
        'scheduled' => ['label' => 'Dijadwalkan', 'class' => 'badge-warning'],
        'confirmed' => ['label' => 'Dikonfirmasi', 'class' => 'badge-info'],
        'completed' => ['label' => 'Selesai', 'class' => 'badge-success'],
        'no_show'   => ['label' => 'Tidak Hadir', 'class' => 'badge-muted'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
        default     => ['label' => ucfirst($status), 'class' => 'badge-muted'],
    };
}

function doc_types(): array
{
    return [
        'ktp'                    => 'KTP Pemohon (& Pasangan jika menikah)',
        'npwp'                   => 'NPWP Pribadi',
        'kk'                     => 'Kartu Keluarga (KK)',
        'slip_gaji'              => 'Slip Gaji / Penghasilan 3 Bulan Terakhir',
        'rekening_koran'         => 'Rekening Koran 3 Bulan Terakhir',
        'surat_kerja'            => 'SK Kerja / Surat Keterangan Usaha (SKU)',
        'surat_nikah'            => 'Buku Nikah / Akta Cerai (Opsional)',
        'pas_foto'               => 'Pas Foto 3x4 (Opsional)',
        'dokumen_penolakan_bank' => 'Surat Penolakan Bank (Untuk Klaim Refund KPR)',
    ];
}

function tx_status_meta(string $status): array
{
    return match ($status) {
        'unpaid'               => ['label' => 'Belum Bayar', 'class' => 'badge-warning'],
        'pending_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'badge-info'],
        'paid'                 => ['label' => 'Lunas', 'class' => 'badge-success'],
        'overdue'              => ['label' => 'Jatuh Tempo', 'class' => 'badge-danger'],
        'forfeited'            => ['label' => 'Hangus', 'class' => 'badge-danger'],
        'refunded'             => ['label' => 'Dikembalikan (Refund)', 'class' => 'badge-muted'],
        'cancelled'            => ['label' => 'Dibatalkan', 'class' => 'badge-muted'],
        default                => ['label' => ucfirst($status), 'class' => 'badge-muted'],
    };
}

// Helper Upload Aman (validasi ekstensi + MIME real + size limit)
function handle_secure_upload(array $file, string $subDir, array $allowedExts = ['pdf', 'jpg', 'jpeg', 'png']): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errMap = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas formulir.',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih.',
        ];
        return ['ok' => false, 'error' => $errMap[$file['error'] ?? -1] ?? 'Gagal mengunggah file.'];
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran file maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Format file tidak didukung. Gunakan: ' . strtoupper(implode(', ', $allowedExts)) . '.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
    ];
    if (!isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
        return ['ok' => false, 'error' => 'Konten file tidak sesuai dengan ekstensi (validasi MIME gagal).'];
    }

    $targetDir = UPLOAD_PATH . '/' . trim($subDir, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $newName = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $targetDir . '/' . $newName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file ke server.'];
    }

    return [
        'ok'        => true,
        'path'      => trim($subDir, '/') . '/' . $newName,
        'orig_name' => basename($file['name']),
        'size'      => (int)$file['size'],
        'mime'      => $mime,
    ];
}

// Perhitungan KPR Realistis sisi Backend (konsisten dengan JS kalkulator)
function calculate_kpr_breakdown(float $harga, float $dpPercent, int $tenorYears, float $bungaTahunan, float $bookingFee, array $settings): array
{
    $npoptkp        = (float)($settings['npoptkp_amount'] ?? 80000000);
    $bphtbRate      = (float)($settings['bphtb_percent'] ?? 5) / 100;
    $ajbRate        = (float)($settings['ajb_notaris_percent'] ?? 1) / 100;
    $bbnRate        = (float)($settings['bbn_percent'] ?? 0.5) / 100;
    $provisiRate    = (float)($settings['provisi_percent'] ?? 1) / 100;
    $asuransiRate   = (float)($settings['asuransi_percent'] ?? 1.5) / 100;
    $adminAppraisal = (float)($settings['admin_appraisal_amount'] ?? 1500000);

    $totalDp        = round($harga * ($dpPercent / 100));
    $sisaDp         = max(0, $totalDp - $bookingFee);
    $plafon         = max(0, $harga - $totalDp);

    // Anuitas bulanan
    $n = max(1, $tenorYears * 12);
    $r = ($bungaTahunan / 100) / 12;
    if ($r > 0) {
        $cicilan = $plafon * ($r * pow(1 + $r, $n)) / (pow(1 + $r, $n) - 1);
    } else {
        $cicilan = $plafon / $n;
    }

    $bphtb          = round(max(0, $harga - $npoptkp) * $bphtbRate);
    $ajbNotaris     = round($harga * $ajbRate);
    $bbn            = round(max(2500000, $harga * $bbnRate));
    $provisi        = round($plafon * $provisiRate);
    $asuransi       = round($plafon * $asuransiRate);
    $biayaTambahan  = $bphtb + $ajbNotaris + $bbn + $provisi + $asuransi + $adminAppraisal;

    return [
        'harga'           => $harga,
        'booking_fee'     => $bookingFee,
        'dp_percent'      => $dpPercent,
        'total_dp'        => $totalDp,
        'sisa_dp'         => $sisaDp,
        'plafon'          => $plafon,
        'tenor_years'     => $tenorYears,
        'bunga_tahunan'   => $bungaTahunan,
        'cicilan_bulanan' => round($cicilan),
        'total_bunga'     => round(($cicilan * $n) - $plafon),
        'bphtb'           => $bphtb,
        'ajb_notaris'     => $ajbNotaris,
        'bbn'             => $bbn,
        'provisi'         => $provisi,
        'asuransi'        => $asuransi,
        'admin_appraisal' => $adminAppraisal,
        'biaya_tambahan'  => $biayaTambahan,
        'total_cash_awal' => $totalDp + $biayaTambahan,
    ];
}
