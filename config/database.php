<?php
/**
 * OneSign - Database Connection Helper
 * Menggunakan PDO (PHP Data Objects) dengan Prepared Statements
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $localConfigPath = __DIR__ . '/database.local.php';
            $local = is_file($localConfigPath) ? (require $localConfigPath) : [];

            $host     = $local['host']     ?? '127.0.0.1';
            $port     = $local['port']     ?? '5432';
            $dbname   = $local['dbname']   ?? 'onesign_db';
            $username = $local['username'] ?? 'postgres';
            $password = $local['password'] ?? '';

            $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
            if (!empty($local['sslmode'])) {
                $dsn .= ";sslmode={$local['sslmode']}";
            }
            if (!empty($local['options'])) {
                $dsn .= ";options={$local['options']}";
            }
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $username, $password, $options);
                // Selaraskan zona waktu PostgreSQL dengan Asia/Jakarta agar NOW() sesuai WIB.
                self::$instance->exec("SET TIME ZONE 'Asia/Jakarta'");
            } catch (PDOException $e) {
                error_log('Database connection error: ' . $e->getMessage());
                http_response_code(500);
                die('Layanan basis data sedang mengalami gangguan. Silakan coba beberapa saat lagi.');
            }
        }

        return self::$instance;
    }
}
