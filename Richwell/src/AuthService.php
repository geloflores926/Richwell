<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

class AuthService
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function attempt(string $username, string $password): bool
    {
        $username = strtolower(trim($username));
        if ($username === '' || !isset(STAFF_ACCOUNTS[$username])) {
            return false;
        }
        $account = STAFF_ACCOUNTS[$username];
        $stored  = $account['password'];
        $ok      = password_verify($password, $stored) || ($stored === $password);
        if (!$ok) {
            return false;
        }
        $_SESSION['staff'] = [
            'username' => $username,
            'role'     => $account['role'],
            'label'    => $account['label'],
        ];
        $this->csrfToken(true);
        return true;
    }

    public function logout(): void
    {
        unset($_SESSION['staff'], $_SESSION['csrf_token']);
    }

    public function current(): ?array
    {
        return $_SESSION['staff'] ?? null;
    }

    public function isLoggedIn(): bool
    {
        return $this->current() !== null;
    }

    public function isManager(): bool
    {
        $user = $this->current();
        return $user && ($user['role'] ?? '') === 'manager';
    }

    public function csrfToken(bool $regenerate = false): string
    {
        if ($regenerate || empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function requireCsrf(?string $token = null): void
    {
        if ($token === null) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if ($token === '') {
                $body  = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
                $token = (string) ($body['csrf'] ?? $body['csrf_token'] ?? '');
            }
        }
        $expected = $_SESSION['csrf_token'] ?? '';
        if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
            $this->jsonResponse(['ok' => false, 'error' => 'Invalid or missing CSRF token'], 403);
        }
    }

    public function requireStaff(bool $managerOnly = false): array
    {
        $user = $this->current();
        if (!$user) {
            $this->jsonResponse(['ok' => false, 'error' => 'Unauthorized'], 401);
        }
        if ($managerOnly && ($user['role'] ?? '') !== 'manager') {
            $this->jsonResponse(['ok' => false, 'error' => 'Manager only'], 403);
        }
        return $user;
    }

    public function jsonResponse(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
