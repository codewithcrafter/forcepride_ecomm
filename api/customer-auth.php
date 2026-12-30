<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

fp_start_session();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $cust = $_SESSION['fp_customer'] ?? null;
    fp_json_response([
        'ok'       => true,
        'customer' => $cust ? [
            'id'        => (int) $cust['id'],
            'full_name' => (string) $cust['full_name'],
            'email'     => (string) $cust['email'],
        ] : null,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$action = (string) ($data['action'] ?? 'login');

if ($action === 'logout') {
    unset($_SESSION['fp_customer']);
    fp_json_response(['ok' => true, 'message' => 'Signed out successfully.']);
}

$email    = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');
$fullName = trim((string) ($data['full_name'] ?? ''));
$ip       = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
$ua       = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

$recordLogin = function (?int $custId, string $name, string $mail, string $status, string $method) use ($pdo, $ip, $ua): void {
    $stmt = $pdo->prepare('
        INSERT INTO customer_logins (customer_id, customer_name, customer_email, login_status, login_method, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$custId, $name, $mail, $status, $method, $ip, $ua]);
};

if ($action === 'register') {
    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        fp_json_response(['ok' => false, 'error' => 'Name, valid email, and password (min 6 chars) are required.'], 422);
    }

    $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM customers WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing && !empty($existing['password_hash'])) {
        fp_json_response(['ok' => false, 'error' => 'An account with this email already exists. Please sign in.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($existing) {
        $custId = (int) $existing['id'];
        $pdo->prepare('UPDATE customers SET full_name = ?, password_hash = ?, is_active = 1 WHERE id = ?')
            ->execute([$fullName, $hash, $custId]);
    } else {
        $pdo->prepare('INSERT INTO customers (full_name, email, password_hash, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$fullName, $email, $hash]);
        $custId = (int) $pdo->lastInsertId();
    }

    session_regenerate_id(true);
    $_SESSION['fp_customer'] = [
        'id'        => $custId,
        'full_name' => $fullName,
        'email'     => $email,
    ];
    $recordLogin($custId, $fullName, $email, 'success', 'registration');

    fp_json_response([
        'ok'       => true,
        'message'  => 'Account created and signed in.',
        'customer' => $_SESSION['fp_customer'],
    ]);
}

// Default: login
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    fp_json_response(['ok' => false, 'error' => 'Please enter your email and password.'], 422);
}

$stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, is_active FROM customers WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$cust = $stmt->fetch();

if (!$cust || empty($cust['password_hash']) || !$cust['is_active'] || !password_verify($password, $cust['password_hash'])) {
    $recordLogin(
        $cust ? (int) $cust['id'] : null,
        $cust['full_name'] ?? '',
        $email,
        'failed',
        'password'
    );
    fp_json_response(['ok' => false, 'error' => 'Invalid email or password.'], 401);
}

session_regenerate_id(true);
$_SESSION['fp_customer'] = [
    'id'        => (int) $cust['id'],
    'full_name' => $cust['full_name'],
    'email'     => $cust['email'],
];
$recordLogin((int) $cust['id'], $cust['full_name'], $cust['email'], 'success', 'password');

fp_json_response([
    'ok'       => true,
    'message'  => 'Signed in successfully.',
    'customer' => $_SESSION['fp_customer'],
]);
