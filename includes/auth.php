<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireAuth(?string $role = null): array
{
    $user = currentUser();
    if (!$user) {
        header('Location: /index.php');
        exit;
    }

    if ($role !== null && ($user['role'] ?? null) !== $role) {
        header('Location: /index.php');
        exit;
    }

    return $user;
}

function requirePageAuth(?string $role = null): void
{
    $user = currentUser();
    if (!$user) {
        header('Location: /index.php');
        exit;
    }

    if ($role !== null && ($user['role'] ?? null) !== $role) {
        header('Location: /index.php');
        exit;
    }
}