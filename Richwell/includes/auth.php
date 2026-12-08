<?php

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function current_staff(): ?array
{
    if (empty($_SESSION['staff']) || !is_array($_SESSION['staff'])) {
        return null;
    }
    $u = $_SESSION['staff'];
    if (empty($u['username']) || empty($u['role'])) {
        return null;
    }
    return $u;
}

function require_staff(bool $managerOnly = false): array
{
    $user = current_staff();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ($managerOnly && ($user['role'] ?? '') !== 'manager') {
        header('Location: orders.php');
        exit;
    }
    return $user;
}

function attempt_login(string $username, string $password): bool
{
    $username = strtolower(trim($username));
    if ($username === '' || !isset(STAFF_ACCOUNTS[$username])) {
        return false;
    }
    $account = STAFF_ACCOUNTS[$username];
    $stored = $account['password'];
    // Check hashed password (also allow plain text for old demos)
    $ok = password_verify($password, $stored) || ($stored === $password);
    if (!$ok) {
        return false;
    }
    // Save user in session
    $_SESSION['staff'] = [
        'username' => $username,
        'role'     => $account['role'],
        'label'    => $account['label'],
    ];
    csrf_token(true); // new CSRF token on login
    return true;
}

function staff_logout(): void
{
    unset($_SESSION['staff']);
    unset($_SESSION['csrf_token']);
}

function csrf_token(bool $regenerate = false): string
{
    if ($regenerate || empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(?string $token = null): void
{
    if ($token === null) {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if ($token === '') {
            $body = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $token = (string) ($body['csrf'] ?? $body['csrf_token'] ?? '');
        }
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
        json_response(['ok' => false, 'error' => 'Invalid or missing CSRF token'], 403);
    }
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_staff_api(bool $managerOnly = false): array
{
    $user = current_staff();
    if (!$user) {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 401);
    }
    if ($managerOnly && ($user['role'] ?? '') !== 'manager') {
        json_response(['ok' => false, 'error' => 'Manager only'], 403);
    }
    return $user;
}
