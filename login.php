<?php
require_once 'config.php';
require_once 'includes/functions.php';

if (logged_in()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    // First: employees (staff / admin). Inactive employees cannot log in.
    $st = db()->prepare("
        SELECT employee_id AS id, full_name AS name, email,
               password AS password_hash, role, 'employee' AS type, is_active
        FROM employees
        WHERE email = :email
    ");
    $st->execute(['email' => $email]);
    $user = $st->fetch();

    // Otherwise: customers
    if (!$user) {
        $st = db()->prepare("
            SELECT customer_id AS id, full_name AS name, email,
                   password AS password_hash, 'customer' AS role, 'customer' AS type, 1 AS is_active
            FROM customers
            WHERE email = :email
        ");
        $st->execute(['email' => $email]);
        $user = $st->fetch();
    }

    if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
        unset($user['password_hash'], $user['is_active']);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        redirect('dashboard.php');
    }
    $error = 'Invalid email or password.';
}

$page_title = 'Login';
require 'includes/header.php';
?>

<div class="card form-card">
    <h2>Sign In</h2>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit">Login</button>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
