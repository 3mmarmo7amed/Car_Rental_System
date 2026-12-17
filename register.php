<?php
require_once 'config.php';
require_once 'includes/functions.php';

if (logged_in()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || strlen($password) < 6) {
        $error = 'Enter a valid name, email, phone and password (at least 6 characters).';
    } else {
        try {
            // The same email must not exist as an employee (login looks at employees first).
            $chk = db()->prepare('SELECT 1 FROM employees WHERE email = ?');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                throw new UserError('This email is already registered.');
            }

            $st = db()->prepare("INSERT INTO customers (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
            $st->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);

            flash('Account created successfully. Please log in.');
            redirect('login.php');
        } catch (UserError $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $error = 'This email is already registered.';
            } else {
                error_log($ex->getMessage());
                $error = 'Could not create account. Please check the database structure.';
            }
        }
    }
}

$page_title = 'Register';
require 'includes/header.php';
?>

<div class="card form-card">
    <h2>Create Customer Account</h2>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label>Full name</label>
            <input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Phone</label>
            <input name="phone" required value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Password</label>
            <input type="password" name="password" minlength="6" required autocomplete="new-password">
        </div>
        <button type="submit">Create Account</button>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
