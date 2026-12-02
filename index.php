<?php
declare(strict_types=1);

/**
 * Universal Data Visualization Platform (UDVP)
 * Three-File Architecture: index.php | style.css | script.js
 * M1: Application Foundation, Authentication, RBAC, Database Bootstrap & UI Shell
 */

// ============================================================================
// 1. CONFIGURATION & RUNTIME PATHS
// ============================================================================

const UDVP_APP_NAME = 'UDVP';
const UDVP_APP_TITLE = 'Universal Data Visualization Platform';
const UDVP_VERSION = '1.0.0-m1';

define('UDVP_ROOT_DIR', __DIR__);
$_udvpPreferredRuntime = getenv('UDVP_RUNTIME_DIR') ?: (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'udvp_runtime');
if (!@is_dir($_udvpPreferredRuntime)) {
    @mkdir($_udvpPreferredRuntime, 0750, true);
}
if (!@is_dir($_udvpPreferredRuntime) || !@is_writable($_udvpPreferredRuntime)) {
    $_udvpPreferredRuntime = __DIR__ . DIRECTORY_SEPARATOR . 'udvp_runtime';
}
define('UDVP_RUNTIME_DIR', $_udvpPreferredRuntime);
define('UDVP_STORAGE_DIR', UDVP_RUNTIME_DIR . DIRECTORY_SEPARATOR . 'storage');
define('UDVP_UPLOAD_DIR', UDVP_RUNTIME_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('UDVP_LOG_DIR', UDVP_RUNTIME_DIR . DIRECTORY_SEPARATOR . 'logs');
define('UDVP_TEMP_DIR', UDVP_RUNTIME_DIR . DIRECTORY_SEPARATOR . 'temporary');

$udvpDbConfig = [
    'host' => getenv('UDVP_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('UDVP_DB_PORT') ?: '3306',
    'name' => getenv('UDVP_DB_NAME') ?: 'udvp',
    'user' => getenv('UDVP_DB_USER') ?: 'root',
    'pass' => getenv('UDVP_DB_PASS') !== false ? (string)getenv('UDVP_DB_PASS') : '',
];

// ============================================================================
// 2. LOGGING & RUNTIME INITIALIZATION
// ============================================================================

final class UdvpRuntime
{
    public static function ensureDirectories(): void
    {
        $dirs = [UDVP_RUNTIME_DIR, UDVP_STORAGE_DIR, UDVP_UPLOAD_DIR, UDVP_LOG_DIR, UDVP_TEMP_DIR];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
        }
        $htaccess = UDVP_RUNTIME_DIR . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_dir(UDVP_RUNTIME_DIR) && !file_exists($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
        }
    }

    public static function logError(string $message, array $context = []): void
    {
        self::ensureDirectories();
        $line = sprintf(
            "[%s] ERROR: %s %s\n",
            gmdate('Y-m-d\TH:i:s\Z'),
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_SLASHES) : ''
        );
        @file_put_contents(UDVP_LOG_DIR . DIRECTORY_SEPARATOR . 'udvp.log', $line, FILE_APPEND | LOCK_EX);
    }
}

// ============================================================================
// 3. DATABASE & SCHEMA BOOTSTRAP
// ============================================================================

final class UdvpDatabase
{
    private static ?PDO $pdo = null;
    private static ?string $connectionError = null;

    public static function connect(array $cfg): ?PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $cfg['name']) ?: 'udvp';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            // Try direct DB connection first (required on free shared hosts without CREATE DATABASE privilege)
            $dsnWithDb = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $dbName);
            $pdo = new PDO($dsnWithDb, $cfg['user'], $cfg['pass'], $options);
            self::migrate($pdo);
            self::$pdo = $pdo;
            return self::$pdo;
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1049) {
                try {
                    $dsnNoDb = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $cfg['host'], $cfg['port']);
                    $pdo = new PDO($dsnNoDb, $cfg['user'], $cfg['pass'], $options);
                    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $pdo->exec("USE `{$dbName}`");
                    self::migrate($pdo);
                    self::$pdo = $pdo;
                    return self::$pdo;
                } catch (Throwable $inner) {
                    $e = $inner;
                }
            }
            self::$connectionError = 'Database connection unavailable. Please verify DB host, name, user, and password.';
            UdvpRuntime::logError('DB connection failed', ['error' => $e->getMessage()]);
            return null;
        } catch (Throwable $e) {
            self::$connectionError = 'Database connection unavailable. Please verify DB host, name, user, and password.';
            UdvpRuntime::logError('DB connection failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public static function getConnectionError(): ?string
    {
        return self::$connectionError;
    }

    private static function migrate(PDO $pdo): void
    {
        $statements = [
            "CREATE TABLE IF NOT EXISTS workspaces (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                code VARCHAR(40) NOT NULL UNIQUE,
                timezone VARCHAR(64) NOT NULL DEFAULT 'UTC',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(64) NOT NULL UNIQUE,
                email VARCHAR(160) NOT NULL UNIQUE,
                full_name VARCHAR(120) NOT NULL DEFAULT '',
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('admin','analyst','operator','viewer') NOT NULL DEFAULT 'viewer',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
                locked_until DATETIME NULL,
                last_login_at DATETIME NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS audit_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NULL,
                action VARCHAR(80) NOT NULL,
                entity_type VARCHAR(64) NULL,
                entity_id VARCHAR(64) NULL,
                details_json JSON NULL,
                ip_address VARCHAR(45) NOT NULL DEFAULT '',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_audit_user (user_id),
                INDEX idx_audit_action (action, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS data_sources (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT UNSIGNED NOT NULL,
                name VARCHAR(160) NOT NULL,
                source_type ENUM('csv','xml','xlsx') NOT NULL,
                original_filename VARCHAR(255) NOT NULL,
                stored_path VARCHAR(512) NOT NULL,
                file_hash CHAR(64) NOT NULL,
                file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
                status ENUM('uploaded','mapped','validating','processed','failed') NOT NULL DEFAULT 'uploaded',
                row_count INT UNSIGNED NOT NULL DEFAULT 0,
                valid_count INT UNSIGNED NOT NULL DEFAULT 0,
                error_count INT UNSIGNED NOT NULL DEFAULT 0,
                detected_schema_json JSON NULL,
                field_mapping_json JSON NULL,
                uploaded_by INT UNSIGNED NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                processed_at DATETIME NULL,
                INDEX idx_ds_ws (workspace_id, created_at),
                INDEX idx_ds_hash (workspace_id, file_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS import_records (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                source_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                row_index INT UNSIGNED NOT NULL,
                record_hash CHAR(64) NOT NULL,
                machine_id VARCHAR(80) NULL,
                recorded_at DATETIME NULL,
                end_at DATETIME NULL,
                output_qty DECIMAL(14,4) NULL,
                target_qty DECIMAL(14,4) NULL,
                good_qty DECIMAL(14,4) NULL,
                reject_qty DECIMAL(14,4) NULL,
                downtime_sec INT UNSIGNED NULL,
                cycle_time_sec DECIMAL(12,4) NULL,
                status_text VARCHAR(64) NULL,
                raw_json JSON NULL,
                is_valid TINYINT(1) NOT NULL DEFAULT 1,
                INDEX idx_ir_ws_time (workspace_id, recorded_at),
                INDEX idx_ir_ws_machine (workspace_id, machine_id, recorded_at),
                INDEX idx_ir_source_valid (source_id, is_valid),
                INDEX idx_ir_hash (source_id, record_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS import_errors (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                source_id BIGINT UNSIGNED NOT NULL,
                row_index INT UNSIGNED NOT NULL,
                field_name VARCHAR(80) NOT NULL,
                error_code VARCHAR(40) NOT NULL,
                error_message VARCHAR(255) NOT NULL,
                raw_value VARCHAR(255) NULL,
                INDEX idx_ie_source (source_id, row_index)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS kpi_definitions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT UNSIGNED NOT NULL,
                kpi_key VARCHAR(64) NOT NULL,
                name VARCHAR(120) NOT NULL,
                category VARCHAR(64) NOT NULL DEFAULT 'production',
                description VARCHAR(255) NOT NULL DEFAULT '',
                formula_text VARCHAR(255) NOT NULL DEFAULT '',
                unit VARCHAR(32) NOT NULL DEFAULT '',
                required_fields_json JSON NOT NULL,
                chart_types_json JSON NOT NULL,
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                config_json JSON NULL,
                UNIQUE KEY uniq_kpi_ws (workspace_id, kpi_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS dashboards (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT UNSIGNED NOT NULL,
                title VARCHAR(140) NOT NULL,
                description VARCHAR(255) NOT NULL DEFAULT '',
                status ENUM('draft','published') NOT NULL DEFAULT 'draft',
                layout_json JSON NOT NULL,
                created_by INT UNSIGNED NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                published_at DATETIME NULL,
                INDEX idx_dash_ws (workspace_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS notifications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                workspace_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NULL,
                severity ENUM('info','warning','error') NOT NULL DEFAULT 'info',
                title VARCHAR(140) NOT NULL,
                message VARCHAR(255) NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_notif_ws (workspace_id, is_read, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS system_settings (
                setting_key VARCHAR(80) PRIMARY KEY,
                setting_value TEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($statements as $sql) {
            $pdo->exec($sql);
        }

        $wsCount = (int)$pdo->query("SELECT COUNT(*) FROM workspaces")->fetchColumn();
        if ($wsCount === 0) {
            $stmt = $pdo->prepare("INSERT INTO workspaces (name, code, timezone) VALUES (?, ?, ?)");
            $stmt->execute(['Plant Alpha — Main Facility', 'PLANT-A', 'UTC']);
        }
    }
}

// ============================================================================
// 4. SECURITY, SESSION, CSRF, AUTHENTICATION & RBAC
// ============================================================================

final class UdvpSecurity
{
    public const SECTIONS = [
        'overview'        => ['label' => 'Overview',        'roles' => ['admin', 'analyst', 'operator', 'viewer']],
        'operations'      => ['label' => 'Operations',      'roles' => ['admin', 'analyst', 'operator', 'viewer']],
        'machines'        => ['label' => 'Machines',        'roles' => ['admin', 'analyst', 'operator', 'viewer']],
        'data-management' => ['label' => 'Data Management', 'roles' => ['admin', 'analyst', 'operator']],
        'data-explorer'   => ['label' => 'Data Explorer',   'roles' => ['admin', 'analyst']],
        'data-quality'    => ['label' => 'Data Quality',    'roles' => ['admin', 'analyst']],
        'kpi-discovery'   => ['label' => 'KPI Discovery',   'roles' => ['admin', 'analyst']],
        'kpi-management'  => ['label' => 'KPI Management',  'roles' => ['admin', 'analyst']],
        'dashboards'      => ['label' => 'Dashboards',      'roles' => ['admin', 'analyst', 'operator', 'viewer']],
        'reports'         => ['label' => 'Reports',         'roles' => ['admin', 'analyst', 'operator', 'viewer']],
        'administration'  => ['label' => 'Administration',  'roles' => ['admin']],
        'settings'        => ['label' => 'Settings',        'roles' => ['admin', 'analyst', 'operator', 'viewer']],
    ];

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('UDVP_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function sendSecurityHeaders(bool $isJson = false): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        } else {
            header('Content-Type: text/html; charset=utf-8');
        }
    }

    public static function csrfToken(): string
    {
        return (string)($_SESSION['csrf_token'] ?? '');
    }

    public static function verifyCsrf(): bool
    {
        $sessionToken = self::csrfToken();
        $headerToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $postToken = (string)($_POST['csrf_token'] ?? '');
        $provided = $headerToken !== '' ? $headerToken : $postToken;
        return $sessionToken !== '' && $provided !== '' && hash_equals($sessionToken, $provided);
    }

    public static function clientIp(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function audit(PDO $pdo, ?int $userId, string $action, ?string $entityType = null, ?string $entityId = null, array $details = []): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details_json, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $userId,
            $action,
            $entityType,
            $entityId,
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            self::clientIp(),
        ]);
    }

    public static function needsFirstRunSetup(PDO $pdo): bool
    {
        return (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0;
    }

    public static function currentUser(PDO $pdo): ?array
    {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        $stmt = $pdo->prepare("SELECT id, username, email, full_name, role, is_active, last_login_at FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $user = $stmt->fetch();
        if (!$user || (int)$user['is_active'] !== 1) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }

    public static function allowedSections(string $role): array
    {
        $allowed = [];
        foreach (self::SECTIONS as $key => $meta) {
            if (in_array($role, $meta['roles'], true)) {
                $allowed[] = $key;
            }
        }
        return $allowed;
    }

    public static function canAccessSection(string $role, string $section): bool
    {
        return isset(self::SECTIONS[$section]) && in_array($role, self::SECTIONS[$section]['roles'], true);
    }
}

// ============================================================================
// 5. FILE PARSERS, DATA UNDERSTANDING & INGESTION ENGINE (M2)
// ============================================================================

final class UdvpIngest
{
    public const MAX_FILE_BYTES = 52428800; // 50 MB
    public const MAX_ROWS = 250000;
    public const MAX_XML_DEPTH = 16;
    public const MAX_XLSX_UNCOMPRESSED = 104857600; // 100 MB
    public const MAX_XLSX_RATIO = 25;
    public const BATCH_SIZE = 500;

    public const CANONICAL_FIELDS = [
        'machine_id'     => 'Machine / Asset ID',
        'recorded_at'    => 'Timestamp / Start Time',
        'end_at'         => 'End Time',
        'output_qty'     => 'Output Quantity',
        'target_qty'     => 'Target Quantity',
        'good_qty'       => 'Good Quantity',
        'reject_qty'     => 'Rejected / Scrap Quantity',
        'downtime_sec'   => 'Downtime (seconds)',
        'cycle_time_sec' => 'Cycle Time (seconds)',
        'status_text'    => 'Machine / Run Status',
    ];

    public static function validateUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed (code ' . (int)($file['error'] ?? -1) . ').');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw new RuntimeException('File size must be between 1 byte and 50 MB.');
        }
        $origName = basename((string)($file['name'] ?? 'upload'));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xml', 'xlsx'], true)) {
            throw new RuntimeException('Unsupported file type. Only CSV, XML, and XLSX files are allowed.');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Invalid upload source.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        $allowedMimes = [
            'csv'  => ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel', 'text/x-comma-separated-values'],
            'xml'  => ['text/xml', 'application/xml', 'text/plain'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        ];
        if (!in_array($mime, $allowedMimes[$ext], true)) {
            throw new RuntimeException("File MIME type ({$mime}) does not match .{$ext} format.");
        }

        return ['ext' => $ext, 'name' => $origName, 'size' => $size, 'tmp' => $tmpPath];
    }

    public static function streamRows(string $path, string $type, callable $onRow, int $limit = self::MAX_ROWS): array
    {
        return match ($type) {
            'csv'  => self::streamCsv($path, $onRow, $limit),
            'xml'  => self::streamXml($path, $onRow, $limit),
            'xlsx' => self::streamXlsx($path, $onRow, $limit),
            default => throw new RuntimeException('Unsupported source type.'),
        };
    }

    private static function streamCsv(string $path, callable $onRow, int $limit): array
    {
        $fh = fopen($path, 'rb');
        if (!$fh) {
            throw new RuntimeException('Unable to open CSV file.');
        }
        try {
            $firstLine = fgets($fh);
            if ($firstLine === false) {
                throw new RuntimeException('CSV file is empty.');
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
            $delimiters = [',', ';', "\t"];
            $bestDelim = ',';
            $bestCount = 0;
            foreach ($delimiters as $d) {
                $cnt = count(str_getcsv($firstLine, $d, '"', '\\'));
                if ($cnt > $bestCount) {
                    $bestCount = $cnt;
                    $bestDelim = $d;
                }
            }
            rewind($fh);
            $headers = null;
            $rowIndex = 0;
            while (($row = fgetcsv($fh, 0, $bestDelim, '"', '\\')) !== false) {
                if ($headers === null) {
                    if (!empty($row[0])) {
                        $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$row[0]);
                    }
                    $headers = self::normalizeHeaders($row);
                    continue;
                }
                if (count($row) === 1 && trim((string)$row[0]) === '') {
                    continue;
                }
                $rowIndex++;
                if ($rowIndex > $limit) {
                    break;
                }
                $assoc = [];
                foreach ($headers as $i => $col) {
                    $val = isset($row[$i]) ? trim((string)$row[$i]) : '';
                    $assoc[$col] = $val;
                }
                $onRow($rowIndex, $assoc);
            }
            if ($headers === null) {
                throw new RuntimeException('CSV header row not found.');
            }
            return ['headers' => $headers, 'rowsRead' => $rowIndex];
        } finally {
            fclose($fh);
        }
    }

    private static function streamXml(string $path, callable $onRow, int $limit): array
    {
        $fh = fopen($path, 'rb');
        if (!$fh) {
            throw new RuntimeException('Unable to open XML file.');
        }
        $head = fread($fh, 16384) ?: '';
        fclose($fh);
        if (stripos($head, '<!DOCTYPE') !== false || stripos($head, '<!ENTITY') !== false) {
            throw new RuntimeException('XML rejected: DOCTYPE and ENTITY declarations are prohibited.');
        }

        $reader = new XMLReader();
        if (!$reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Unable to parse XML file.');
        }

        $headersMap = [];
        $rowIndex = 0;
        $recordTag = null;
        $currentRow = null;
        $currentField = null;

        try {
            while (@$reader->read()) {
                if ($reader->nodeType === XMLReader::DOC_TYPE || $reader->nodeType === XMLReader::ENTITY_REF) {
                    throw new RuntimeException('XML rejected: prohibited DTD or entity reference.');
                }
                if ($reader->depth > self::MAX_XML_DEPTH) {
                    throw new RuntimeException('XML rejected: maximum nesting depth exceeded.');
                }

                if ($reader->nodeType === XMLReader::ELEMENT) {
                    if ($reader->depth === 1) {
                        if ($recordTag === null) {
                            $recordTag = $reader->name;
                        }
                        if ($reader->name === $recordTag) {
                            $currentRow = [];
                            if ($reader->hasAttributes) {
                                while ($reader->moveToNextAttribute()) {
                                    $k = self::cleanHeader($reader->name);
                                    $currentRow[$k] = trim($reader->value);
                                    $headersMap[$k] = true;
                                }
                                $reader->moveToElement();
                            }
                        }
                    } elseif ($reader->depth >= 2 && $currentRow !== null) {
                        $currentField = self::cleanHeader($reader->name);
                        $headersMap[$currentField] = true;
                        if (!isset($currentRow[$currentField])) {
                            $currentRow[$currentField] = '';
                        }
                    }
                } elseif (($reader->nodeType === XMLReader::TEXT || $reader->nodeType === XMLReader::CDATA) && $currentRow !== null && $currentField !== null) {
                    $currentRow[$currentField] .= trim($reader->value);
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
                    if ($reader->depth === 1 && $currentRow !== null && $reader->name === $recordTag) {
                        $rowIndex++;
                        if ($rowIndex > $limit) {
                            break;
                        }
                        $onRow($rowIndex, $currentRow);
                        $currentRow = null;
                        $currentField = null;
                    } elseif ($reader->depth === 2) {
                        $currentField = null;
                    }
                }
            }
        } finally {
            $reader->close();
        }

        return ['headers' => array_keys($headersMap), 'rowsRead' => $rowIndex];
    }

    private static function streamXlsx(string $path, callable $onRow, int $limit): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Invalid XLSX archive.');
        }

        try {
            $totalUncompressed = 0;
            $sheetEntry = null;
            $hasSharedStrings = false;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!$stat) {
                    continue;
                }
                $name = (string)$stat['name'];
                $lower = strtolower($name);
                if (str_contains($lower, 'vbaproject.bin') || str_contains($lower, 'externallink')) {
                    throw new RuntimeException('XLSX rejected: macros and external links are not permitted.');
                }
                $uncomp = (int)$stat['size'];
                $comp = max(1, (int)$stat['comp_size']);
                $totalUncompressed += $uncomp;
                if ($totalUncompressed > self::MAX_XLSX_UNCOMPRESSED || ($uncomp / $comp) > self::MAX_XLSX_RATIO && $uncomp > 1048576) {
                    throw new RuntimeException('XLSX rejected: archive exceeds safe decompression limits.');
                }
                if ($lower === 'xl/sharedstrings.xml') {
                    $hasSharedStrings = true;
                }
                if ($sheetEntry === null && preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $sheetEntry = $name;
                }
            }

            if ($sheetEntry === null) {
                throw new RuntimeException('XLSX rejected: no worksheet found.');
            }

            $sharedStrings = [];
            if ($hasSharedStrings) {
                $ssXml = $zip->getFromName('xl/sharedStrings.xml');
                if ($ssXml !== false) {
                    if (strlen($ssXml) > 52428800) {
                        throw new RuntimeException('XLSX rejected: sharedStrings.xml exceeds memory limit.');
                    }
                    if (stripos($ssXml, '<!DOCTYPE') !== false || stripos($ssXml, '<!ENTITY') !== false) {
                        throw new RuntimeException('XLSX rejected: prohibited DTD in sharedStrings.');
                    }
                    $sr = new XMLReader();
                    $sr->xml($ssXml, null, LIBXML_NONET | LIBXML_COMPACT);
                    $inSi = false;
                    $buf = '';
                    while (@$sr->read()) {
                        if ($sr->nodeType === XMLReader::ELEMENT && $sr->name === 'si') {
                            $inSi = true;
                            $buf = '';
                        } elseif (($sr->nodeType === XMLReader::TEXT || $sr->nodeType === XMLReader::CDATA) && $inSi) {
                            $buf .= $sr->value;
                        } elseif ($sr->nodeType === XMLReader::END_ELEMENT && $sr->name === 'si') {
                            $sharedStrings[] = trim($buf);
                            $inSi = false;
                        }
                    }
                    $sr->close();
                    unset($ssXml);
                }
            }

            $sheetStream = $zip->getStream($sheetEntry);
            if (!$sheetStream) {
                throw new RuntimeException('Unable to read XLSX worksheet stream.');
            }

            $tmpSheet = tempnam(UDVP_TEMP_DIR, 'xlsx_');
            $out = fopen($tmpSheet, 'wb');
            stream_copy_to_stream($sheetStream, $out);
            fclose($out);
            fclose($sheetStream);

            try {
                $reader = new XMLReader();
                $reader->open($tmpSheet, null, LIBXML_NONET | LIBXML_COMPACT);
                $headers = null;
                $rowIndex = 0;
                $rowCells = [];
                $cellCol = null;
                $cellType = '';
                $inVal = false;
                $valBuf = '';

                while (@$reader->read()) {
                    if ($reader->nodeType === XMLReader::DOC_TYPE || $reader->nodeType === XMLReader::ENTITY_REF) {
                        throw new RuntimeException('XLSX rejected: prohibited DTD in worksheet.');
                    }
                    if ($reader->nodeType === XMLReader::ELEMENT) {
                        if ($reader->name === 'row') {
                            $rowCells = [];
                        } elseif ($reader->name === 'c') {
                            $ref = (string)$reader->getAttribute('r');
                            $cellCol = self::colIndexFromRef($ref);
                            $cellType = (string)$reader->getAttribute('t');
                            $valBuf = '';
                        } elseif ($reader->name === 'v' || $reader->name === 't') {
                            $inVal = true;
                            $valBuf = '';
                        }
                    } elseif (($reader->nodeType === XMLReader::TEXT || $reader->nodeType === XMLReader::CDATA) && $inVal) {
                        $valBuf .= $reader->value;
                    } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
                        if ($reader->name === 'v' || $reader->name === 't') {
                            $inVal = false;
                        } elseif ($reader->name === 'c' && $cellCol !== null) {
                            $resolved = trim($valBuf);
                            if ($cellType === 's' && is_numeric($resolved)) {
                                $resolved = $sharedStrings[(int)$resolved] ?? '';
                            }
                            $rowCells[$cellCol] = $resolved;
                            $cellCol = null;
                        } elseif ($reader->name === 'row') {
                            if (empty($rowCells)) {
                                continue;
                            }
                            $maxCol = max(array_keys($rowCells));
                            $flat = [];
                            for ($c = 0; $c <= $maxCol; $c++) {
                                $flat[] = $rowCells[$c] ?? '';
                            }
                            if ($headers === null) {
                                $headers = self::normalizeHeaders($flat);
                            } else {
                                $rowIndex++;
                                if ($rowIndex > $limit) {
                                    break;
                                }
                                $assoc = [];
                                foreach ($headers as $idx => $h) {
                                    $assoc[$h] = $flat[$idx] ?? '';
                                }
                                $onRow($rowIndex, $assoc);
                            }
                        }
                    }
                }
                $reader->close();
                return ['headers' => $headers ?? [], 'rowsRead' => $rowIndex];
            } finally {
                @unlink($tmpSheet);
            }
        } finally {
            $zip->close();
        }
    }

    private static function colIndexFromRef(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/i', $ref, $m)) {
            return 0;
        }
        $letters = strtoupper($m[1]);
        $col = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $col = $col * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $col - 1);
    }

    private static function cleanHeader(string $name): string
    {
        $clean = trim(preg_replace('/\s+/', '_', $name));
        return $clean !== '' ? $clean : 'column';
    }

    private static function normalizeHeaders(array $raw): array
    {
        $seen = [];
        $out = [];
        foreach ($raw as $i => $val) {
            $base = self::cleanHeader((string)$val);
            if ($base === 'column') {
                $base = 'col_' . ($i + 1);
            }
            $name = $base;
            $n = 2;
            while (isset($seen[$name])) {
                $name = $base . '_' . $n++;
            }
            $seen[$name] = true;
            $out[] = $name;
        }
        return $out;
    }

    public static function profileAndRecommend(string $path, string $type): array
    {
        $preview = [];
        $samples = [];
        $meta = self::streamRows($path, $type, static function (int $idx, array $row) use (&$preview, &$samples): void {
            if ($idx <= 25) {
                $preview[] = $row;
            }
            if ($idx <= 200) {
                $samples[] = $row;
            }
        }, 200);

        $headers = $meta['headers'];
        $fields = [];
        foreach ($headers as $h) {
            $vals = array_column($samples, $h);
            $nonEmpty = array_values(array_filter($vals, static fn($v) => $v !== '' && $v !== null));
            $missing = count($vals) - count($nonEmpty);
            $detectedType = self::inferColumnType($nonEmpty);
            $fields[] = [
                'name' => $h,
                'type' => $detectedType,
                'missingInSample' => $missing,
                'sampleValues' => array_slice($nonEmpty, 0, 3),
            ];
        }

        $recommended = self::recommendMapping($headers);
        return [
            'headers' => $headers,
            'fields' => $fields,
            'preview' => $preview,
            'recommendedMapping' => $recommended,
        ];
    }

    private static function inferColumnType(array $values): string
    {
        if (empty($values)) {
            return 'string';
        }
        $intCount = 0;
        $decCount = 0;
        $dateCount = 0;
        foreach ($values as $v) {
            $s = trim((string)$v);
            if (preg_match('/^-?\d+$/', $s)) {
                $intCount++;
            } elseif (is_numeric($s)) {
                $decCount++;
            } elseif (strlen($s) >= 8 && strtotime($s) !== false) {
                $dateCount++;
            }
        }
        $total = count($values);
        if ($dateCount / $total >= 0.7) {
            return 'datetime';
        }
        if ($intCount / $total >= 0.8) {
            return 'integer';
        }
        if (($intCount + $decCount) / $total >= 0.8) {
            return 'decimal';
        }
        return 'string';
    }

    private static function recommendMapping(array $headers): array
    {
        $patterns = [
            'machine_id'     => ['machine_id', 'machine', 'asset_id', 'asset', 'equipment', 'line_id', 'station'],
            'recorded_at'    => ['recorded_at', 'timestamp', 'date_time', 'datetime', 'start_time', 'created_at', 'date', 'time'],
            'end_at'         => ['end_at', 'end_time', 'finish_time', 'completed_at', 'stop_time'],
            'output_qty'     => ['output_qty', 'output', 'produced_qty', 'actual_qty', 'quantity', 'qty', 'units', 'total_qty'],
            'target_qty'     => ['target_qty', 'target', 'planned_qty', 'plan_qty', 'goal_qty'],
            'good_qty'       => ['good_qty', 'good', 'ok_qty', 'passed_qty', 'accepted_qty'],
            'reject_qty'     => ['reject_qty', 'rejected', 'scrap_qty', 'scrap', 'defect_qty', 'defects'],
            'downtime_sec'   => ['downtime_sec', 'downtime', 'downtime_seconds', 'stop_sec', 'downtime_min'],
            'cycle_time_sec' => ['cycle_time_sec', 'cycle_time', 'cycletime', 'cycle_sec', 'duration_sec'],
            'status_text'    => ['status', 'state', 'machine_status', 'run_status', 'mode'],
        ];

        $mapping = [];
        $usedHeaders = [];
        foreach ($patterns as $canonical => $candidates) {
            $mapping[$canonical] = '';
            $matches = [];
            foreach ($headers as $h) {
                if (isset($usedHeaders[$h])) {
                    continue;
                }
                $norm = strtolower(preg_replace('/[^a-z0-9]+/', '_', $h));
                foreach ($candidates as $cand) {
                    if ($norm === $cand || str_contains($norm, $cand)) {
                        $matches[] = $h;
                        break;
                    }
                }
            }
            // Never guess when multiple candidate columns match the same canonical field
            if (count($matches) === 1) {
                $mapping[$canonical] = $matches[0];
                $usedHeaders[$matches[0]] = true;
            }
        }
        return $mapping;
    }

    public static function processSource(PDO $pdo, array $source, array $mapping, int $userId): array
    {
        $sourceId = (int)$source['id'];
        $wsId = (int)$source['workspace_id'];
        $path = (string)$source['stored_path'];
        $type = (string)$source['source_type'];

        if (!is_file($path)) {
            throw new RuntimeException('Stored source file is missing on server.');
        }

        $pdo->prepare("DELETE FROM import_records WHERE source_id = ?")->execute([$sourceId]);
        $pdo->prepare("DELETE FROM import_errors WHERE source_id = ?")->execute([$sourceId]);
        $pdo->prepare("UPDATE data_sources SET status = 'validating', field_mapping_json = ? WHERE id = ?")
            ->execute([json_encode($mapping, JSON_UNESCAPED_UNICODE), $sourceId]);

        $insertRecord = $pdo->prepare(
            "INSERT INTO import_records
             (source_id, workspace_id, row_index, record_hash, machine_id, recorded_at, end_at, output_qty, target_qty, good_qty, reject_qty, downtime_sec, cycle_time_sec, status_text, raw_json, is_valid)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $insertError = $pdo->prepare(
            "INSERT INTO import_errors (source_id, row_index, field_name, error_code, error_message, raw_value)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $seenHashes = [];
        $total = 0;
        $valid = 0;
        $errors = 0;
        $batchCount = 0;

        $pdo->beginTransaction();
        try {
            self::streamRows($path, $type, static function (int $rowIndex, array $raw) use (
                $pdo, $insertRecord, $insertError, $sourceId, $wsId, $mapping,
                &$seenHashes, &$total, &$valid, &$errors, &$batchCount
            ): void {
                $total++;
                $rowErrors = [];
                $get = static fn(string $canon): string => !empty($mapping[$canon]) ? trim((string)($raw[$mapping[$canon]] ?? '')) : '';

                $machineId = $get('machine_id');
                $recAtRaw  = $get('recorded_at');
                $endAtRaw  = $get('end_at');
                $outRaw    = $get('output_qty');
                $tgtRaw    = $get('target_qty');
                $goodRaw   = $get('good_qty');
                $rejRaw    = $get('reject_qty');
                $dtRaw     = $get('downtime_sec');
                $ctRaw     = $get('cycle_time_sec');
                $statusTxt = $get('status_text');

                $recAt = self::parseDate($recAtRaw, 'recorded_at', $rowErrors);
                $endAt = self::parseDate($endAtRaw, 'end_at', $rowErrors);
                if ($recAt !== null && $endAt !== null && strtotime($endAt) < strtotime($recAt)) {
                    $rowErrors[] = ['end_at', 'INVALID_RANGE', 'End time is earlier than start timestamp.', $endAtRaw];
                }

                $outQty  = self::parseNum($outRaw, 'output_qty', true, $rowErrors);
                $tgtQty  = self::parseNum($tgtRaw, 'target_qty', true, $rowErrors);
                $goodQty = self::parseNum($goodRaw, 'good_qty', true, $rowErrors);
                $rejQty  = self::parseNum($rejRaw, 'reject_qty', true, $rowErrors);
                $dtSec   = self::parseNum($dtRaw, 'downtime_sec', true, $rowErrors);
                $ctSec   = self::parseNum($ctRaw, 'cycle_time_sec', true, $rowErrors);

                if ($ctSec === null && $recAt !== null && $endAt !== null && empty($rowErrors)) {
                    $diff = strtotime($endAt) - strtotime($recAt);
                    if ($diff >= 0) {
                        $ctSec = (float)$diff;
                    }
                }

                $rowHash = hash('sha256', json_encode($raw, JSON_UNESCAPED_UNICODE));
                if (isset($seenHashes[$rowHash])) {
                    $rowErrors[] = ['_row', 'DUPLICATE_ROW', 'Duplicate record detected within file.', (string)$rowIndex];
                }
                $seenHashes[$rowHash] = true;

                $isValid = empty($rowErrors) ? 1 : 0;
                if ($isValid === 1) {
                    $valid++;
                } else {
                    $errors++;
                    foreach ($rowErrors as [$fld, $code, $msg, $rawVal]) {
                        $insertError->execute([$sourceId, $rowIndex, $fld, $code, $msg, substr((string)$rawVal, 0, 250)]);
                    }
                }

                $insertRecord->execute([
                    $sourceId,
                    $wsId,
                    $rowIndex,
                    $rowHash,
                    $machineId !== '' ? substr($machineId, 0, 80) : null,
                    $recAt,
                    $endAt,
                    $outQty,
                    $tgtQty,
                    $goodQty,
                    $rejQty,
                    $dtSec !== null ? (int)round($dtSec) : null,
                    $ctSec,
                    $statusTxt !== '' ? substr($statusTxt, 0, 64) : null,
                    json_encode($raw, JSON_UNESCAPED_UNICODE),
                    $isValid,
                ]);

                $batchCount++;
                if ($batchCount >= self::BATCH_SIZE) {
                    $pdo->commit();
                    $pdo->beginTransaction();
                    $batchCount = 0;
                }
            });
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->prepare("UPDATE data_sources SET status = 'failed' WHERE id = ?")->execute([$sourceId]);
            throw $e;
        }

        $pdo->prepare(
            "UPDATE data_sources
             SET status = 'processed', row_count = ?, valid_count = ?, error_count = ?, processed_at = NOW()
             WHERE id = ?"
        )->execute([$total, $valid, $errors, $sourceId]);

        $pdo->prepare(
            "INSERT INTO notifications (workspace_id, user_id, severity, title, message)
             VALUES (?, ?, ?, ?, ?)"
        )->execute([
            $wsId,
            $userId,
            $errors > 0 ? 'warning' : 'info',
            'Data Import Processed',
            sprintf('%s: %d valid of %d rows (%d error rows).', $source['original_filename'], $valid, $total, $errors),
        ]);

        UdvpSecurity::audit($pdo, $userId, 'data.process', 'data_source', (string)$sourceId, [
            'rows' => $total,
            'valid' => $valid,
            'errors' => $errors,
        ]);

        return ['rowCount' => $total, 'validCount' => $valid, 'errorCount' => $errors];
    }

    private static function parseDate(string $val, string $field, array &$errors): ?string
    {
        if ($val === '') {
            return null;
        }
        $ts = strtotime($val);
        if ($ts === false) {
            $errors[] = [$field, 'INVALID_DATETIME', "Invalid date/time format for {$field}.", $val];
            return null;
        }
        return date('Y-m-d H:i:s', $ts);
    }

    private static function parseNum(string $val, string $field, bool $nonNeg, array &$errors): ?float
    {
        if ($val === '') {
            return null;
        }
        $clean = str_replace(',', '', $val);
        if (!is_numeric($clean)) {
            $errors[] = [$field, 'INVALID_NUMBER', "Expected numeric value for {$field}.", $val];
            return null;
        }
        $num = (float)$clean;
        if ($nonNeg && $num < 0) {
            $errors[] = [$field, 'NEGATIVE_VALUE', "Negative value not allowed for {$field}.", $val];
            return null;
        }
        return $num;
    }
}

// ============================================================================
// 6. DATA INTELLIGENCE ENGINE (M9)
// ============================================================================

final class UdvpIntelligence
{
    public static function analyzeWorkspace(PDO $pdo, int $wsId): array
    {
        $universalFields = UdvpAnalytics::getUniversalFields($pdo, $wsId);
        $canon = UdvpAnalytics::getAvailableFields($pdo, $wsId);
        $total = $canon['totalValid'];

        // Sample up to 300 rows of raw_json to compute real distinct/missing/type stats per column
        $rows = [];
        if ($total > 0) {
            $stmt = $pdo->prepare("SELECT raw_json FROM import_records WHERE workspace_id = ? AND is_valid = 1 ORDER BY id DESC LIMIT 300");
            $stmt->execute([$wsId]);
            while ($r = $stmt->fetch()) {
                $dec = json_decode((string)$r['raw_json'], true);
                if (is_array($dec)) {
                    $rows[] = $dec;
                }
            }
        }

        $sampleCount = count($rows);
        $fieldIntel = [];
        foreach ($universalFields as $uf) {
            $name = $uf['name'];
            $vals = [];
            $missing = 0;
            foreach ($rows as $r) {
                $v = isset($r[$name]) ? trim((string)$r[$name]) : '';
                if ($v === '') {
                    $missing++;
                } else {
                    $vals[] = $v;
                }
            }
            $nonEmptyCount = count($vals);
            $distinctVals = array_values(array_unique($vals));
            $distinctCount = count($distinctVals);
            $uniqueRatio = $nonEmptyCount > 0 ? ($distinctCount / $nonEmptyCount) : 0.0;

            $fieldIntel[] = self::classifyColumn($name, $uf['type'], $vals, $sampleCount, $missing, $distinctCount, $uniqueRatio);
        }

        $autoClass = self::classifyDataset($canon['available'], $fieldIntel, $total);
        $overrideStmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $overrideStmt->execute(["ws_{$wsId}_dataset_class"]);
        $override = $overrideStmt->fetchColumn();
        $validClasses = ['master_reference', 'production_transaction', 'machine_telemetry', 'quality_inspection', 'financial_transactional', 'general_tabular', 'mixed', 'unknown'];
        if ($override !== false && in_array($override, $validClasses, true)) {
            $autoClass['type'] = $override;
            $autoClass['label'] = self::classLabel($override);
            $autoClass['isOverridden'] = true;
        } else {
            $autoClass['isOverridden'] = false;
        }

        return [
            'datasetClass' => $autoClass,
            'fields' => $fieldIntel,
            'canonicalAvailable' => $canon['available'],
            'totalRecords' => $total,
        ];
    }

    public static function classLabel(string $type): string
    {
        return match ($type) {
            'master_reference' => 'Master / Reference Data',
            'production_transaction' => 'Production / Manufacturing Data',
            'machine_telemetry' => 'Machine Telemetry Data',
            'quality_inspection' => 'Quality & Inspection Data',
            'financial_transactional' => 'Financial & Transactional Data',
            'general_tabular' => 'General Tabular Dataset',
            'mixed' => 'Mixed Dataset',
            default => 'Unknown Dataset',
        };
    }

    private static function classifyColumn(
        string $name,
        string $rawType,
        array $vals,
        int $sampleCount,
        int $missing,
        int $distinctCount,
        float $uniqueRatio
    ): array {
        $norm = strtolower($name);
        $role = 'Unknown';
        $confidence = 60;
        $reason = 'Inferred from data type and distribution.';

        if ($rawType === 'datetime' || preg_match('/(timestamp|date|time|_at$)/', $norm)) {
            $role = 'Timestamp';
            $confidence = 92;
            $reason = 'Datetime values or temporal column naming.';
        } elseif (preg_match('/(part_code|part_id|sku|item_code|asset_id|machine_id|serial|uuid|^id$|_id$|_code$)/', $norm) || ($rawType === 'string' && $uniqueRatio >= 0.9 && $distinctCount >= 3)) {
            $role = 'Identifier';
            $confidence = $uniqueRatio >= 0.9 ? 94 : 80;
            $reason = sprintf('Identifier pattern (%d unique of %d non-empty values).', $distinctCount, max(1, $sampleCount - $missing));
        } elseif (preg_match('/(desc|description|note|comment|remark|label|refference|reference)/', $norm)) {
            $role = 'Description';
            $confidence = 85;
            $reason = 'Descriptive text or reference label naming.';
        } elseif (preg_match('/(status|state|mode|result|pass_fail)/', $norm)) {
            $role = 'Status';
            $confidence = 88;
            $reason = 'Operational or inspection status naming.';
        } elseif (preg_match('/(cycle_time|downtime|duration|elapsed|_sec$|_min$)/', $norm) && in_array($rawType, ['integer', 'decimal'], true)) {
            $role = 'Duration';
            $confidence = 90;
            $reason = 'Numeric duration naming.';
        } elseif (preg_match('/(output|target|good|reject|scrap|defect|qty|quantity|units|count)/', $norm) && in_array($rawType, ['integer', 'decimal'], true)) {
            $role = 'Quantity';
            $confidence = 90;
            $reason = 'Numeric production/inspection quantity naming.';
        } elseif (preg_match('/(temp|temperature|vibration|pressure|rpm|voltage|current|amp|watt|humidity|torque)/', $norm) && in_array($rawType, ['integer', 'decimal'], true)) {
            $role = 'Measurement';
            $confidence = 90;
            $reason = 'Physical sensor measurement naming.';
        } elseif (in_array($rawType, ['integer', 'decimal'], true)) {
            $role = 'Reference attribute';
            $confidence = 78;
            $reason = 'Numeric specification/attribute without production or sensor naming.';
        } elseif ($distinctCount >= 2 && $distinctCount <= 15 && $uniqueRatio < 0.6) {
            $role = 'Category';
            $confidence = 86;
            $reason = sprintf('Low-cardinality grouping (%d distinct values).', $distinctCount);
        } elseif ($distinctCount <= 2 && count(array_intersect(array_map('strtolower', $vals), ['true', 'false', 'yes', 'no', '0', '1'])) > 0) {
            $role = 'Boolean';
            $confidence = 85;
            $reason = 'Binary/boolean values.';
        } elseif ($rawType === 'string') {
            $role = 'Reference attribute';
            $confidence = 70;
            $reason = 'Textual attribute.';
        }

        $min = null;
        $max = null;
        $avg = null;
        if (in_array($rawType, ['integer', 'decimal'], true) && !empty($vals)) {
            $nums = array_map('floatval', array_filter($vals, 'is_numeric'));
            if (!empty($nums)) {
                $min = min($nums);
                $max = max($nums);
                $avg = round(array_sum($nums) / count($nums), 2);
            }
        }

        return [
            'name' => $name,
            'dataType' => $rawType,
            'role' => $role,
            'confidence' => $confidence,
            'reason' => $reason,
            'sampleCount' => $sampleCount,
            'missingCount' => $missing,
            'distinctCount' => $distinctCount,
            'uniqueRatio' => round($uniqueRatio, 2),
            'min' => $min,
            'max' => $max,
            'avg' => $avg,
        ];
    }

    private static function classifyDataset(array $canonAvail, array $fieldIntel, int $total): array
    {
        if ($total === 0 || empty($fieldIntel)) {
            return ['type' => 'unknown', 'label' => self::classLabel('unknown'), 'confidence' => 0, 'reasons' => ['No validated records in workspace.']];
        }

        $roles = array_column($fieldIntel, 'role');
        $namesLower = array_map(static fn($f) => strtolower($f['name']), $fieldIntel);
        $hasTime = in_array('Timestamp', $roles, true) || in_array('recorded_at', $canonAvail, true);
        $hasQty = in_array('Quantity', $roles, true) || in_array('output_qty', $canonAvail, true);
        $hasQuality = in_array('good_qty', $canonAvail, true) || in_array('reject_qty', $canonAvail, true);
        $hasSensor = in_array('Measurement', $roles, true);
        $hasId = in_array('Identifier', $roles, true);
        $hasRef = in_array('Reference attribute', $roles, true) || in_array('Description', $roles, true);
        $hasFinancial = false;
        foreach ($namesLower as $nl) {
            if (preg_match('/(amount|price|cost|revenue|total_val|invoice|payment|budget|profit|sales|currency)/', $nl)) {
                $hasFinancial = true;
                break;
            }
        }

        $signals = (int)$hasQty + (int)$hasSensor + (int)$hasQuality + (int)$hasFinancial;
        if ($hasTime && $signals >= 2) {
            return ['type' => 'mixed', 'label' => self::classLabel('mixed'), 'confidence' => 86, 'reasons' => ['Contains timestamps alongside multiple operational, sensor, quality, or financial signals.']];
        }
        if ($hasFinancial) {
            return ['type' => 'financial_transactional', 'label' => self::classLabel('financial_transactional'), 'confidence' => 89, 'reasons' => ['Contains financial/transactional amount, price, or revenue columns.']];
        }
        if ($hasTime && $hasSensor) {
            return ['type' => 'machine_telemetry', 'label' => self::classLabel('machine_telemetry'), 'confidence' => 90, 'reasons' => ['Contains timestamps and physical sensor measurement columns.']];
        }
        if ($hasQuality && !$hasQty) {
            return ['type' => 'quality_inspection', 'label' => self::classLabel('quality_inspection'), 'confidence' => 88, 'reasons' => ['Contains quality/inspection outcome quantities without general production output.']];
        }
        if ($hasTime && ($hasQty || in_array('cycle_time_sec', $canonAvail, true))) {
            return ['type' => 'production_transaction', 'label' => self::classLabel('production_transaction'), 'confidence' => 92, 'reasons' => ['Contains timestamps and production quantities/durations.']];
        }
        if (!$hasTime && ($hasId || $hasRef)) {
            return ['type' => 'master_reference', 'label' => self::classLabel('master_reference'), 'confidence' => 91, 'reasons' => ['Contains unique identifiers and reference/specification attributes without time-series timestamps or production output.']];
        }
        if ($total > 0) {
            return ['type' => 'general_tabular', 'label' => self::classLabel('general_tabular'), 'confidence' => 75, 'reasons' => ['Structured tabular dataset without specialized industrial or financial column mappings.']];
        }
        return ['type' => 'unknown', 'label' => self::classLabel('unknown'), 'confidence' => 50, 'reasons' => ['Insufficient domain signals; you can override the classification below.']];
    }
}

// ============================================================================
// 6B. INTELLIGENT VISUALIZATION PLANNER (DIVERSE & DATA-DRIVEN)
// ============================================================================

final class UdvpVisualizer
{
    public static function planVisualizations(PDO $pdo, int $wsId, array $intel, array $trends, array $machines, int $recordCount): array
    {
        if ($recordCount === 0 || empty($intel['fields'])) {
            return ['charts' => [], 'heatmap' => null, 'catalogue' => null];
        }

        $charts = [];
        $usedTypes = [];

        if (count($trends) >= 2) {
            $charts[] = [
                'id' => 'viz_timeseries',
                'title' => 'Time-Series Output Trend',
                'type' => 'area',
                'compatibleTypes' => ['area', 'line', 'bar'],
                'measured' => 'Output Quantity',
                'aggregation' => 'SUM',
                'dimension' => 'Time Bucket',
                'explanation' => 'Tracks production volume over chronological intervals.',
                'labels' => array_column($trends, 'bucket'),
                'datasets' => [[
                    'label' => 'Output Qty',
                    'data' => array_map(static fn($t) => (float)($t['output_qty'] ?? 0), $trends),
                ]],
            ];
            $usedTypes['area'] = true;
        }

        if (count($machines) >= 2) {
            $charts[] = [
                'id' => 'viz_machines',
                'title' => 'Machine Output Comparison',
                'type' => 'horizontal_bar',
                'compatibleTypes' => ['horizontal_bar', 'bar', 'doughnut'],
                'measured' => 'Total Output',
                'aggregation' => 'SUM',
                'dimension' => 'machine_id',
                'explanation' => 'Compares cumulative output across active machines.',
                'labels' => array_map(static fn($m) => $m['machine_id'], array_slice($machines, 0, 10)),
                'datasets' => [[
                    'label' => 'Total Output',
                    'data' => array_map(static fn($m) => (float)($m['total_output'] ?? 0), array_slice($machines, 0, 10)),
                ]],
            ];
            $usedTypes['horizontal_bar'] = true;
        }

        $numericCols = [];
        foreach ($intel['fields'] as $fi) {
            $name = $fi['name'];
            $role = $fi['role'];
            $dtype = $fi['dataType'];
            $distinct = (int)$fi['distinctCount'];

            if (in_array($dtype, ['integer', 'decimal'], true) && $fi['min'] !== $fi['max']) {
                $numericCols[] = $fi;
            }
            if ($role === 'Identifier' || $role === 'Description' || $distinct < 2) {
                continue;
            }

            if ($distinct <= 10) {
                $expr = self::jsonExpr($name);
                $stmt = $pdo->prepare(
                    "SELECT COALESCE(NULLIF({$expr}, ''), '(Missing)') AS label, COUNT(*) AS cnt
                     FROM import_records
                     WHERE workspace_id = ? AND is_valid = 1
                     GROUP BY label
                     ORDER BY cnt DESC LIMIT 10"
                );
                $stmt->execute([$wsId]);
                $rows = $stmt->fetchAll();
                $maxCnt = !empty($rows) ? max(array_map(static fn($r) => (int)$r['cnt'], $rows)) : 0;
                if (count($rows) < 2 || $maxCnt <= 1) {
                    continue;
                }

                $chosenType = (count($rows) <= 5 && ($usedTypes['doughnut_count'] ?? 0) < 2)
                    ? 'doughnut'
                    : 'horizontal_bar';
                if ($chosenType === 'doughnut' && $role === 'Reference attribute' && in_array($dtype, ['integer', 'decimal'], true) && !isset($usedTypes['horizontal_bar'])) {
                    $chosenType = 'horizontal_bar';
                }

                if ($chosenType === 'doughnut') {
                    $usedTypes['doughnut_count'] = ($usedTypes['doughnut_count'] ?? 0) + 1;
                } else {
                    $usedTypes['horizontal_bar'] = true;
                }

                $charts[] = [
                    'id' => 'viz_dist_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name),
                    'title' => "{$name} Distribution",
                    'type' => $chosenType,
                    'compatibleTypes' => count($rows) <= 6 ? ['doughnut', 'pie', 'horizontal_bar', 'bar'] : ['horizontal_bar', 'bar', 'doughnut'],
                    'measured' => 'Record Count',
                    'aggregation' => 'COUNT(*)',
                    'dimension' => $name,
                    'explanation' => sprintf('Shows how %d records are distributed across %d %s values.', $recordCount, count($rows), $name),
                    'labels' => array_column($rows, 'label'),
                    'datasets' => [[
                        'label' => 'Records',
                        'data' => array_map(static fn($r) => (int)$r['cnt'], $rows),
                    ]],
                ];
                if (count($charts) >= 4) {
                    break;
                }
            } elseif (in_array($dtype, ['integer', 'decimal'], true) && count($charts) < 4) {
                $expr = self::jsonExpr($name);
                $vStmt = $pdo->prepare(
                    "SELECT CAST(NULLIF({$expr}, '') AS DECIMAL(18,4)) AS v
                     FROM import_records
                     WHERE workspace_id = ? AND is_valid = 1 AND {$expr} REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
                     LIMIT 500"
                );
                $vStmt->execute([$wsId]);
                $vals = array_map('floatval', array_column($vStmt->fetchAll(), 'v'));
                if (count($vals) >= 5) {
                    $min = min($vals);
                    $max = max($vals);
                    if ($max > $min) {
                        $bins = 5;
                        $step = ($max - $min) / $bins;
                        $counts = array_fill(0, $bins, 0);
                        $labels = [];
                        for ($b = 0; $b < $bins; $b++) {
                            $lo = round($min + $b * $step, 1);
                            $hi = round($min + ($b + 1) * $step, 1);
                            $labels[] = "{$lo}–{$hi}";
                        }
                        foreach ($vals as $v) {
                            $idx = min($bins - 1, (int)floor(($v - $min) / $step));
                            $counts[$idx]++;
                        }
                        $charts[] = [
                            'id' => 'viz_hist_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name),
                            'title' => "{$name} Histogram",
                            'type' => 'bar',
                            'compatibleTypes' => ['bar', 'line'],
                            'measured' => 'Frequency',
                            'aggregation' => 'BIN_COUNT',
                            'dimension' => $name,
                            'explanation' => sprintf('Binned frequency distribution of %s across %d intervals.', $name, $bins),
                            'labels' => $labels,
                            'datasets' => [[
                                'label' => 'Frequency',
                                'data' => $counts,
                            ]],
                        ];
                    }
                }
            }
        }

        if (count($numericCols) >= 2 && count($charts) < 4) {
            $xCol = $numericCols[0]['name'];
            $yCol = $numericCols[1]['name'];
            $xExpr = self::jsonExpr($xCol);
            $yExpr = self::jsonExpr($yCol);
            $sStmt = $pdo->prepare(
                "SELECT CAST({$xExpr} AS DECIMAL(18,4)) AS x, CAST({$yExpr} AS DECIMAL(18,4)) AS y
                 FROM import_records
                 WHERE workspace_id = ? AND is_valid = 1
                   AND {$xExpr} REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
                   AND {$yExpr} REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
                 LIMIT 200"
            );
            $sStmt->execute([$wsId]);
            $pts = $sStmt->fetchAll();
            if (count($pts) >= 4) {
                $charts[] = [
                    'id' => 'viz_scatter',
                    'title' => "{$xCol} vs {$yCol}",
                    'type' => 'scatter',
                    'compatibleTypes' => ['scatter'],
                    'measured' => "{$yCol} vs {$xCol}",
                    'aggregation' => 'RAW_PAIRS',
                    'dimension' => "{$xCol} × {$yCol}",
                    'explanation' => sprintf('Relationship between %s and %s across %d records.', $xCol, $yCol, count($pts)),
                    'labels' => [],
                    'datasets' => [[
                        'label' => "{$xCol} vs {$yCol}",
                        'data' => array_map(static fn($p) => ['x' => (float)$p['x'], 'y' => (float)$p['y']], $pts),
                    ]],
                ];
            }
        }

        $heatmap = array_map(static function (array $fi): array {
            $sample = max(1, (int)$fi['sampleCount']);
            $present = $sample - (int)$fi['missingCount'];
            $pct = round(($present / $sample) * 100, 1);
            return [
                'field' => $fi['name'],
                'role' => $fi['role'],
                'presentPct' => $pct,
                'missingCount' => (int)$fi['missingCount'],
                'distinctCount' => (int)$fi['distinctCount'],
            ];
        }, $intel['fields']);

        $catRows = [];
        $cStmt = $pdo->prepare("SELECT raw_json FROM import_records WHERE workspace_id = ? AND is_valid = 1 ORDER BY id ASC LIMIT 25");
        $cStmt->execute([$wsId]);
        while ($r = $cStmt->fetch()) {
            $dec = json_decode((string)$r['raw_json'], true);
            if (is_array($dec)) {
                $catRows[] = $dec;
            }
        }

        return [
            'charts' => $charts,
            'heatmap' => $heatmap,
            'catalogue' => [
                'columns' => array_column($intel['fields'], 'name'),
                'rows' => $catRows,
            ],
        ];
    }

    private static function jsonExpr(string $fieldName): string
    {
        $safeKey = str_replace(['\\', '"', '$', "'"], ['', '', '', ''], $fieldName);
        return "JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.\"{$safeKey}\"'))";
    }
}

// ============================================================================
// 7. ANALYTICS, DATA QUALITY, KPI DISCOVERY & DASHBOARD ENGINE (M3-M7 + M9)
// ============================================================================

final class UdvpAnalytics
{
    public const KPI_CATALOG = [
        [
            'key' => 'total_production',
            'name' => 'Total Production',
            'category' => 'production',
            'description' => 'Sum of all validated output units produced during the selected period.',
            'formula' => 'SUM(output_qty)',
            'unit' => 'units',
            'required' => ['output_qty'],
            'charts' => ['kpi_card', 'line', 'bar'],
        ],
        [
            'key' => 'production_per_hour',
            'name' => 'Throughput Rate',
            'category' => 'production',
            'description' => 'Average production output per active hour across the selected time window.',
            'formula' => 'SUM(output_qty) / MAX(1, TIMESTAMPDIFF(HOUR, MIN(recorded_at), MAX(recorded_at)))',
            'unit' => 'units/hr',
            'required' => ['output_qty', 'recorded_at'],
            'charts' => ['kpi_card', 'line', 'area'],
        ],
        [
            'key' => 'avg_cycle_time',
            'name' => 'Average Cycle Time',
            'category' => 'efficiency',
            'description' => 'Mean cycle duration per recorded production event or unit.',
            'formula' => 'AVG(cycle_time_sec)',
            'unit' => 'sec',
            'required' => ['cycle_time_sec'],
            'charts' => ['kpi_card', 'line', 'bar'],
        ],
        [
            'key' => 'machine_comparison',
            'name' => 'Machine Output Comparison',
            'category' => 'machines',
            'description' => 'Comparative production volume grouped by machine identifier.',
            'formula' => 'SUM(output_qty) GROUP BY machine_id',
            'unit' => 'units',
            'required' => ['machine_id', 'output_qty'],
            'charts' => ['bar', 'doughnut'],
        ],
        [
            'key' => 'quality_rate',
            'name' => 'Quality Yield Rate',
            'category' => 'quality',
            'description' => 'Percentage of good units out of total inspected (good + rejected) units.',
            'formula' => '(SUM(good_qty) / NULLIF(SUM(good_qty) + SUM(reject_qty), 0)) * 100',
            'unit' => '%',
            'required' => ['good_qty', 'reject_qty'],
            'charts' => ['kpi_card', 'doughnut', 'line'],
        ],
        [
            'key' => 'downtime_total',
            'name' => 'Total Downtime',
            'category' => 'reliability',
            'description' => 'Cumulative recorded machine stoppage duration.',
            'formula' => 'SUM(downtime_sec) / 60',
            'unit' => 'min',
            'required' => ['downtime_sec'],
            'charts' => ['kpi_card', 'bar', 'line'],
        ],
        [
            'key' => 'target_achievement',
            'name' => 'Target Achievement',
            'category' => 'production',
            'description' => 'Ratio of actual output quantity achieved against planned target quantity.',
            'formula' => '(SUM(output_qty) / NULLIF(SUM(target_qty), 0)) * 100',
            'unit' => '%',
            'required' => ['output_qty', 'target_qty'],
            'charts' => ['kpi_card', 'bar'],
        ],
        [
            'key' => 'machine_utilization',
            'name' => 'Machine Utilization',
            'category' => 'efficiency',
            'description' => 'Active run share calculated from cycle time vs. cycle time plus downtime.',
            'formula' => '(SUM(cycle_time_sec) / NULLIF(SUM(cycle_time_sec) + SUM(downtime_sec), 0)) * 100',
            'unit' => '%',
            'required' => ['cycle_time_sec', 'downtime_sec'],
            'charts' => ['kpi_card', 'bar'],
        ],
        [
            'key' => 'oee',
            'name' => 'Overall Equipment Effectiveness (OEE)',
            'category' => 'efficiency',
            'description' => 'Composite Availability × Performance × Quality when all three components exist.',
            'formula' => 'Availability × Performance × Quality',
            'unit' => '%',
            'required' => ['cycle_time_sec', 'downtime_sec', 'output_qty', 'target_qty', 'good_qty', 'reject_qty'],
            'charts' => ['kpi_card', 'bar'],
        ],
    ];

    public static function dateFilterSql(string $range, string $col = 'recorded_at'): array
    {
        return match ($range) {
            '24h' => ["({$col} IS NULL OR {$col} >= (NOW() - INTERVAL 24 HOUR))", []],
            '7d'  => ["({$col} IS NULL OR {$col} >= (NOW() - INTERVAL 7 DAY))", []],
            '30d' => ["({$col} IS NULL OR {$col} >= (NOW() - INTERVAL 30 DAY))", []],
            default => ['1=1', []],
        };
    }

    public static function getAvailableFields(PDO $pdo, int $wsId): array
    {
        $stmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total_valid,
                SUM(machine_id IS NOT NULL AND machine_id <> '') AS has_machine_id,
                SUM(recorded_at IS NOT NULL) AS has_recorded_at,
                SUM(end_at IS NOT NULL) AS has_end_at,
                SUM(output_qty IS NOT NULL) AS has_output_qty,
                SUM(target_qty IS NOT NULL) AS has_target_qty,
                SUM(good_qty IS NOT NULL) AS has_good_qty,
                SUM(reject_qty IS NOT NULL) AS has_reject_qty,
                SUM(downtime_sec IS NOT NULL) AS has_downtime_sec,
                SUM(cycle_time_sec IS NOT NULL) AS has_cycle_time_sec,
                SUM(status_text IS NOT NULL AND status_text <> '') AS has_status_text
             FROM import_records
             WHERE workspace_id = ? AND is_valid = 1"
        );
        $stmt->execute([$wsId]);
        $row = $stmt->fetch() ?: [];
        $total = (int)($row['total_valid'] ?? 0);
        $available = [];
        $counts = [];
        foreach (array_keys(UdvpIngest::CANONICAL_FIELDS) as $f) {
            $cnt = (int)($row['has_' . $f] ?? 0);
            $counts[$f] = $cnt;
            if ($cnt > 0) {
                $available[] = $f;
            }
        }
        return ['totalValid' => $total, 'available' => $available, 'counts' => $counts];
    }

    public static function getUniversalFields(PDO $pdo, int $wsId): array
    {
        $stmt = $pdo->prepare(
            "SELECT detected_schema_json FROM data_sources
             WHERE workspace_id = ? AND status = 'processed' AND detected_schema_json IS NOT NULL
             ORDER BY id DESC LIMIT 10"
        );
        $stmt->execute([$wsId]);
        $fields = [];
        while ($row = $stmt->fetch()) {
            $schema = json_decode((string)$row['detected_schema_json'], true);
            if (!is_array($schema)) {
                continue;
            }
            foreach ($schema as $col) {
                $name = (string)($col['name'] ?? '');
                if ($name === '' || isset($fields[$name])) {
                    continue;
                }
                $fields[$name] = [
                    'name' => $name,
                    'type' => (string)($col['type'] ?? 'string'),
                    'sampleValues' => $col['sampleValues'] ?? [],
                ];
            }
        }
        return array_values($fields);
    }

    private static function jsonExtractExpr(string $fieldName): string
    {
        // Safely escape JSON key for MariaDB JSON_EXTRACT: $."key"
        $safeKey = str_replace(['\\', '"', '$', "'"], ['', '', '', ''], $fieldName);
        return "JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.\"{$safeKey}\"'))";
    }

    public static function discoverKpis(PDO $pdo, int $wsId): array
    {
        $fieldInfo = self::getAvailableFields($pdo, $wsId);
        $avail = $fieldInfo['available'];

        $enabledMap = [];
        $kStmt = $pdo->prepare("SELECT kpi_key, is_enabled, id FROM kpi_definitions WHERE workspace_id = ?");
        $kStmt->execute([$wsId]);
        foreach ($kStmt->fetchAll() as $k) {
            $enabledMap[$k['kpi_key']] = (int)$k['is_enabled'] === 1;
        }

        $items = [];
        foreach (self::KPI_CATALOG as $kpi) {
            $missing = array_values(array_diff($kpi['required'], $avail));
            $detected = array_values(array_intersect($kpi['required'], $avail));
            $status = empty($missing) ? 'available' : (!empty($detected) ? 'requires_config' : 'not_available');
            $group = match ($kpi['category']) {
                'quality' => 'Quality KPIs',
                'reliability', 'machines' => 'Machine Health & Reliability',
                default => 'Operational KPIs',
            };
            $items[] = array_merge($kpi, [
                'group' => $group,
                'businessMeaning' => $kpi['description'],
                'whyUseful' => "Supports {$kpi['category']} decisions using verified {$kpi['unit']} metrics.",
                'detected' => $detected,
                'missing' => $missing,
                'classification' => $status,
                'isEnabled' => $enabledMap[$kpi['key']] ?? false,
            ]);
        }

        $intel = UdvpIntelligence::analyzeWorkspace($pdo, $wsId);
        $hasId = false;
        $hasCat = false;
        foreach ($intel['fields'] as $fi) {
            if ($fi['role'] === 'Identifier') $hasId = true;
            if ($fi['role'] === 'Category') $hasCat = true;
        }
        $masterKpis = [
            [
                'key' => 'master_unique_ids',
                'name' => 'Unique Identifier Count',
                'category' => 'master_data',
                'group' => 'Product / Master-Data Analytics',
                'description' => 'Distinct count of primary item/part identifiers.',
                'businessMeaning' => 'Measures catalog size and detects duplicate master records.',
                'whyUseful' => 'Prevents duplicate SKUs or part codes from corrupting downstream analytics.',
                'formula' => 'COUNT(DISTINCT identifier_field)',
                'unit' => 'items',
                'required' => ['Identifier column'],
                'detected' => $hasId ? ['Identifier column'] : [],
                'missing' => $hasId ? [] : ['Identifier column'],
                'charts' => ['kpi_card', 'table'],
                'classification' => $hasId ? 'available' : 'not_available',
                'isEnabled' => $hasId,
            ],
            [
                'key' => 'master_cat_dist',
                'name' => 'Attribute Category Distribution',
                'category' => 'master_data',
                'group' => 'Product / Master-Data Analytics',
                'description' => 'Record distribution across low-cardinality categorical attributes.',
                'businessMeaning' => 'Shows composition of master items (e.g. Polarity, Type, Family).',
                'whyUseful' => 'Highlights imbalance or missing classifications across product families.',
                'formula' => 'COUNT(*) GROUP BY category_field',
                'unit' => 'records',
                'required' => ['Category column'],
                'detected' => $hasCat ? ['Category column'] : [],
                'missing' => $hasCat ? [] : ['Category column'],
                'charts' => ['bar', 'doughnut'],
                'classification' => $hasCat ? 'available' : 'not_available',
                'isEnabled' => $hasCat,
            ],
        ];

        return [
            'fieldInfo' => $fieldInfo,
            'kpis' => $items,
            'masterKpis' => $masterKpis,
            'intelligence' => $intel,
        ];
    }

    public static function computeMetrics(PDO $pdo, int $wsId, string $range): array
    {
        [$dateSql] = self::dateFilterSql($range, 'recorded_at');
        $sql = "SELECT
                    COUNT(*) AS record_count,
                    COUNT(DISTINCT NULLIF(machine_id, '')) AS machine_count,
                    SUM(output_qty) AS sum_output,
                    SUM(target_qty) AS sum_target,
                    SUM(good_qty) AS sum_good,
                    SUM(reject_qty) AS sum_reject,
                    SUM(downtime_sec) AS sum_downtime,
                    AVG(cycle_time_sec) AS avg_cycle_time,
                    SUM(cycle_time_sec) AS sum_cycle_time,
                    MIN(recorded_at) AS min_ts,
                    MAX(recorded_at) AS max_ts
                FROM import_records
                WHERE workspace_id = ? AND is_valid = 1 AND {$dateSql}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$wsId]);
        $agg = $stmt->fetch() ?: [];

        $fieldInfo = self::getAvailableFields($pdo, $wsId);
        $avail = $fieldInfo['available'];
        $cards = [];

        if (in_array('output_qty', $avail, true) && $agg['sum_output'] !== null) {
            $cards[] = [
                'key' => 'total_production',
                'label' => 'Total Production',
                'value' => round((float)$agg['sum_output'], 2),
                'unit' => 'units',
                'tooltip' => 'SUM(output_qty) across validated records.',
            ];
        }
        if (in_array('output_qty', $avail, true) && in_array('recorded_at', $avail, true) && $agg['min_ts'] && $agg['max_ts']) {
            $hours = max(1.0, (strtotime($agg['max_ts']) - strtotime($agg['min_ts'])) / 3600);
            $cards[] = [
                'key' => 'production_per_hour',
                'label' => 'Throughput',
                'value' => round(((float)$agg['sum_output']) / $hours, 2),
                'unit' => 'units/hr',
                'tooltip' => 'Average output per hour between earliest and latest timestamps.',
            ];
        }
        if (in_array('cycle_time_sec', $avail, true) && $agg['avg_cycle_time'] !== null) {
            $cards[] = [
                'key' => 'avg_cycle_time',
                'label' => 'Average Cycle Time',
                'value' => round((float)$agg['avg_cycle_time'], 2),
                'unit' => 'sec',
                'tooltip' => 'Mean cycle_time_sec across validated records.',
            ];
        }
        if (in_array('good_qty', $avail, true) && in_array('reject_qty', $avail, true)) {
            $totQ = (float)$agg['sum_good'] + (float)$agg['sum_reject'];
            if ($totQ > 0) {
                $cards[] = [
                    'key' => 'quality_rate',
                    'label' => 'Quality Rate',
                    'value' => round(((float)$agg['sum_good'] / $totQ) * 100, 2),
                    'unit' => '%',
                    'tooltip' => 'Good units divided by (Good + Rejected) units.',
                ];
            }
        }
        if (in_array('downtime_sec', $avail, true) && $agg['sum_downtime'] !== null) {
            $cards[] = [
                'key' => 'downtime_total',
                'label' => 'Downtime',
                'value' => round(((float)$agg['sum_downtime']) / 60, 1),
                'unit' => 'min',
                'tooltip' => 'Total recorded downtime in minutes.',
            ];
        }
        if (in_array('output_qty', $avail, true) && in_array('target_qty', $avail, true) && (float)$agg['sum_target'] > 0) {
            $cards[] = [
                'key' => 'target_achievement',
                'label' => 'Production Achievement',
                'value' => round(((float)$agg['sum_output'] / (float)$agg['sum_target']) * 100, 1),
                'unit' => '%',
                'tooltip' => 'Actual output compared against target output.',
            ];
        }
        if (in_array('cycle_time_sec', $avail, true) && in_array('downtime_sec', $avail, true)) {
            $denom = (float)$agg['sum_cycle_time'] + (float)$agg['sum_downtime'];
            if ($denom > 0) {
                $cards[] = [
                    'key' => 'machine_utilization',
                    'label' => 'Machine Utilization',
                    'value' => round(((float)$agg['sum_cycle_time'] / $denom) * 100, 1),
                    'unit' => '%',
                    'tooltip' => 'Active cycle time divided by (Cycle Time + Downtime).',
                ];
            }
        }

        // Machine breakdown
        $mStmt = $pdo->prepare(
            "SELECT
                machine_id,
                COUNT(*) AS records,
                SUM(output_qty) AS total_output,
                SUM(good_qty) AS total_good,
                SUM(reject_qty) AS total_reject,
                SUM(downtime_sec) AS total_downtime,
                AVG(cycle_time_sec) AS avg_cycle,
                SUM(cycle_time_sec) AS sum_cycle,
                MAX(recorded_at) AS last_seen,
                MAX(status_text) AS last_status
             FROM import_records
             WHERE workspace_id = ? AND is_valid = 1 AND {$dateSql} AND machine_id IS NOT NULL AND machine_id <> ''
             GROUP BY machine_id
             ORDER BY total_output DESC, records DESC
             LIMIT 50"
        );
        $mStmt->execute([$wsId]);
        $machines = $mStmt->fetchAll();
        foreach ($machines as &$m) {
            $sc = (float)($m['sum_cycle'] ?? 0);
            $dt = (float)($m['total_downtime'] ?? 0);
            $m['utilization_pct'] = ($sc + $dt) > 0 && $m['sum_cycle'] !== null && $m['total_downtime'] !== null
                ? round(($sc / ($sc + $dt)) * 100, 1)
                : null;
        }
        unset($m);

        // Time trend (grouped by date or hour depending on span)
        $tStmt = $pdo->prepare(
            "SELECT
                DATE_FORMAT(recorded_at, '%Y-%m-%d %H:00') AS bucket,
                SUM(output_qty) AS output_qty,
                SUM(good_qty) AS good_qty,
                SUM(reject_qty) AS reject_qty,
                AVG(cycle_time_sec) AS avg_cycle,
                SUM(downtime_sec) AS downtime_sec,
                COUNT(*) AS records
             FROM import_records
             WHERE workspace_id = ? AND is_valid = 1 AND recorded_at IS NOT NULL AND {$dateSql}
             GROUP BY bucket
             ORDER BY bucket ASC
             LIMIT 120"
        );
        $tStmt->execute([$wsId]);
        $trends = $tStmt->fetchAll();

        // Data-driven insights (only factual statements from actual queries)
        $insights = [];
        if (count($machines) >= 2 && $machines[0]['total_output'] !== null) {
            $top = $machines[0];
            $bottom = $machines[count($machines) - 1];
            $insights[] = [
                'type' => 'info',
                'title' => 'Top vs. Lowest Output Machine',
                'detail' => sprintf(
                    '%s produced %.2f units compared to %s with %.2f units in the selected window.',
                    $top['machine_id'],
                    (float)$top['total_output'],
                    $bottom['machine_id'],
                    (float)$bottom['total_output']
                ),
            ];
        }
        $errCountStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM import_errors ie
             JOIN data_sources ds ON ds.id = ie.source_id
             WHERE ds.workspace_id = ?"
        );
        $errCountStmt->execute([$wsId]);
        $totalErrors = (int)$errCountStmt->fetchColumn();
        if ($totalErrors > 0) {
            $insights[] = [
                'type' => 'warning',
                'title' => 'Data Quality Attention Required',
                'detail' => "{$totalErrors} row-level validation issue(s) were flagged during ingestion. Review Data Quality for details.",
            ];
        }
        if ((int)($agg['record_count'] ?? 0) > 0 && empty($machines)) {
            $insights[] = [
                'type' => 'info',
                'title' => 'Machine Identifier Not Mapped',
                'detail' => 'Uploaded records do not have a mapped machine_id column, so machine-level comparisons are unavailable.',
            ];
        }

        // Real alerts from import errors & notifications
        $aStmt = $pdo->prepare(
            "SELECT id, severity, title, message, created_at
             FROM notifications
             WHERE workspace_id = ?
             ORDER BY created_at DESC LIMIT 8"
        );
        $aStmt->execute([$wsId]);
        $alerts = $aStmt->fetchAll();

        // Universal dataset analytics (M9: intelligence-aware, never promotes reference attributes to operational KPIs)
        $intel = UdvpIntelligence::analyzeWorkspace($pdo, $wsId);
        $dsClass = $intel['datasetClass']['type'];
        $universalFields = self::getUniversalFields($pdo, $wsId);
        $universalBreakdown = null;
        $masterSummary = null;

        if ((int)($agg['record_count'] ?? 0) > 0 && !empty($intel['fields'])) {
            // Compute enabled custom KPIs explicitly configured by the user
            $customStmt = $pdo->prepare(
                "SELECT kpi_key, name, formula_text, unit, description, config_json
                 FROM kpi_definitions WHERE workspace_id = ? AND is_enabled = 1"
            );
            $customStmt->execute([$wsId]);
            foreach ($customStmt->fetchAll() as $ck) {
                $cfg = $ck['config_json'] ? json_decode($ck['config_json'], true) : [];
                $rawField = (string)($cfg['rawField'] ?? '');
                $aggFn = in_array($cfg['aggregation'] ?? '', ['SUM', 'AVG', 'MIN', 'MAX', 'COUNT', 'COUNT_DISTINCT'], true) ? $cfg['aggregation'] : 'AVG';
                if ($rawField !== '') {
                    $expr = self::jsonExtractExpr($rawField);
                    if ($aggFn === 'COUNT_DISTINCT') {
                        $valSql = "COUNT(DISTINCT NULLIF({$expr}, ''))";
                    } elseif ($aggFn === 'COUNT') {
                        $valSql = "COUNT(NULLIF({$expr}, ''))";
                    } else {
                        $valSql = "{$aggFn}(CAST(NULLIF({$expr}, '') AS DECIMAL(18,4)))";
                    }
                    $vStmt = $pdo->prepare("SELECT {$valSql} FROM import_records WHERE workspace_id = ? AND is_valid = 1 AND {$dateSql}");
                    $vStmt->execute([$wsId]);
                    $val = $vStmt->fetchColumn();
                    if ($val !== null) {
                        $cards[] = [
                            'key' => $ck['kpi_key'],
                            'label' => $ck['name'],
                            'value' => round((float)$val, 2),
                            'unit' => $ck['unit'] ?: '',
                            'tooltip' => $ck['description'] ?: $ck['formula_text'],
                        ];
                    }
                }
            }

            if ($dsClass === 'master_reference' || empty($cards)) {
                $idCol = null;
                foreach ($intel['fields'] as $fi) {
                    if ($fi['role'] === 'Identifier') {
                        $idCol = $fi;
                        break;
                    }
                }
                $totalMissing = array_sum(array_column($intel['fields'], 'missingCount'));
                $totalCells = max(1, count($intel['fields']) * (int)($intel['fields'][0]['sampleCount'] ?? 1));
                $completeness = round((($totalCells - $totalMissing) / $totalCells) * 100, 1);
                $dupIds = $idCol ? max(0, ($idCol['sampleCount'] - $idCol['missingCount']) - $idCol['distinctCount']) : 0;

                $masterSummary = [
                    'identifierField' => $idCol['name'] ?? null,
                    'uniqueIdentifiers' => $idCol ? $idCol['distinctCount'] : (int)$agg['record_count'],
                    'duplicateIdentifiers' => $dupIds,
                    'totalAttributes' => count($intel['fields']),
                    'missingCells' => $totalMissing,
                    'completenessPct' => $completeness,
                    'attributes' => $intel['fields'],
                ];

                if (empty($cards)) {
                    $cards[] = [
                        'key' => 'unique_ids',
                        'label' => $idCol ? "Unique {$idCol['name']}" : 'Validated Records',
                        'value' => $masterSummary['uniqueIdentifiers'],
                        'unit' => 'items',
                        'tooltip' => 'Distinct master records detected (reference attributes are not promoted to operational KPIs).',
                    ];
                    $cards[] = [
                        'key' => 'completeness',
                        'label' => 'Attribute Completeness',
                        'value' => $completeness,
                        'unit' => '%',
                        'tooltip' => 'Percentage of non-empty attribute cells across sampled records.',
                    ];
                    $cards[] = [
                        'key' => 'missing_attrs',
                        'label' => 'Missing Attribute Values',
                        'value' => $totalMissing,
                        'unit' => 'cells',
                        'tooltip' => 'Empty cells detected across master-data attributes.',
                    ];
                    $cards[] = [
                        'key' => 'duplicate_ids',
                        'label' => 'Duplicate Identifiers',
                        'value' => $dupIds,
                        'unit' => 'rows',
                        'tooltip' => 'Repeated identifier values in the sample.',
                    ];
                }
            }

            // Chart Intelligence: only pick a Category column with meaningful grouping (never Identifier with 1 per bar)
            $catColFound = null;
            $numColFound = null;
            foreach ($intel['fields'] as $fi) {
                if ($numColFound === null && in_array($fi['dataType'], ['integer', 'decimal'], true) && $fi['min'] !== $fi['max']) {
                    $numColFound = $fi;
                }
                if ($catColFound !== null || $fi['role'] !== 'Category') {
                    continue;
                }
                $expr = self::jsonExtractExpr($fi['name']);
                $bStmt = $pdo->prepare(
                    "SELECT COALESCE(NULLIF({$expr}, ''), '(Missing)') AS label, COUNT(*) AS cnt
                     FROM import_records
                     WHERE workspace_id = ? AND is_valid = 1
                     GROUP BY label
                     ORDER BY cnt DESC LIMIT 12"
                );
                $bStmt->execute([$wsId]);
                $bRows = $bStmt->fetchAll();
                $maxCnt = !empty($bRows) ? max(array_map(static fn($r) => (int)$r['cnt'], $bRows)) : 0;
                if (count($bRows) >= 2 && $maxCnt > 1) {
                    $catColFound = $fi['name'];
                    $universalBreakdown = [
                        'field' => $fi['name'],
                        'items' => $bRows,
                        'measured' => 'Record Count',
                        'aggregation' => 'COUNT(*)',
                        'dimension' => $fi['name'],
                        'groupsCount' => count($bRows),
                        'recordsCount' => (int)$agg['record_count'],
                        'isMeaningful' => true,
                        'note' => "Statistically meaningful: {$fi['name']} groups {$agg['record_count']} records into " . count($bRows) . " categories.",
                    ];
                }
            }

            // Secondary adaptive chart: Numeric metric aggregated by Category when both exist
            $secondaryNumericChart = null;
            if ($catColFound !== null && $numColFound !== null) {
                $cExpr = self::jsonExtractExpr($catColFound);
                $nExpr = self::jsonExtractExpr($numColFound['name']);
                $sStmt = $pdo->prepare(
                    "SELECT COALESCE(NULLIF({$cExpr}, ''), '(Missing)') AS label,
                            ROUND(AVG(CAST(NULLIF({$nExpr}, '') AS DECIMAL(18,4))), 2) AS avg_val,
                            COUNT(*) AS cnt
                     FROM import_records
                     WHERE workspace_id = ? AND is_valid = 1 AND {$nExpr} REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
                     GROUP BY label
                     ORDER BY avg_val DESC LIMIT 12"
                );
                $sStmt->execute([$wsId]);
                $sRows = $sStmt->fetchAll();
                if (count($sRows) >= 2) {
                    $secondaryNumericChart = [
                        'title' => "Average {$numColFound['name']} by {$catColFound}",
                        'metric' => $numColFound['name'],
                        'dimension' => $catColFound,
                        'aggregation' => 'AVG',
                        'items' => $sRows,
                    ];
                }
            }

            // Context-specific insights for non-production datasets
            if ($dsClass === 'master_reference' && $masterSummary !== null) {
                $mostMissing = null;
                foreach ($intel['fields'] as $fi) {
                    if ($fi['missingCount'] > 0 && ($mostMissing === null || $fi['missingCount'] > $mostMissing['missingCount'])) {
                        $mostMissing = $fi;
                    }
                }
                if ($mostMissing !== null) {
                    $insights[] = [
                        'type' => 'warning',
                        'title' => "Missing Values in '{$mostMissing['name']}'",
                        'detail' => "{$mostMissing['missingCount']} of {$mostMissing['sampleCount']} sampled records are missing '{$mostMissing['name']}'.",
                    ];
                }
                if ($universalBreakdown !== null) {
                    $topCat = $universalBreakdown['items'][0];
                    $insights[] = [
                        'type' => 'info',
                        'title' => "Dominant {$universalBreakdown['field']} Group",
                        'detail' => "'{$topCat['label']}' accounts for {$topCat['cnt']} of {$universalBreakdown['recordsCount']} records.",
                    ];
                }
            }
        }

        $vizPlan = UdvpVisualizer::planVisualizations($pdo, $wsId, $intel, $trends, $machines, (int)($agg['record_count'] ?? 0));

        return [
            'recordCount' => (int)($agg['record_count'] ?? 0),
            'machineCount' => count($machines),
            'cards' => $cards,
            'machines' => $machines,
            'trends' => $trends,
            'insights' => $insights,
            'alerts' => $alerts,
            'availableFields' => $avail,
            'universalFields' => $universalFields,
            'universalBreakdown' => $universalBreakdown,
            'secondaryNumericChart' => $secondaryNumericChart ?? null,
            'intelligence' => $intel,
            'masterSummary' => $masterSummary,
            'visualizations' => $vizPlan,
        ];
    }
}

// ============================================================================
// 7. API ROUTER & HANDLERS (M1-M7)
// ============================================================================

final class UdvpApi
{
    public static function json(bool $ok, mixed $data = null, ?string $error = null, int $status = 200): void
    {
        http_response_code($status);
        UdvpSecurity::sendSecurityHeaders(true);
        echo json_encode([
            'ok' => $ok,
            'data' => $data,
            'error' => $error,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function dispatch(PDO $pdo, string $action): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && !UdvpSecurity::verifyCsrf()) {
            self::json(false, null, 'Security token invalid or expired. Please refresh the page.', 403);
        }

        switch ($action) {
            case 'bootstrap':
                self::handleBootstrap($pdo);
                break;

            case 'setup_admin':
                self::requireMethod('POST');
                self::handleSetupAdmin($pdo);
                break;

            case 'login':
                self::requireMethod('POST');
                self::handleLogin($pdo);
                break;

            case 'logout':
                self::requireMethod('POST');
                self::handleLogout($pdo);
                break;

            case 'switch_workspace':
                self::requireMethod('POST');
                $user = self::requireAuth($pdo);
                self::handleSwitchWorkspace($pdo, $user);
                break;

            case 'notifications':
                self::requireMethod('GET');
                $user = self::requireAuth($pdo);
                self::handleNotifications($pdo, $user);
                break;

            case 'mark_notifications_read':
                self::requireMethod('POST');
                $user = self::requireAuth($pdo);
                self::handleMarkNotificationsRead($pdo, $user);
                break;

            case 'section_status':
                self::requireMethod('GET');
                $user = self::requireAuth($pdo);
                self::handleSectionStatus($pdo, $user);
                break;

            case 'upload_source':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst', 'operator']);
                self::handleUploadSource($pdo, $user);
                break;

            case 'process_source':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst', 'operator']);
                self::handleProcessSource($pdo, $user);
                break;

            case 'list_sources':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst', 'operator']);
                self::handleListSources($pdo);
                break;

            case 'source_details':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst', 'operator']);
                self::handleSourceDetails($pdo);
                break;

            case 'load_source_for_remap':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst', 'operator']);
                self::handleLoadSourceForRemap($pdo);
                break;

            case 'delete_source':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleDeleteSource($pdo, $user);
                break;

            case 'dashboard_analytics':
                self::requireMethod('GET');
                $user = self::requireAuth($pdo);
                self::handleDashboardAnalytics($pdo);
                break;

            case 'machine_detail':
                self::requireMethod('GET');
                $user = self::requireAuth($pdo);
                self::handleMachineDetail($pdo);
                break;

            case 'explorer_data':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleExplorerData($pdo);
                break;

            case 'quality_summary':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleQualitySummary($pdo);
                break;

            case 'kpi_discovery':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleKpiDiscovery($pdo);
                break;

            case 'toggle_kpi':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleToggleKpi($pdo, $user);
                break;

            case 'kpi_management_data':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleKpiManagementData($pdo);
                break;

            case 'save_kpi':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleSaveKpi($pdo, $user);
                break;

            case 'preview_kpi':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handlePreviewKpi($pdo);
                break;

            case 'export_kpi':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleExportKpi($pdo);
                break;

            case 'dashboards_list':
                self::requireMethod('GET');
                $user = self::requireAuth($pdo);
                self::handleDashboardsList($pdo, $user);
                break;

            case 'save_dashboard':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleSaveDashboard($pdo, $user);
                break;

            case 'set_dataset_class':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin', 'analyst']);
                self::handleSetDatasetClass($pdo, $user);
                break;

            case 'report_export':
                self::requireMethod('GET');
                $user = self::requireAuth($pdo);
                self::handleReportExport($pdo);
                break;

            case 'admin_data':
                self::requireMethod('GET');
                $user = self::requireRole($pdo, ['admin']);
                self::handleAdminData($pdo);
                break;

            case 'admin_create_user':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin']);
                self::handleAdminCreateUser($pdo, $user);
                break;

            case 'admin_toggle_user':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin']);
                self::handleAdminToggleUser($pdo, $user);
                break;

            case 'admin_create_workspace':
                self::requireMethod('POST');
                $user = self::requireRole($pdo, ['admin']);
                self::handleAdminCreateWorkspace($pdo, $user);
                break;

            case 'change_password':
                self::requireMethod('POST');
                $user = self::requireAuth($pdo);
                self::handleChangePassword($pdo, $user);
                break;

            default:
                self::json(false, null, 'Unknown API action.', 404);
        }
    }

    private static function requireMethod(string $expected): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $expected) {
            self::json(false, null, 'Method not allowed.', 405);
        }
    }

    private static function requireAuth(PDO $pdo): array
    {
        $user = UdvpSecurity::currentUser($pdo);
        if (!$user) {
            self::json(false, null, 'Authentication required.', 401);
        }
        return $user;
    }

    private static function requireRole(PDO $pdo, array $roles): array
    {
        $user = self::requireAuth($pdo);
        if (!in_array($user['role'], $roles, true)) {
            self::json(false, null, 'Insufficient permissions for this action.', 403);
        }
        return $user;
    }

    public static function buildBootstrapPayload(PDO $pdo): array
    {
        $needsSetup = UdvpSecurity::needsFirstRunSetup($pdo);
        $user = $needsSetup ? null : UdvpSecurity::currentUser($pdo);

        $workspaces = [];
        $activeWorkspaceId = null;
        $unreadNotifications = 0;

        if ($user) {
            $workspaces = $pdo->query("SELECT id, name, code, timezone FROM workspaces ORDER BY id ASC")->fetchAll();
            $sessionWs = (int)($_SESSION['workspace_id'] ?? 0);
            $validIds = array_map(static fn(array $w): int => (int)$w['id'], $workspaces);
            if ($sessionWs > 0 && in_array($sessionWs, $validIds, true)) {
                $activeWorkspaceId = $sessionWs;
            } elseif (!empty($validIds)) {
                $activeWorkspaceId = $validIds[0];
                $_SESSION['workspace_id'] = $activeWorkspaceId;
            }

            if ($activeWorkspaceId !== null) {
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM notifications
                     WHERE workspace_id = ? AND (user_id IS NULL OR user_id = ?) AND is_read = 0"
                );
                $stmt->execute([$activeWorkspaceId, (int)$user['id']]);
                $unreadNotifications = (int)$stmt->fetchColumn();
            }
        }

        return [
            'app' => [
                'name' => UDVP_APP_NAME,
                'title' => UDVP_APP_TITLE,
                'version' => UDVP_VERSION,
            ],
            'csrfToken' => UdvpSecurity::csrfToken(),
            'needsSetup' => $needsSetup,
            'user' => $user ? [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'fullName' => $user['full_name'] ?: $user['username'],
                'role' => $user['role'],
                'lastLoginAt' => $user['last_login_at'],
            ] : null,
            'allowedSections' => $user ? UdvpSecurity::allowedSections($user['role']) : [],
            'workspaces' => $workspaces,
            'activeWorkspaceId' => $activeWorkspaceId,
            'unreadNotifications' => $unreadNotifications,
        ];
    }

    private static function handleBootstrap(PDO $pdo): void
    {
        self::json(true, self::buildBootstrapPayload($pdo));
    }

    private static function handleSetupAdmin(PDO $pdo): void
    {
        if (!UdvpSecurity::needsFirstRunSetup($pdo)) {
            self::json(false, null, 'Initial administrator setup has already been completed.', 409);
        }

        $body = self::readJsonBody();
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $fullName = trim((string)($body['fullName'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username)) {
            self::json(false, null, 'Username must be 3-32 characters (letters, numbers, ., _, -).', 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::json(false, null, 'Please enter a valid email address.', 422);
        }
        if (strlen($password) < 8) {
            self::json(false, null, 'Password must be at least 8 characters long.', 422);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, email, full_name, password_hash, role, is_active, last_login_at)
             VALUES (?, ?, ?, ?, 'admin', 1, NOW())"
        );
        $stmt->execute([$username, $email, $fullName ?: $username, $hash]);
        $adminId = (int)$pdo->lastInsertId();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $adminId;

        $wsId = (int)$pdo->query("SELECT id FROM workspaces ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($wsId > 0) {
            $_SESSION['workspace_id'] = $wsId;
            $nStmt = $pdo->prepare(
                "INSERT INTO notifications (workspace_id, user_id, severity, title, message)
                 VALUES (?, ?, 'info', 'Welcome to UDVP', 'Administrator account configured. Upload CSV, XML, or XLSX data in Data Management to begin analytics.')"
            );
            $nStmt->execute([$wsId, $adminId]);
        }

        UdvpSecurity::audit($pdo, $adminId, 'auth.first_run_setup', 'user', (string)$adminId, ['username' => $username]);
        self::json(true, self::buildBootstrapPayload($pdo));
    }

    private static function handleLogin(PDO $pdo): void
    {
        if (UdvpSecurity::needsFirstRunSetup($pdo)) {
            self::json(false, null, 'Please complete first-run administrator setup first.', 400);
        }

        $body = self::readJsonBody();
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($username === '' || $password === '') {
            self::json(false, null, 'Username and password are required.', 422);
        }

        // IP-based throttling check (max 15 failed attempts per 15 mins)
        $ipStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM audit_logs
             WHERE action = 'auth.login_failed' AND ip_address = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)"
        );
        $ipStmt->execute([UdvpSecurity::clientIp()]);
        if ((int)$ipStmt->fetchColumn() >= 15) {
            self::json(false, null, 'Too many failed login attempts from this address. Please wait 15 minutes.', 429);
        }

        $stmt = $pdo->prepare(
            "SELECT id, username, email, full_name, password_hash, role, is_active, failed_attempts, locked_until
             FROM users WHERE username = ? OR email = ? LIMIT 1"
        );
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && $user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
            self::json(false, null, 'Account is temporarily locked due to repeated failed attempts. Try again later.', 429);
        }

        if (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = (int)$user['failed_attempts'] + 1;
                $lockSql = $attempts >= 5 ? "DATE_ADD(NOW(), INTERVAL 15 MINUTE)" : "NULL";
                $upd = $pdo->prepare("UPDATE users SET failed_attempts = ?, locked_until = {$lockSql} WHERE id = ?");
                $upd->execute([$attempts, (int)$user['id']]);
            }
            UdvpSecurity::audit($pdo, $user ? (int)$user['id'] : null, 'auth.login_failed', 'user', $username);
            self::json(false, null, 'Invalid username or password.', 401);
        }

        if ((int)$user['is_active'] !== 1) {
            self::json(false, null, 'This user account is deactivated. Contact an administrator.', 403);
        }

        $upd = $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?");
        $upd->execute([(int)$user['id']]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];

        UdvpSecurity::audit($pdo, (int)$user['id'], 'auth.login', 'user', (string)$user['id']);
        self::json(true, self::buildBootstrapPayload($pdo));
    }

    private static function handleLogout(PDO $pdo): void
    {
        $user = UdvpSecurity::currentUser($pdo);
        if ($user) {
            UdvpSecurity::audit($pdo, (int)$user['id'], 'auth.logout', 'user', (string)$user['id']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        self::json(true, ['csrfToken' => $_SESSION['csrf_token']]);
    }

    private static function handleSwitchWorkspace(PDO $pdo, array $user): void
    {
        $body = self::readJsonBody();
        $wsId = (int)($body['workspaceId'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, name, code FROM workspaces WHERE id = ? LIMIT 1");
        $stmt->execute([$wsId]);
        $ws = $stmt->fetch();
        if (!$ws) {
            self::json(false, null, 'Workspace not found.', 404);
        }
        $_SESSION['workspace_id'] = (int)$ws['id'];
        UdvpSecurity::audit($pdo, (int)$user['id'], 'workspace.switch', 'workspace', (string)$ws['id']);
        self::json(true, ['activeWorkspaceId' => (int)$ws['id'], 'workspace' => $ws]);
    }

    private static function handleNotifications(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $stmt = $pdo->prepare(
            "SELECT id, severity, title, message, is_read, created_at
             FROM notifications
             WHERE workspace_id = ? AND (user_id IS NULL OR user_id = ?)
             ORDER BY created_at DESC LIMIT 20"
        );
        $stmt->execute([$wsId, (int)$user['id']]);
        self::json(true, ['items' => $stmt->fetchAll()]);
    }

    private static function handleMarkNotificationsRead(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $stmt = $pdo->prepare(
            "UPDATE notifications SET is_read = 1
             WHERE workspace_id = ? AND (user_id IS NULL OR user_id = ?) AND is_read = 0"
        );
        $stmt->execute([$wsId, (int)$user['id']]);
        self::json(true, ['unreadNotifications' => 0]);
    }

    private static function handleSectionStatus(PDO $pdo, array $user): void
    {
        $section = (string)($_GET['section'] ?? 'overview');
        if (!UdvpSecurity::canAccessSection($user['role'], $section)) {
            self::json(false, null, 'You are not authorized to access this section.', 403);
        }

        $wsId = (int)($_SESSION['workspace_id'] ?? 1);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM data_sources WHERE workspace_id = ?");
        $stmt->execute([$wsId]);
        $sourcesCount = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM import_records WHERE workspace_id = ? AND is_valid = 1");
        $stmt->execute([$wsId]);
        $validRecords = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT machine_id) FROM import_records WHERE workspace_id = ? AND is_valid = 1 AND machine_id IS NOT NULL AND machine_id <> ''");
        $stmt->execute([$wsId]);
        $machineCount = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kpi_definitions WHERE workspace_id = ? AND is_enabled = 1");
        $stmt->execute([$wsId]);
        $kpiCount = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM dashboards WHERE workspace_id = ?");
        $stmt->execute([$wsId]);
        $dashboardCount = (int)$stmt->fetchColumn();

        $usersCount = $user['role'] === 'admin' ? (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() : null;

        self::json(true, [
            'section' => $section,
            'workspaceId' => $wsId,
            'metrics' => [
                'dataSources' => $sourcesCount,
                'validRecords' => $validRecords,
                'machines' => $machineCount,
                'enabledKpis' => $kpiCount,
                'dashboards' => $dashboardCount,
                'users' => $usersCount,
            ],
        ]);
    }

    private static function handleUploadSource(PDO $pdo, array $user): void
    {
        if (empty($_FILES['file'])) {
            self::json(false, null, 'No file received.', 422);
        }
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $sourceName = trim((string)($_POST['sourceName'] ?? ''));

        try {
            $meta = UdvpIngest::validateUpload($_FILES['file']);
            $hash = hash_file('sha256', $meta['tmp']);
            if ($hash === false) {
                throw new RuntimeException('Failed to hash uploaded file.');
            }

            $dupStmt = $pdo->prepare("SELECT id, original_filename FROM data_sources WHERE workspace_id = ? AND file_hash = ? LIMIT 1");
            $dupStmt->execute([$wsId, $hash]);
            if ($dup = $dupStmt->fetch()) {
                self::json(false, null, "Duplicate file detected: '{$dup['original_filename']}' (Source #{$dup['id']}) has the same SHA-256 hash.", 409);
            }

            UdvpRuntime::ensureDirectories();
            $safeFilename = $hash . '_' . bin2hex(random_bytes(4)) . '.' . $meta['ext'];
            $destPath = UDVP_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFilename;
            if (!move_uploaded_file($meta['tmp'], $destPath)) {
                throw new RuntimeException('Failed to store uploaded file safely.');
            }

            try {
                $profile = UdvpIngest::profileAndRecommend($destPath, $meta['ext']);
            } catch (Throwable $e) {
                @unlink($destPath);
                throw $e;
            }

            $stmt = $pdo->prepare(
                "INSERT INTO data_sources
                 (workspace_id, name, source_type, original_filename, stored_path, file_hash, file_size, status, detected_schema_json, field_mapping_json, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'uploaded', ?, ?, ?)"
            );
            $stmt->execute([
                $wsId,
                $sourceName !== '' ? substr($sourceName, 0, 160) : $meta['name'],
                $meta['ext'],
                $meta['name'],
                $destPath,
                $hash,
                $meta['size'],
                json_encode($profile['fields'], JSON_UNESCAPED_UNICODE),
                json_encode($profile['recommendedMapping'], JSON_UNESCAPED_UNICODE),
                (int)$user['id'],
            ]);
            $sourceId = (int)$pdo->lastInsertId();

            UdvpSecurity::audit($pdo, (int)$user['id'], 'data.upload', 'data_source', (string)$sourceId, [
                'filename' => $meta['name'],
                'type' => $meta['ext'],
                'size' => $meta['size'],
            ]);

            self::json(true, [
                'sourceId' => $sourceId,
                'name' => $sourceName !== '' ? $sourceName : $meta['name'],
                'fileName' => $meta['name'],
                'sourceType' => $meta['ext'],
                'fileSize' => $meta['size'],
                'canonicalFields' => UdvpIngest::CANONICAL_FIELDS,
                'profile' => $profile,
            ]);
        } catch (Throwable $e) {
            self::json(false, null, $e->getMessage(), 422);
        }
    }

    private static function handleProcessSource(PDO $pdo, array $user): void
    {
        $body = self::readJsonBody();
        $sourceId = (int)($body['sourceId'] ?? 0);
        $mapping = is_array($body['mapping'] ?? null) ? $body['mapping'] : [];
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);

        $stmt = $pdo->prepare("SELECT * FROM data_sources WHERE id = ? AND workspace_id = ? LIMIT 1");
        $stmt->execute([$sourceId, $wsId]);
        $source = $stmt->fetch();
        if (!$source) {
            self::json(false, null, 'Data source not found in active workspace.', 404);
        }

        $cleanMapping = [];
        foreach (array_keys(UdvpIngest::CANONICAL_FIELDS) as $canon) {
            $cleanMapping[$canon] = isset($mapping[$canon]) ? trim((string)$mapping[$canon]) : '';
        }

        try {
            $result = UdvpIngest::processSource($pdo, $source, $cleanMapping, (int)$user['id']);
            self::json(true, $result);
        } catch (Throwable $e) {
            UdvpRuntime::logError('Process source failed', ['sourceId' => $sourceId, 'error' => $e->getMessage()]);
            self::json(false, null, $e->getMessage(), 422);
        }
    }

    private static function handleListSources(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM data_sources WHERE workspace_id = ?");
        $cStmt->execute([$wsId]);
        $total = (int)$cStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT ds.id, ds.name, ds.source_type, ds.original_filename, ds.file_size, ds.status,
                    ds.row_count, ds.valid_count, ds.error_count, ds.created_at, ds.processed_at,
                    u.username AS uploaded_by_name
             FROM data_sources ds
             LEFT JOIN users u ON u.id = ds.uploaded_by
             WHERE ds.workspace_id = ?
             ORDER BY ds.created_at DESC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute([$wsId]);

        self::json(true, [
            'items' => $stmt->fetchAll(),
            'page' => $page,
            'total' => $total,
            'pages' => max(1, (int)ceil($total / $limit)),
        ]);
    }

    private static function handleSourceDetails(PDO $pdo): void
    {
        $sourceId = (int)($_GET['id'] ?? 0);
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);

        $stmt = $pdo->prepare("SELECT * FROM data_sources WHERE id = ? AND workspace_id = ? LIMIT 1");
        $stmt->execute([$sourceId, $wsId]);
        $source = $stmt->fetch();
        if (!$source) {
            self::json(false, null, 'Data source not found.', 404);
        }
        unset($source['stored_path']);

        $errStmt = $pdo->prepare(
            "SELECT row_index, field_name, error_code, error_message, raw_value
             FROM import_errors WHERE source_id = ? ORDER BY row_index ASC LIMIT 100"
        );
        $errStmt->execute([$sourceId]);

        self::json(true, [
            'source' => $source,
            'errors' => $errStmt->fetchAll(),
            'canonicalFields' => UdvpIngest::CANONICAL_FIELDS,
        ]);
    }

    private static function handleLoadSourceForRemap(PDO $pdo): void
    {
        $sourceId = (int)($_GET['id'] ?? 0);
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $stmt = $pdo->prepare("SELECT * FROM data_sources WHERE id = ? AND workspace_id = ? LIMIT 1");
        $stmt->execute([$sourceId, $wsId]);
        $source = $stmt->fetch();
        if (!$source || !is_file((string)$source['stored_path'])) {
            self::json(false, null, 'Stored source file not found.', 404);
        }
        try {
            $profile = UdvpIngest::profileAndRecommend((string)$source['stored_path'], (string)$source['source_type']);
            $savedMap = $source['field_mapping_json'] ? json_decode((string)$source['field_mapping_json'], true) : [];
            if (is_array($savedMap) && !empty($savedMap)) {
                $profile['recommendedMapping'] = array_merge($profile['recommendedMapping'], $savedMap);
            }
            self::json(true, [
                'sourceId' => (int)$source['id'],
                'name' => $source['name'],
                'fileName' => $source['original_filename'],
                'sourceType' => $source['source_type'],
                'fileSize' => (int)$source['file_size'],
                'canonicalFields' => UdvpIngest::CANONICAL_FIELDS,
                'profile' => $profile,
            ]);
        } catch (Throwable $e) {
            self::json(false, null, $e->getMessage(), 422);
        }
    }

    private static function handleDeleteSource(PDO $pdo, array $user): void
    {
        $body = self::readJsonBody();
        $sourceId = (int)($body['sourceId'] ?? 0);
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $stmt = $pdo->prepare("SELECT id, original_filename, stored_path FROM data_sources WHERE id = ? AND workspace_id = ? LIMIT 1");
        $stmt->execute([$sourceId, $wsId]);
        $source = $stmt->fetch();
        if (!$source) {
            self::json(false, null, 'Data source not found.', 404);
        }

        $pdo->prepare("DELETE FROM import_errors WHERE source_id = ?")->execute([$sourceId]);
        $pdo->prepare("DELETE FROM import_records WHERE source_id = ?")->execute([$sourceId]);
        $pdo->prepare("DELETE FROM data_sources WHERE id = ?")->execute([$sourceId]);
        if (!empty($source['stored_path']) && is_file((string)$source['stored_path'])) {
            @unlink((string)$source['stored_path']);
        }

        UdvpSecurity::audit($pdo, (int)$user['id'], 'data.delete_source', 'data_source', (string)$sourceId, ['filename' => $source['original_filename']]);
        self::json(true, ['deleted' => $sourceId]);
    }

    private static function handleDashboardAnalytics(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $range = (string)($_GET['range'] ?? '7d');
        self::json(true, UdvpAnalytics::computeMetrics($pdo, $wsId, $range));
    }

    private static function handleMachineDetail(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $machineId = trim((string)($_GET['machineId'] ?? ''));
        $range = (string)($_GET['range'] ?? '7d');
        if ($machineId === '') {
            self::json(false, null, 'Machine ID is required.', 422);
        }
        [$dateSql] = UdvpAnalytics::dateFilterSql($range, 'recorded_at');

        $tStmt = $pdo->prepare(
            "SELECT
                DATE_FORMAT(recorded_at, '%Y-%m-%d %H:00') AS bucket,
                SUM(output_qty) AS output_qty,
                AVG(cycle_time_sec) AS avg_cycle,
                SUM(downtime_sec) AS downtime_sec,
                COUNT(*) AS records
             FROM import_records
             WHERE workspace_id = ? AND is_valid = 1 AND machine_id = ? AND recorded_at IS NOT NULL AND {$dateSql}
             GROUP BY bucket
             ORDER BY bucket ASC
             LIMIT 100"
        );
        $tStmt->execute([$wsId, $machineId]);

        $rStmt = $pdo->prepare(
            "SELECT row_index, recorded_at, output_qty, good_qty, reject_qty, cycle_time_sec, downtime_sec, status_text
             FROM import_records
             WHERE workspace_id = ? AND is_valid = 1 AND machine_id = ? AND {$dateSql}
             ORDER BY id DESC LIMIT 20"
        );
        $rStmt->execute([$wsId, $machineId]);

        self::json(true, [
            'machineId' => $machineId,
            'trends' => $tStmt->fetchAll(),
            'recentRecords' => $rStmt->fetchAll(),
        ]);
    }

    private static function handleExplorerData(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;
        $sourceId = (int)($_GET['sourceId'] ?? 0);
        $machine = trim((string)($_GET['machine'] ?? ''));
        $validFilter = (string)($_GET['valid'] ?? 'all');

        $where = ['r.workspace_id = ?'];
        $params = [$wsId];
        if ($sourceId > 0) {
            $where[] = 'r.source_id = ?';
            $params[] = $sourceId;
        }
        if ($machine !== '') {
            $where[] = 'r.machine_id = ?';
            $params[] = $machine;
        }
        if ($validFilter === 'valid') {
            $where[] = 'r.is_valid = 1';
        } elseif ($validFilter === 'invalid') {
            $where[] = 'r.is_valid = 0';
        }
        $whereSql = implode(' AND ', $where);

        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM import_records r WHERE {$whereSql}");
        $cStmt->execute($params);
        $total = (int)$cStmt->fetchColumn();

        $rStmt = $pdo->prepare(
            "SELECT r.id, r.source_id, r.row_index, r.machine_id, r.recorded_at, r.end_at,
                    r.output_qty, r.target_qty, r.good_qty, r.reject_qty, r.downtime_sec,
                    r.cycle_time_sec, r.status_text, r.is_valid, r.raw_json, ds.original_filename
             FROM import_records r
             LEFT JOIN data_sources ds ON ds.id = r.source_id
             WHERE {$whereSql}
             ORDER BY r.id DESC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $rStmt->execute($params);

        $sources = $pdo->prepare("SELECT id, original_filename FROM data_sources WHERE workspace_id = ? ORDER BY id DESC");
        $sources->execute([$wsId]);

        $machines = $pdo->prepare("SELECT DISTINCT machine_id FROM import_records WHERE workspace_id = ? AND machine_id IS NOT NULL AND machine_id <> '' ORDER BY machine_id ASC");
        $machines->execute([$wsId]);

        self::json(true, [
            'items' => $rStmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int)ceil($total / $limit)),
            'sources' => $sources->fetchAll(),
            'machines' => array_column($machines->fetchAll(), 'machine_id'),
            'fieldInfo' => UdvpAnalytics::getAvailableFields($pdo, $wsId),
        ]);
    }

    private static function handleQualitySummary(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $sStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(row_count),0) AS total_rows,
                    COALESCE(SUM(valid_count),0) AS valid_rows,
                    COALESCE(SUM(error_count),0) AS error_rows
             FROM data_sources WHERE workspace_id = ?"
        );
        $sStmt->execute([$wsId]);
        $totals = $sStmt->fetch() ?: ['total_rows' => 0, 'valid_rows' => 0, 'error_rows' => 0];

        $gStmt = $pdo->prepare(
            "SELECT ie.error_code, COUNT(*) AS cnt
             FROM import_errors ie
             JOIN data_sources ds ON ds.id = ie.source_id
             WHERE ds.workspace_id = ?
             GROUP BY ie.error_code
             ORDER BY cnt DESC"
        );
        $gStmt->execute([$wsId]);

        $eStmt = $pdo->prepare(
            "SELECT ie.id, ie.source_id, ds.original_filename, ie.row_index, ie.field_name, ie.error_code, ie.error_message, ie.raw_value
             FROM import_errors ie
             JOIN data_sources ds ON ds.id = ie.source_id
             WHERE ds.workspace_id = ?
             ORDER BY ie.id DESC LIMIT 100"
        );
        $eStmt->execute([$wsId]);

        self::json(true, [
            'totals' => $totals,
            'byCode' => $gStmt->fetchAll(),
            'recentErrors' => $eStmt->fetchAll(),
            'fieldInfo' => UdvpAnalytics::getAvailableFields($pdo, $wsId),
        ]);
    }

    private static function handleKpiDiscovery(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        self::json(true, UdvpAnalytics::discoverKpis($pdo, $wsId));
    }

    private static function handleToggleKpi(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $body = self::readJsonBody();
        $key = trim((string)($body['kpiKey'] ?? ''));
        $enable = !empty($body['enable']) ? 1 : 0;

        $found = null;
        foreach (UdvpAnalytics::KPI_CATALOG as $k) {
            if ($k['key'] === $key) {
                $found = $k;
                break;
            }
        }
        if (!$found) {
            self::json(false, null, 'Unknown KPI key.', 404);
        }

        if ($enable === 1) {
            $avail = UdvpAnalytics::getAvailableFields($pdo, $wsId)['available'];
            $missing = array_values(array_diff($found['required'], $avail));
            if (!empty($missing)) {
                self::json(false, null, 'Cannot enable KPI: missing required field(s): ' . implode(', ', $missing) . '.', 422);
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO kpi_definitions (workspace_id, kpi_key, name, category, description, formula_text, unit, required_fields_json, chart_types_json, is_enabled)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled)"
        );
        $stmt->execute([
            $wsId,
            $found['key'],
            $found['name'],
            $found['category'],
            $found['description'],
            $found['formula'],
            $found['unit'],
            json_encode($found['required']),
            json_encode($found['charts']),
            $enable,
        ]);

        UdvpSecurity::audit($pdo, (int)$user['id'], 'kpi.toggle', 'kpi', $key, ['enabled' => $enable]);
        self::json(true, ['kpiKey' => $key, 'isEnabled' => $enable === 1]);
    }

    private static function handleKpiManagementData(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $discovery = UdvpAnalytics::discoverKpis($pdo, $wsId);

        $stmt = $pdo->prepare("SELECT * FROM kpi_definitions WHERE workspace_id = ? ORDER BY id ASC");
        $stmt->execute([$wsId]);
        $customOrSaved = $stmt->fetchAll();
        $savedByKey = [];
        foreach ($customOrSaved as $row) {
            $savedByKey[$row['kpi_key']] = $row;
        }

        $catalogKeys = [];
        $allKpis = [];
        foreach ($discovery['kpis'] as $k) {
            $catalogKeys[$k['key']] = true;
            $saved = $savedByKey[$k['key']] ?? null;
            $cfg = $saved && $saved['config_json'] ? json_decode($saved['config_json'], true) : [];
            $allKpis[] = [
                'key' => $k['key'],
                'name' => $saved ? $saved['name'] : $k['name'],
                'category' => $saved ? $saved['category'] : $k['category'],
                'description' => $saved ? $saved['description'] : $k['description'],
                'formula' => $saved ? $saved['formula_text'] : $k['formula'],
                'unit' => $saved ? $saved['unit'] : $k['unit'],
                'aggregation' => $cfg['aggregation'] ?? 'SUM',
                'field' => $cfg['field'] ?? ($k['required'][0] ?? ''),
                'target' => $cfg['target'] ?? null,
                'classification' => $k['classification'],
                'missing' => $k['missing'],
                'required' => $k['required'],
                'isEnabled' => $saved ? ((int)$saved['is_enabled'] === 1) : false,
                'isCustom' => false,
            ];
        }

        foreach ($customOrSaved as $row) {
            if (isset($catalogKeys[$row['kpi_key']])) {
                continue;
            }
            $cfg = $row['config_json'] ? json_decode($row['config_json'], true) : [];
            $reqField = (string)($cfg['field'] ?? '');
            $rawField = (string)($cfg['rawField'] ?? '');
            $missingCustom = ($rawField === '' && $reqField !== '' && !in_array($reqField, $discovery['fieldInfo']['available'], true)) ? [$reqField] : [];
            $allKpis[] = [
                'key' => $row['kpi_key'],
                'name' => $row['name'],
                'category' => $row['category'],
                'description' => $row['description'],
                'formula' => $row['formula_text'],
                'unit' => $row['unit'],
                'aggregation' => $cfg['aggregation'] ?? 'SUM',
                'field' => $rawField !== '' ? ('raw:' . $rawField) : $reqField,
                'target' => $cfg['target'] ?? null,
                'classification' => empty($missingCustom) ? 'available' : 'not_available',
                'missing' => $missingCustom,
                'required' => $rawField !== '' ? [$rawField] : ($reqField !== '' ? [$reqField] : []),
                'isEnabled' => (int)$row['is_enabled'] === 1,
                'isCustom' => true,
            ];
        }

        $histStmt = $pdo->query(
            "SELECT a.action, a.entity_id, a.details_json, a.created_at, u.username
             FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity_type = 'kpi'
             ORDER BY a.id DESC LIMIT 20"
        );

        self::json(true, [
            'kpis' => $allKpis,
            'history' => $histStmt->fetchAll(),
            'availableFields' => $discovery['fieldInfo']['available'],
            'universalFields' => UdvpAnalytics::getUniversalFields($pdo, $wsId),
        ]);
    }

    private static function handleSaveKpi(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $body = self::readJsonBody();

        // Support saving directly from Visual, JSON, or XML mode
        $mode = (string)($body['mode'] ?? 'visual');
        if ($mode === 'xml') {
            $xmlStr = trim((string)($body['xmlPayload'] ?? ''));
            if ($xmlStr === '') {
                self::json(false, null, 'XML payload is empty.', 422);
            }
            if (stripos($xmlStr, '<!DOCTYPE') !== false || stripos($xmlStr, '<!ENTITY') !== false) {
                self::json(false, null, 'XML rejected: DOCTYPE and ENTITY declarations are prohibited.', 422);
            }
            $reader = new XMLReader();
            if (!@$reader->xml($xmlStr, null, LIBXML_NONET | LIBXML_COMPACT)) {
                self::json(false, null, 'Invalid XML syntax.', 422);
            }
            $parsed = [];
            $curTag = null;
            while (@$reader->read()) {
                if ($reader->nodeType === XMLReader::DOC_TYPE || $reader->nodeType === XMLReader::ENTITY_REF) {
                    $reader->close();
                    self::json(false, null, 'XML rejected: prohibited DTD or entity reference.', 422);
                }
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->depth === 1) {
                    $curTag = strtolower($reader->name);
                    $parsed[$curTag] = '';
                } elseif (($reader->nodeType === XMLReader::TEXT || $reader->nodeType === XMLReader::CDATA) && $curTag !== null) {
                    $parsed[$curTag] .= trim($reader->value);
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === 1) {
                    $curTag = null;
                }
            }
            $reader->close();
            $body = [
                'kpiKey' => $parsed['key'] ?? ($parsed['kpikey'] ?? ''),
                'name' => $parsed['name'] ?? '',
                'field' => $parsed['field'] ?? '',
                'category' => $parsed['category'] ?? 'production',
                'aggregation' => strtoupper($parsed['aggregation'] ?? 'SUM'),
                'unit' => $parsed['unit'] ?? 'units',
                'target' => $parsed['target'] ?? '',
                'description' => $parsed['description'] ?? '',
                'formula' => $parsed['formula'] ?? '',
                'isEnabled' => in_array(strtolower((string)($parsed['enabled'] ?? 'false')), ['1', 'true', 'yes'], true),
            ];
        } elseif ($mode === 'json') {
            $jsonStr = trim((string)($body['jsonPayload'] ?? ''));
            $decoded = json_decode($jsonStr, true);
            if (!is_array($decoded)) {
                self::json(false, null, 'Invalid JSON syntax.', 422);
            }
            $body = $decoded;
        }

        $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string)($body['kpiKey'] ?? ''))));
        $name = trim((string)($body['name'] ?? ''));
        $category = trim((string)($body['category'] ?? 'production'));
        $desc = trim((string)($body['description'] ?? ''));
        $field = trim((string)($body['field'] ?? ''));
        $rawField = '';
        if (str_starts_with($field, 'raw:')) {
            $rawField = substr($field, 4);
            $field = '';
        }
        $agg = in_array($body['aggregation'] ?? '', ['SUM', 'AVG', 'MIN', 'MAX', 'COUNT', 'COUNT_DISTINCT'], true) ? $body['aggregation'] : 'SUM';
        $formula = trim((string)($body['formula'] ?? ''));
        $fmtExpr = static fn(string $a, string $f): string => $a === 'COUNT_DISTINCT' ? "COUNT(DISTINCT {$f})" : "{$a}({$f})";
        if ($rawField !== '') {
            $formula = $fmtExpr($agg, $rawField);
        } elseif ($field !== '' && array_key_exists($field, UdvpIngest::CANONICAL_FIELDS)) {
            $formula = $fmtExpr($agg, $field);
        }
        $unit = trim((string)($body['unit'] ?? 'units'));
        $target = ($body['target'] ?? '') !== '' && is_numeric($body['target']) ? (float)$body['target'] : null;
        $isEnabled = !empty($body['isEnabled']) ? 1 : 0;

        if ($name === '' || $formula === '') {
            self::json(false, null, 'KPI name and data field / formula are required.', 422);
        }
        if ($isEnabled === 1) {
            if ($rawField !== '') {
                $uNames = array_column(UdvpAnalytics::getUniversalFields($pdo, $wsId), 'name');
                if (!in_array($rawField, $uNames, true)) {
                    self::json(false, null, "Cannot enable KPI: uploaded field '{$rawField}' not found in workspace.", 422);
                }
            } elseif ($field !== '') {
                $avail = UdvpAnalytics::getAvailableFields($pdo, $wsId)['available'];
                if (!in_array($field, $avail, true)) {
                    self::json(false, null, "Cannot enable KPI: selected field '{$field}' has no mapped data in this workspace.", 422);
                }
            }
        }
        if ($key === '') {
            $key = 'custom_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($name));
        }

        $configJson = json_encode(['aggregation' => $agg, 'field' => $field, 'rawField' => $rawField, 'target' => $target], JSON_UNESCAPED_UNICODE);
        $stmt = $pdo->prepare(
            "INSERT INTO kpi_definitions
             (workspace_id, kpi_key, name, category, description, formula_text, unit, required_fields_json, chart_types_json, is_enabled, config_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, '[]', '[\"kpi_card\",\"bar\"]', ?, ?)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                category = VALUES(category),
                description = VALUES(description),
                formula_text = VALUES(formula_text),
                unit = VALUES(unit),
                is_enabled = VALUES(is_enabled),
                config_json = VALUES(config_json)"
        );
        $stmt->execute([
            $wsId,
            substr($key, 0, 64),
            substr($name, 0, 120),
            substr($category, 0, 64),
            substr($desc, 0, 255),
            substr($formula, 0, 255),
            substr($unit, 0, 32),
            $isEnabled,
            $configJson,
        ]);

        UdvpSecurity::audit($pdo, (int)$user['id'], 'kpi.save', 'kpi', $key, ['name' => $name, 'mode' => $mode, 'unit' => $unit, 'agg' => $agg]);
        self::json(true, ['kpiKey' => $key]);
    }

    private static function handlePreviewKpi(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $field = trim((string)($_GET['field'] ?? ''));
        $agg = in_array($_GET['agg'] ?? '', ['SUM', 'AVG', 'MIN', 'MAX', 'COUNT', 'COUNT_DISTINCT'], true) ? $_GET['agg'] : 'COUNT';

        if ($field === '') {
            self::json(true, ['valid' => false, 'sampleValue' => null, 'rowCount' => 0, 'reason' => 'No field selected.']);
        }

        $isRaw = str_starts_with($field, 'raw:');
        $colName = $isRaw ? substr($field, 4) : $field;

        if ($isRaw) {
            $uNames = array_column(UdvpAnalytics::getUniversalFields($pdo, $wsId), 'name');
            if (!in_array($colName, $uNames, true)) {
                self::json(true, ['valid' => false, 'sampleValue' => null, 'rowCount' => 0, 'reason' => "Field '{$colName}' not found in uploaded datasets."]);
            }
            $safeKey = str_replace(['\\', '"', '$', "'"], ['', '', '', ''], $colName);
            $expr = "JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.\"{$safeKey}\"'))";
        } else {
            if (!array_key_exists($colName, UdvpIngest::CANONICAL_FIELDS)) {
                self::json(true, ['valid' => false, 'sampleValue' => null, 'rowCount' => 0, 'reason' => 'Unknown canonical field.']);
            }
            $avail = UdvpAnalytics::getAvailableFields($pdo, $wsId)['available'];
            if (!in_array($colName, $avail, true)) {
                self::json(true, ['valid' => false, 'sampleValue' => null, 'rowCount' => 0, 'reason' => "Canonical field '{$colName}' is not mapped in this workspace."]);
            }
            $expr = $colName;
        }

        if ($agg === 'COUNT_DISTINCT') {
            $aggSql = "COUNT(DISTINCT NULLIF({$expr}, ''))";
        } elseif ($agg === 'COUNT') {
            $aggSql = "COUNT(NULLIF({$expr}, ''))";
        } else {
            $aggSql = "{$agg}(CAST(NULLIF({$expr}, '') AS DECIMAL(18,4)))";
        }

        $stmt = $pdo->prepare("SELECT {$aggSql} AS val, COUNT(*) AS cnt FROM import_records WHERE workspace_id = ? AND is_valid = 1");
        $stmt->execute([$wsId]);
        $row = $stmt->fetch() ?: ['val' => null, 'cnt' => 0];

        self::json(true, [
            'valid' => $row['val'] !== null,
            'sampleValue' => $row['val'] !== null ? round((float)$row['val'], 2) : null,
            'rowCount' => (int)$row['cnt'],
            'reason' => $row['val'] !== null ? 'Calculated from validated workspace records.' : 'No non-empty values found.',
        ]);
    }

    private static function handleExportKpi(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $key = trim((string)($_GET['key'] ?? ''));
        $format = strtolower((string)($_GET['format'] ?? 'xml')) === 'json' ? 'json' : 'xml';

        $stmt = $pdo->prepare("SELECT * FROM kpi_definitions WHERE workspace_id = ? AND kpi_key = ? LIMIT 1");
        $stmt->execute([$wsId, $key]);
        $row = $stmt->fetch();
        if (!$row) {
            self::json(false, null, 'KPI definition not found in database (save it first).', 404);
        }
        $cfg = $row['config_json'] ? json_decode($row['config_json'], true) : [];
        $field = !empty($cfg['rawField']) ? ('raw:' . $cfg['rawField']) : ($cfg['field'] ?? '');
        $payload = [
            'kpiKey' => $row['kpi_key'],
            'name' => $row['name'],
            'field' => $field,
            'aggregation' => $cfg['aggregation'] ?? 'SUM',
            'formula' => $row['formula_text'],
            'unit' => $row['unit'],
            'category' => $row['category'],
            'target' => $cfg['target'] ?? '',
            'description' => $row['description'],
            'isEnabled' => (int)$row['is_enabled'] === 1,
        ];

        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.json"');
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }

        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.xml"');
        $x = static fn($v): string => htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<kpi>\n";
        echo "  <key>{$x($payload['kpiKey'])}</key>\n";
        echo "  <name>{$x($payload['name'])}</name>\n";
        echo "  <field>{$x($payload['field'])}</field>\n";
        echo "  <aggregation>{$x($payload['aggregation'])}</aggregation>\n";
        echo "  <formula>{$x($payload['formula'])}</formula>\n";
        echo "  <unit>{$x($payload['unit'])}</unit>\n";
        echo "  <category>{$x($payload['category'])}</category>\n";
        echo "  <target>{$x($payload['target'])}</target>\n";
        echo "  <description>{$x($payload['description'])}</description>\n";
        echo "  <enabled>" . ($payload['isEnabled'] ? 'true' : 'false') . "</enabled>\n";
        echo "</kpi>\n";
        exit;
    }

    private static function handleDashboardsList(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $canEdit = in_array($user['role'], ['admin', 'analyst'], true);
        $sql = $canEdit
            ? "SELECT d.*, u.username AS author FROM dashboards d LEFT JOIN users u ON u.id = d.created_by WHERE d.workspace_id = ? ORDER BY d.updated_at DESC"
            : "SELECT d.*, u.username AS author FROM dashboards d LEFT JOIN users u ON u.id = d.created_by WHERE d.workspace_id = ? AND d.status = 'published' ORDER BY d.updated_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$wsId]);
        self::json(true, ['items' => $stmt->fetchAll(), 'canEdit' => $canEdit]);
    }

    private static function handleSaveDashboard(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $body = self::readJsonBody();
        $id = (int)($body['id'] ?? 0);
        $title = trim((string)($body['title'] ?? ''));
        $desc = trim((string)($body['description'] ?? ''));
        $status = ($body['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        $widgets = is_array($body['widgets'] ?? null) ? $body['widgets'] : [];

        if ($title === '') {
            self::json(false, null, 'Dashboard title is required.', 422);
        }

        $avail = UdvpAnalytics::getAvailableFields($pdo, $wsId)['available'];
        $hasTime = in_array('recorded_at', $avail, true);
        $hasMachine = in_array('machine_id', $avail, true);

        $safeWidgets = [];
        $incompatible = [];
        foreach ($widgets as $w) {
            if (!is_array($w)) {
                continue;
            }
            $metric = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($w['metric'] ?? 'total_production'));
            $wTitle = substr(trim((string)($w['title'] ?? 'Widget')), 0, 80);
            if ($metric === 'machine_comparison' && !$hasMachine) {
                $incompatible[] = "{$wTitle} (requires machine_id)";
            } elseif ($metric !== 'machine_comparison' && $metric !== 'category_breakdown' && !$hasTime) {
                $incompatible[] = "{$wTitle} (requires recorded_at)";
            }
            $safeWidgets[] = [
                'id' => preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($w['id'] ?? uniqid('w_'))),
                'title' => $wTitle,
                'type' => in_array($w['type'] ?? '', ['kpi', 'line', 'bar', 'doughnut', 'table'], true) ? $w['type'] : 'kpi',
                'metric' => $metric,
            ];
        }
        if ($status === 'published' && !empty($incompatible)) {
            self::json(false, null, 'Cannot publish dashboard with incompatible widgets: ' . implode('; ', $incompatible) . '. Save as Draft or remove/fix incompatible widgets.', 422);
        }
        $layoutJson = json_encode(['widgets' => $safeWidgets], JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            $stmt = $pdo->prepare(
                "UPDATE dashboards SET title = ?, description = ?, status = ?, layout_json = ?, published_at = IF(? = 'published', NOW(), published_at)
                 WHERE id = ? AND workspace_id = ?"
            );
            $stmt->execute([substr($title, 0, 140), substr($desc, 0, 255), $status, $layoutJson, $status, $id, $wsId]);
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO dashboards (workspace_id, title, description, status, layout_json, created_by, published_at)
                 VALUES (?, ?, ?, ?, ?, ?, IF(? = 'published', NOW(), NULL))"
            );
            $stmt->execute([$wsId, substr($title, 0, 140), substr($desc, 0, 255), $status, $layoutJson, (int)$user['id'], $status]);
            $id = (int)$pdo->lastInsertId();
        }

        UdvpSecurity::audit($pdo, (int)$user['id'], 'dashboard.save', 'dashboard', (string)$id, ['status' => $status]);
        self::json(true, ['id' => $id, 'status' => $status]);
    }

    private static function handleSetDatasetClass(PDO $pdo, array $user): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $body = self::readJsonBody();
        $classType = trim((string)($body['datasetClass'] ?? ''));
        $valid = ['auto', 'master_reference', 'production_transaction', 'machine_telemetry', 'quality_inspection', 'financial_transactional', 'general_tabular', 'mixed', 'unknown'];
        if (!in_array($classType, $valid, true)) {
            self::json(false, null, 'Invalid dataset classification.', 422);
        }
        $key = "ws_{$wsId}_dataset_class";
        if ($classType === 'auto') {
            $pdo->prepare("DELETE FROM system_settings WHERE setting_key = ?")->execute([$key]);
        } else {
            $pdo->prepare(
                "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            )->execute([$key, $classType]);
        }
        UdvpSecurity::audit($pdo, (int)$user['id'], 'intelligence.classify', 'workspace', (string)$wsId, ['datasetClass' => $classType]);
        self::json(true, ['datasetClass' => $classType]);
    }

    private static function handleReportExport(PDO $pdo): void
    {
        $wsId = (int)($_SESSION['workspace_id'] ?? 1);
        $range = (string)($_GET['range'] ?? '7d');
        [$dateSql] = UdvpAnalytics::dateFilterSql($range, 'recorded_at');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="udvp_production_report.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['Machine ID', 'Recorded At', 'Output Qty', 'Target Qty', 'Good Qty', 'Reject Qty', 'Cycle Time (s)', 'Downtime (s)', 'Status']);

        $stmt = $pdo->prepare(
            "SELECT machine_id, recorded_at, output_qty, target_qty, good_qty, reject_qty, cycle_time_sec, downtime_sec, status_text
             FROM import_records
             WHERE workspace_id = ? AND is_valid = 1 AND {$dateSql}
             ORDER BY recorded_at DESC LIMIT 10000"
        );
        $stmt->execute([$wsId]);
        while ($row = $stmt->fetch()) {
            fputcsv($out, array_values($row));
        }
        fclose($out);
        exit;
    }

    private static function handleAdminData(PDO $pdo): void
    {
        $users = $pdo->query("SELECT id, username, email, full_name, role, is_active, last_login_at, created_at FROM users ORDER BY id ASC")->fetchAll();
        $workspaces = $pdo->query("SELECT id, name, code, timezone, created_at FROM workspaces ORDER BY id ASC")->fetchAll();
        $logs = $pdo->query(
            "SELECT a.id, a.action, a.entity_type, a.entity_id, a.ip_address, a.created_at, u.username
             FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT 50"
        )->fetchAll();
        self::json(true, ['users' => $users, 'workspaces' => $workspaces, 'auditLogs' => $logs]);
    }

    private static function handleAdminCreateUser(PDO $pdo, array $admin): void
    {
        $body = self::readJsonBody();
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $fullName = trim((string)($body['fullName'] ?? ''));
        $role = (string)($body['role'] ?? 'viewer');
        $password = (string)($body['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            self::json(false, null, 'Provide valid username, email, and password (min 8 chars).', 422);
        }
        if (!in_array($role, ['admin', 'analyst', 'operator', 'viewer'], true)) {
            self::json(false, null, 'Invalid role.', 422);
        }

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, email, full_name, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute([$username, $email, $fullName ?: $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $newId = (int)$pdo->lastInsertId();
            UdvpSecurity::audit($pdo, (int)$admin['id'], 'admin.create_user', 'user', (string)$newId, ['username' => $username, 'role' => $role]);
            self::json(true, ['id' => $newId]);
        } catch (Throwable) {
            self::json(false, null, 'Username or email already exists.', 409);
        }
    }

    private static function handleAdminToggleUser(PDO $pdo, array $admin): void
    {
        $body = self::readJsonBody();
        $targetId = (int)($body['userId'] ?? 0);
        if ($targetId === (int)$admin['id']) {
            self::json(false, null, 'You cannot deactivate your own account.', 422);
        }
        $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?")->execute([$targetId]);
        UdvpSecurity::audit($pdo, (int)$admin['id'], 'admin.toggle_user', 'user', (string)$targetId);
        self::json(true, ['userId' => $targetId]);
    }

    private static function handleAdminCreateWorkspace(PDO $pdo, array $admin): void
    {
        $body = self::readJsonBody();
        $name = trim((string)($body['name'] ?? ''));
        $code = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($body['code'] ?? '')));
        if ($name === '' || $code === '') {
            self::json(false, null, 'Plant name and code are required.', 422);
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO workspaces (name, code, timezone) VALUES (?, ?, 'UTC')");
            $stmt->execute([substr($name, 0, 120), substr($code, 0, 40)]);
            $id = (int)$pdo->lastInsertId();
            UdvpSecurity::audit($pdo, (int)$admin['id'], 'admin.create_workspace', 'workspace', (string)$id, ['code' => $code]);
            self::json(true, ['id' => $id]);
        } catch (Throwable) {
            self::json(false, null, 'Workspace code already exists.', 409);
        }
    }

    private static function handleChangePassword(PDO $pdo, array $user): void
    {
        $body = self::readJsonBody();
        $curr = (string)($body['currentPassword'] ?? '');
        $next = (string)($body['newPassword'] ?? '');
        if (strlen($next) < 8) {
            self::json(false, null, 'New password must be at least 8 characters.', 422);
        }
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([(int)$user['id']]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($curr, $hash)) {
            self::json(false, null, 'Current password is incorrect.', 401);
        }
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([password_hash($next, PASSWORD_DEFAULT), (int)$user['id']]);
        UdvpSecurity::audit($pdo, (int)$user['id'], 'auth.change_password', 'user', (string)$user['id']);
        self::json(true, ['changed' => true]);
    }
}

// ============================================================================
// 6. HTML SHELL RENDERER
// ============================================================================

function renderHtmlShell(?array $bootstrap, ?string $dbError): void
{
    UdvpSecurity::sendSecurityHeaders(false);
    $bootstrapJson = json_encode(
        $bootstrap ?? ['dbError' => $dbError],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    );
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(UDVP_APP_NAME . ' — ' . UDVP_APP_TITLE, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="script.js" defer></script>
</head>
<body>
    <script id="udvp-bootstrap" type="application/json"><?= $bootstrapJson ?></script>
    <div id="udvp-root" class="udvp-root">
        <div class="udvp-boot-loader">
            <div class="spinner"></div>
            <p>Initializing UDVP Industrial Analytics...</p>
        </div>
    </div>
    <div id="udvp-toast-container" class="toast-container" aria-live="polite"></div>
</body>
</html>
<?php
}

// ============================================================================
// 7. REQUEST ENTRYPOINT
// ============================================================================

UdvpRuntime::ensureDirectories();
UdvpSecurity::startSession();

$pdo = UdvpDatabase::connect($udvpDbConfig);
$action = isset($_GET['action']) ? trim((string)$_GET['action']) : '';

if ($action !== '') {
    if ($pdo === null) {
        UdvpApi::json(false, null, UdvpDatabase::getConnectionError() ?? 'Database unavailable.', 503);
    }
    UdvpApi::dispatch($pdo, $action);
}

if ($pdo === null) {
    renderHtmlShell(null, UdvpDatabase::getConnectionError());
    exit;
}

renderHtmlShell(UdvpApi::buildBootstrapPayload($pdo), null);
