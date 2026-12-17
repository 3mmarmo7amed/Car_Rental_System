<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_admin(); $pdo = db(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $name = trim($_POST['branch_name'] ?? ''); $city = trim($_POST['city'] ?? ''); $address = trim($_POST['address'] ?? '');
        if ($name === '' || $city === '' || $address === '') throw new UserError('Branch name, city and address are required.');
        $st = $pdo->prepare('INSERT INTO branches(branch_name,city,address,phone) VALUES(?,?,?,?)');
        $st->execute([$name, $city, $address, trim($_POST['phone'] ?? '')]);
        flash('Branch added.'); redirect('branches.php');
    } catch (UserError $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        error_log($e->getMessage()); $error = 'Could not add branch.';
    }
}
$rows = $pdo->query('SELECT b.*,COUNT(c.car_id) car_count FROM branches b LEFT JOIN cars c ON b.branch_id=c.branch_id GROUP BY b.branch_id ORDER BY b.branch_id')->fetchAll();
$page_title = 'Branches'; require 'includes/header.php'; ?>
<h1>Branches</h1><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="card"><h3>Add Branch</h3><form method="post" class="form-grid"><?= csrf_field() ?>
<div class="field"><label>Branch name</label><input name="branch_name" required value="<?= e($_POST['branch_name'] ?? '') ?>"></div><div class="field"><label>City</label><input name="city" required value="<?= e($_POST['city'] ?? '') ?>"></div><div class="field"><label>Address</label><input name="address" required value="<?= e($_POST['address'] ?? '') ?>"></div><div class="field"><label>Phone</label><input name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></div><div class="field"><button>Add Branch</button></div></form></div>
<div class="table-wrap"><table><tr><th>Name</th><th>City</th><th>Address</th><th>Phone</th><th>Cars</th></tr><?php foreach ($rows as $r): ?><tr><td><?= e($r['branch_name']) ?></td><td><?= e($r['city']) ?></td><td><?= e($r['address']) ?></td><td><?= e($r['phone']) ?></td><td><?= (int)$r['car_count'] ?></td></tr><?php endforeach; ?></table></div>
<?php require 'includes/footer.php'; ?>
