<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Exception whose message is safe to show to the user. */
class UserError extends Exception {}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function logged_in(): bool {
    return isset($_SESSION['user']);
}
function require_login(): void {
    if (!logged_in()) {
        header('Location: login.php');
        exit;
    }
}
function is_admin(): bool {
    return logged_in() && ($_SESSION['user']['type'] ?? '') === 'employee' && ($_SESSION['user']['role'] ?? '') === 'admin';
}
/** Admin or staff employee (never a customer). */
function is_staff(): bool {
    return logged_in() && ($_SESSION['user']['type'] ?? '') === 'employee'
        && in_array($_SESSION['user']['role'] ?? '', ['admin', 'staff'], true);
}
function is_customer(): bool {
    return logged_in() && ($_SESSION['user']['type'] ?? '') === 'customer';
}
/** The id is only meaningful together with the type (employee ids and customer ids overlap). */
function current_customer_id(): ?int {
    return is_customer() ? (int)$_SESSION['user']['id'] : null;
}
function current_employee_id(): ?int {
    return is_staff() ? (int)$_SESSION['user']['id'] : null;
}
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied. Administrator permission required.');
    }
}
function require_staff(): void {
    require_login();
    if (!is_staff()) {
        http_response_code(403);
        exit('Access denied. Staff permission required.');
    }
}
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

// ---------- CSRF protection ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
/** Call at the top of every POST handler. */
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf'] ?? '';
        $known = $_SESSION['csrf'] ?? '';
        // An empty token must never match (hash_equals('', '') is true).
        if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
            http_response_code(419);
            exit('Invalid or expired form token. Go back, refresh the page and try again.');
        }
    }
}
