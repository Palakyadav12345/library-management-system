<?php
/**
 * Shared helpers: session, escaping, flash messages, CSRF, auth guards.
 */

require_once __DIR__ . '/../config/db.php';

const LOAN_DAYS    = 14;  // days until a loan is due
const FINE_PER_DAY = 5;   // fine charged per overdue day
const CURRENCY     = '$';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** HTML-escape a value for output. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Redirect and stop execution. Accepts paths relative to the web root. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Queue a flash message. $type: 'success' | 'danger' | 'warning'. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return queued flash messages and clear them. */
function flash_take(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Get (creating if needed) the CSRF token for this session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for CSRF-protecting POST forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Abort the request unless the posted CSRF token is valid. */
function csrf_verify(): void
{
    $posted = $_POST['csrf_token'] ?? '';
    if (!is_string($posted) || !hash_equals(csrf_token(), $posted)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

/** Currently logged-in user array, or null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Require a logged-in session; otherwise send to the login page. */
function require_login(): void
{
    if (current_user() === null) {
        flash_set('warning', 'Please log in to continue.');
        redirect('/auth/login.php');
    }
}

/** Require an admin session; members are bounced back to their page. */
function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        flash_set('warning', 'That area is restricted to administrators.');
        redirect('/transactions/my.php');
    }
}

/** Format a fine amount for display. */
function money(float $amount): string
{
    return CURRENCY . number_format($amount, 2);
}
