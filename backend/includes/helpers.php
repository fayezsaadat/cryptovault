<?php
/**
 * CryptoVault - Backend Helper Functions
 * Provides JSON responses, input parsing, sanitization, and database helpers.
 */

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

function sanitize_input(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function get_auth_user_id(): ?int
{
    $auth = '';

    // 1) Standard header via getallheaders()
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) { $auth = $v; break; }
        }
    }
    // 2) apache_request_headers() as a second source
    if ($auth === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) { $auth = $v; break; }
        }
    }
    // 3) Server vars (some hosts expose it via redirect)
    if ($auth === '') {
        $auth = $_SERVER['HTTP_AUTHORIZATION']
             ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
             ?? '';
    }
    if ($auth && preg_match('/Bearer\s+(\d+)/i', $auth, $m)) {
        return (int) $m[1];
    }

    // 4) Fallback for shared hosts that strip the Authorization header:
    //    accept the token from a query param or JSON/form body ("token").
    $token = $_GET['token'] ?? $_POST['token'] ?? null;
    if ($token === null) {
        $body = json_decode(file_get_contents('php://input'), true);
        if (is_array($body) && isset($body['token'])) $token = $body['token'];
    }
    if ($token !== null && preg_match('/^\d+$/', (string) $token)) {
        return (int) $token;
    }

    return null;
}

function verify_admin(): bool
{
    $userId = get_auth_user_id();
    if (!$userId) return false;
    require_once __DIR__ . '/../config/database.php';
    $stmt = db()->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $role = $stmt->fetchColumn();
    return $role === 'admin';
}

function getDepositAddresses(): array
{
    try {
        require_once __DIR__ . '/../config/database.php';
        $rows = db()->query('SELECT network, address FROM deposit_addresses')->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $out[$row['network']] = $row['address'];
        }
        if (!$out) {
            $out = [
                'TRC20' => 'TJ9xDemoWalletAddr3kQ8vN2mPzXr7sB4cT',
                'ERC20' => '0xDemo9f3A1c2B4d5E6f7890AbCdEf1234567890',
                'BEP20' => '0xBEPDemo1A2b3C4d5E6f7890aBcDeF09876543'
            ];
        }
        return $out;
    } catch (Exception $e) {
        return [
            'TRC20' => 'TJ9xDemoWalletAddr3kQ8vN2mPzXr7sB4cT',
            'ERC20' => '0xDemo9f3A1c2B4d5E6f7890AbCdEf1234567890',
            'BEP20' => '0xBEPDemo1A2b3C4d5E6f7890aBcDeF09876543'
        ];
    }
}

function saveDepositAddresses(array $addresses): void
{
    require_once __DIR__ . '/../config/database.php';
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO deposit_addresses (network, address) VALUES (?, ?) ON DUPLICATE KEY UPDATE address = VALUES(address)');
    foreach ($addresses as $network => $address) {
        $stmt->execute([$network, sanitize_input((string) $address)]);
    }
}

if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
        return $headers;
    }
}
