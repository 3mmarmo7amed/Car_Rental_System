<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_admin();
$pdo = db(); $id = (int)($_GET['id'] ?? 0); $car = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM cars WHERE car_id=?'); $st->execute([$id]); $car = $st->fetch();
    if (!$car) { http_response_code(404); exit('Car not found'); }
}
$branches = $pdo->query('SELECT * FROM branches ORDER BY branch_name')->fetchAll(); $error = '';
$fuels = ['petrol', 'diesel', 'hybrid', 'electric'];
$transmissions = ['automatic', 'manual'];
$statuses = ['active', 'out_of_service'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $branchId = (int)($_POST['branch_id'] ?? 0);
        $brand = trim($_POST['brand'] ?? ''); $model = trim($_POST['model'] ?? '');
        $year = (int)($_POST['car_year'] ?? 0); $plate = trim($_POST['plate_id'] ?? '');
        $color = trim($_POST['color'] ?? ''); $fuel = $_POST['fuel_type'] ?? ''; $trans = $_POST['transmission'] ?? '';
        $seats = (int)($_POST['seats'] ?? 0); $rate = (float)($_POST['daily_rate'] ?? 0);
        $status = $_POST['status'] ?? ''; $desc = trim($_POST['description'] ?? '');

        if (!in_array($branchId, array_map('intval', array_column($branches, 'branch_id')), true)) throw new UserError('Choose a valid branch.');
        if ($brand === '' || $model === '' || $plate === '') throw new UserError('Brand, model and plate are required.');
        if ($year < 1990 || $year > 2155) throw new UserError('Enter a valid year.');
        if (!in_array($fuel, $fuels, true) || !in_array($trans, $transmissions, true) || !in_array($status, $statuses, true)) throw new UserError('Invalid fuel, transmission or status value.');
        if ($seats < 1 || $rate <= 0) throw new UserError('Seats must be at least 1 and the daily rate greater than zero.');

        $data = [$branchId, $brand, $model, $year, $plate, $color, $fuel, $trans, $seats, $rate, $status, $desc];
        if ($id) {
            $data[] = $id;
            $st = $pdo->prepare('UPDATE cars SET branch_id=?,brand=?,model=?,car_year=?,plate_id=?,color=?,fuel_type=?,transmission=?,seats=?,daily_rate=?,status=?,description=? WHERE car_id=?');
        } else {
            $st = $pdo->prepare('INSERT INTO cars(branch_id,brand,model,car_year,plate_id,color,fuel_type,transmission,seats,daily_rate,status,description) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
        }
        $st->execute($data); flash('Car saved successfully.'); redirect('cars.php');
    } catch (UserError $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') { $error = 'Could not save car. The plate number must be unique.'; }
        else { error_log($e->getMessage()); $error = 'Could not save car because of a database error.'; }
    }
}
$v = function ($k, $d = '') use ($car) { return e($_POST[$k] ?? ($car[$k] ?? $d)); };
$cur = function ($k, $d) use ($car) { return (string)($_POST[$k] ?? ($car[$k] ?? $d)); };
$page_title = $id ? 'Edit Car' : 'Add Car'; require 'includes/header.php';
?>
<div class="card form-card"><h2><?= $id ? 'Edit' : 'Add' ?> Car</h2><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="form-grid">
<div class="field"><label>Branch</label><select name="branch_id" required><?php $selB = (int)($_POST['branch_id'] ?? ($car['branch_id'] ?? 0)); foreach ($branches as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= $selB === (int)$b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Brand</label><input name="brand" required value="<?= $v('brand') ?>"></div>
<div class="field"><label>Model</label><input name="model" required value="<?= $v('model') ?>"></div>
<div class="field"><label>Year</label><input type="number" name="car_year" min="1990" max="2155" required value="<?= $v('car_year', 2024) ?>"></div>
<div class="field"><label>Plate ID</label><input name="plate_id" required value="<?= $v('plate_id') ?>"></div>
<div class="field"><label>Color</label><input name="color" value="<?= $v('color') ?>"></div>
<div class="field"><label>Fuel</label><select name="fuel_type"><?php foreach ($fuels as $x): ?><option value="<?= $x ?>" <?= $cur('fuel_type', 'petrol') === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Transmission</label><select name="transmission"><?php foreach ($transmissions as $x): ?><option value="<?= $x ?>" <?= $cur('transmission', 'automatic') === $x ? 'selected' : '' ?>><?= e(ucfirst($x)) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Seats</label><input type="number" min="1" name="seats" value="<?= $v('seats', 5) ?>" required></div>
<div class="field"><label>Daily rate</label><input type="number" step=".01" min=".01" name="daily_rate" value="<?= $v('daily_rate', 1000) ?>" required></div>
<div class="field"><label>Status</label><select name="status"><option value="active" <?= $cur('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="out_of_service" <?= $cur('status', 'active') === 'out_of_service' ? 'selected' : '' ?>>Out of service</option></select></div>
<div class="field full"><label>Description</label><textarea name="description"><?= $v('description') ?></textarea></div>
</div><button>Save Car</button> <a class="btn secondary" href="cars.php">Cancel</a></form></div>
<?php require 'includes/footer.php'; ?>
