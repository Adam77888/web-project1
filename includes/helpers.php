<?php
declare(strict_types=1);

function jsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function methodGuard(array $allowed): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowed, true)) {
        jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
}

function getIntParam(array $data, string $key): ?int
{
    if (!isset($data[$key])) {
        return null;
    }

    $value = filter_var($data[$key], FILTER_VALIDATE_INT);
    return ($value === false) ? null : (int)$value;
}