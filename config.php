<?php
/**
 * Global Configuration & Database Connection Helper for Admin App
 */

// Simple dotenv parser
function loadEnv($dir) {
    $paths = [
        $dir . '/.env',
        $dir . '/../.env',
        $dir . '/../server/.env'
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) continue;
                list($name, $value) = explode('=', $line, 2);
                $name = trim($name);
                $value = trim($value);
                
                // Strip quotes if present
                if (preg_match('/^"(.*)"$/', $value, $matches)) {
                    $value = $matches[1];
                } elseif (preg_match('/^\'(.*)\'$/', $value, $matches)) {
                    $value = $matches[1];
                }
                
                if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                    putenv("{$name}={$value}");
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
            break; // Load first found .env
        }
    }
}

loadEnv(__DIR__);

// Helper to get environment variables reliably
function getEnvVar($key, $default = null) {
    if (getenv($key) !== false) return getenv($key);
    if (isset($_ENV[$key])) return $_ENV[$key];
    if (isset($_SERVER[$key])) return $_SERVER[$key];
    return $default;
}

// DB Credentials
$dbHost = 'localhost';
$dbPort = '3306';
$dbUser = 'paxyocom_newRender';
$dbPass = '_[xgm!h,PT0MUx,y';
$dbName = 'paxyocom_paxyov3';

// Override DB credentials from environment variables if specified
$dbHost = getEnvVar('DB_HOST', $dbHost);
$dbPort = getEnvVar('DB_PORT', $dbPort);
$dbUser = getEnvVar('DB_USER', $dbUser);
$dbPass = getEnvVar('DB_PASS', $dbPass);
$dbName = getEnvVar('DB_NAME', $dbName);

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (in_array(strtolower((string) getEnvVar('DB_SSL', '')), ['1', 'true', 'yes', 'on'], true)) { if (defined('PDO::MYSQL_ATTR_SSL_MODE')) { $options[PDO::MYSQL_ATTR_SSL_MODE] = 'REQUIRED'; } if (file_exists('/etc/ssl/certs/ca-certificates.crt')) { $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt'; } if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) { $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false; } } $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed', 'details' => $e->getMessage()]);
    exit;
}

// Global configurations
$botToken = getEnvVar('CLIENT_BOT_TOKEN', getEnvVar('BOT_TOKEN', '8590320768:AAHwFYYxr5h0_mJdwQ9In14qvL3pquzTEUs'));
$gopApiKey = getEnvVar('GODOFPANEL_API_KEY');
if (empty($gopApiKey) || $gopApiKey === '1ab105b132d1426faf94ad6e4eb64e35' || $gopApiKey === '8951b5e44c5779244a9abccb36f33074') {
    $gopApiKey = '5a9b9d878be6f89f85489975efe48751';
}
$smmProviderUrl = getEnvVar('SMM_PROVIDER_URL', getEnvVar('PROVIDER_API_URL', 'https://godofpanel.com/api/v2'));

// Admin auth globals
$adminPassword = getEnvVar('ADMIN_PASSWORD', 'R34234'); // Default fallback password
$adminBotId = $botToken ? explode(':', $botToken)[0] : '';
$chapaSecretKey = getEnvVar('CHAPA_SECRET_KEY');
if (!$chapaSecretKey || strpos($chapaSecretKey, 'tEs') !== false || strpos($chapaSecretKey, 'Mg2Kc') !== false) {
    $chapaSecretKey = 'CHASECK-WGUq6JVPIxSmjVSWTebh5UOOcshNscEd';
}
$chapaBaseUrl = getEnvVar('CHAPA_BASE_URL', 'https://api.chapa.co/v1');
$siteUrl = getEnvVar('SITE_URL', 'https://paxyo.com');
$minDeposit = (int)(getEnvVar('MIN_DEPOSIT', 10));
$maxDeposit = (int)(getEnvVar('MAX_DEPOSIT', 100000));
$smsApiKey = getEnvVar('SMS_API_KEY', 'PEQBNQ8X1P6MBJH76701ZUGIX5DP7UOZ:1098');
$smsApiUrl = 'https://smsethiopia.com/api/sms/send';

// Helper for HTTP requests (replacing fetch)
function curlRequest($method, $url, $headers = [], $body = null, $timeout = 30) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Keep simple for shared hosting cert trust issues
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    
    $defaultHeaders = [];
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($body) {
            $formattedBody = is_array($body) ? http_build_query($body) : $body;
            curl_setopt($ch, CURLOPT_POSTFIELDS, $formattedBody);
            if (is_array($body)) {
                $defaultHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }
    } elseif (strtoupper($method) === 'GET' && $body) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($body);
        curl_setopt($ch, CURLOPT_URL, $url);
    }
    
    $finalHeaders = array_merge($defaultHeaders, $headers);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $finalHeaders);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'body' => $response,
        'error' => $error
    ];
}
