<?php


class Database
{
    private const DB_HOST = '127.0.0.1';
    private const DB_PORT = '3306';
    private const DB_NAME = 'green_hill_sibolang';
    private const DB_USER = 'root';
    private const DB_PASS = '';

    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                self::DB_HOST,
                self::DB_PORT,
                self::DB_NAME
            );
            try {
                self::$instance = new PDO($dsn, self::DB_USER, self::DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                self::$instance->exec("SET time_zone = '+07:00'");
            } catch (PDOException $e) {
                http_response_code(500);
                echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Koneksi Database Bermasalah</title>';
                echo '<style>body{font-family:system-ui,sans-serif;background:#f4f7f4;color:#1b2a22;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px}';
                echo '.card{max-width:560px;background:#fff;border:1px solid #d5e1d8;border-radius:16px;padding:32px;box-shadow:0 12px 32px rgba(20,50,35,.08)}';
                echo 'h1{font-size:20px;margin:0 0 12px;color:#184a34}code{background:#eef4f0;padding:2px 6px;border-radius:6px;font-size:13px}</style></head><body>';
                echo '<div class="card"><h1>Database Belum Terhubung</h1>';
                echo '<p>Pastikan MySQL di XAMPP sudah menyala dan file <code>Database/green_hill_sibolang.sql</code> sudah di-import ke database <code>' . htmlspecialchars(self::DB_NAME) . '</code>.</p>';
                echo '<p style="font-size:13px;color:#5a6b60">Detail teknis: ' . htmlspecialchars($e->getMessage()) . '</p></div></body></html>';
                exit;
            }
        }
        return self::$instance;
    }
}
