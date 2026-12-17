<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_admin(); $pdo = db(); $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'toggle') {
            $eid = (int)($_POST['employee_id'] ?? 0);
            if ($eid === current_employee_id()) throw new UserError('You cannot deactivate your own account.');
            $pdo->prepare('UPDATE employees SET is_active = 1 - is_active WHERE employee_id=?')->execute([$eid]);
            flash('Employee status updated.'); redirect('employees.php');
        }

        $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? ''); $role = $_POST['role'] ?? '';
        $branchId = (int)($_POST['branch_id'] ?? 0) ?: null;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new UserError('Enter a valid name and email.');
        if (strlen($password) < 6) throw new UserError('Password must be at least 6 characters.');
        if (!in_array($role, ['staff', 'admin'], true)) throw new UserError('Invalid role.');

        $dup = $pdo->prepare('SELECT 1 FROM employees WHERE email=? UNION SELECT 1 FROM customers WHERE email=?');
        $dup->execute([$email, $email]);
        if ($dup->fetchColumn()) throw new UserError('This email already exists.');

        // Column is `password`, the same one login.php reads.
        $st = $pdo->prepare('INSERT INTO employees(branch_id,full_name,email,password,role) VALUES(?,?,?,?,?)');
        $st->execute([$branchId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        flash('Employee account created.'); redirect('employees.php');
    } catch (UserError $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = ($e->getCode() === '23000') ? 'Could not create employee. Check the email and branch.' : 'Could not save because of a database error.';
    }
}
$branches = $pdo->query('SELECT * FROM branches ORDER BY branch_name')->fetchAll();
$rows = $pdo->query('SELECT e.*,b.branch_name FROM employees e LEFT JOIN branches b ON e.branch_id=b.branch_id ORDER BY e.employee_id')->fetchAll();
$page_title = 'Employees'; require 'includes/header.php'; ?>
<h1>Employees</h1><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="card"><h3>Create Employee</h3><form method="post" class="form-grid"><?= csrf_field() ?>
<div class="field"><label>Name</label><input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>"></div><div class="field"><label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div><div class="field"><label>Password</label><input type="password" name="password" minlength="6" required autocomplete="new-password"></div><div class="field"><label>Role</label><select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select></div><div class="field"><label>Branch</label><select name="branch_id"><option value="">No branch</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['branch_id'] ?>"><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div><div class="field"><button>Create Employee</button></div></form></div>
<div class="table-wrap"><table><tr><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>Active</th><th>Action</th></tr><?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['role']) ?></td><td><?= e($r['branch_name']) ?></td><td><?= $r['is_active'] ? 'Yes' : 'No' ?></td><td><?php if ((int)$r['employee_id'] !== current_employee_id()): ?><form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="employee_id" value="<?= (int)$r['employee_id'] ?>"><button class="small <?= $r['is_active'] ? 'danger' : '' ?>"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></table></div>
<?php require 'includes/footer.php'; ?>
