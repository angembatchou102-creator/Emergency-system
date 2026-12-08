<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireAuth(): void
{
    if (!currentUser()) {
        header('Location: login.php');
        exit;
    }
}

function requireRole(array $allowedRoles): void
{
    requireAuth();

    $role = currentUser()['role'] ?? null;
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        header('Location: login.php?error=unauthorized');
        exit;
    }
}

function redirectToDashboard(?array $user = null): void
{
    $user = $user ?? currentUser();
    if (!$user) {
        header('Location: login.php');
        return;
    }

    $routes = [
        'Receptionist' => 'intake.php',
        'Triage Nurse' => 'triage.php',
        'Emergency Doctor' => 'doctor_dashboard.php',
        'System Administrator' => 'admin_users.php',
    ];

    $target = $routes[$user['role']] ?? 'login.php';
    header('Location: ' . $target);
    exit;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        echo 'Invalid CSRF token.';
        exit;
    }
}
