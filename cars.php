<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_login();
$pdo = db(); $where = ["c.status='active'"]; $params = [];

$fuels = ['petrol', 'diesel', 'hybrid', 'electric'];
$transmissions = ['automatic', 'manual'];
$brand = trim((string)($_GET['brand'] ?? ''));
$fuel = (string)($_GET['fuel_type'] ?? '');
$trans = (string)($_GET['transmission'] ?? '');
$seats = (int)($_GET['seats'] ?? 0);
$branch = (int)($_GET['branch_id'] ?? 0);
$model = trim((string)($_GET['model'] ?? ''));
$color = trim((string)($_GET['color'] ?? ''));
$yearFrom = (int)($_GET['year_from'] ?? 0);
$maxRate = (float)($_GET['max_rate'] ?? 0);
$availFrom = trim((string)($_GET['avail_from'] ?? ''));
$availTo = trim((string)($_GET['avail_to'] ?? ''));

if ($brand !== '') { $where[] = 'c.brand LIKE ?'; $params[] = '%' . addcslashes($brand, '%_\\') . '%'; }
if (in_array($fuel, $fuels, true)) { $where[] = 'c.fuel_type=?'; $params[] = $fuel; }
if (in_array($trans, $transmissions, true)) { $where[] = 'c.transmission=?'; $params[] = $trans; }
if ($seats > 0) { $where[] = 'c.seats>=?'; $params[] = $seats; }
if ($branch > 0) { $where[] = 'c.branch_id=?'; $params[] = $branch; }

if ($model !== '') { $where[] = 'c.model LIKE ?'; $params[] = '%' . addcslashes($model, '%_\\') . '%'; }
if ($color !== '') { $where[] = 'c.color LIKE ?'; $params[] = '%' . addcslashes($color, '%_\\') . '%'; }
if ($yearFrom > 0) { $where[] = 'c.car_year>=?'; $params[] = $yearFrom; }
if ($maxRate > 0) { $where[] = 'c.daily_rate<=?'; $params[] = $maxRate; }
// "Available" search: exclude cars that already have a booking overlapping the wanted period.
$fromTs = $availFrom !== '' ? strtotime($availFrom) : false; $toTs = $availTo !== '' ? strtotime($availTo) : false;
if ($fromTs !== false && $toTs !== false && $toTs > $fromTs) {
    $where[] = "NOT EXISTS (SELECT 1 FROM reservations r WHERE r.car_id=c.car_id AND r.status IN ('pending','confirmed','picked_up') AND r.start_date < ? AND r.end_date > ?)";
    $params[] = date('Y-m-d H:i:s', $toTs); $params[] = date('Y-m-d H:i:s', $fromTs);
}
$sql = 'SELECT c.*,b.branch_name FROM cars c JOIN branches b ON c.branch_id=b.branch_id WHERE ' . implode(' AND ', $where) . ' ORDER BY c.car_id DESC';
$st = $pdo->prepare($sql); $st->execute($params); $cars = $st->fetchAll();
$branches = $pdo->query('SELECT * FROM branches ORDER BY branch_name')->fetchAll();
$page_title = 'Cars'; require 'includes/header.php';
?>
<div class="section-head"><div><h1>Cars</h1><p class="muted">Search cars by specifications.</p></div><?php if (is_admin()): ?><a class="btn" href="car_form.php">+ Add Car</a><?php endif; ?></div>
<div class="card"><form method="get" class="form-grid">
<div class="field"><label>Brand</label><input name="brand" value="<?= e($brand) ?>" placeholder="Toyota"></div>
<div class="field"><label>Fuel</label><select name="fuel_type"><option value="">Any</option><?php foreach ($fuels as $v): ?><option <?= $fuel === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Transmission</label><select name="transmission"><option value="">Any</option><?php foreach ($transmissions as $v): ?><option <?= $trans === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Minimum seats</label><input type="number" name="seats" min="1" value="<?= $seats > 0 ? e($seats) : '' ?>"></div>
<div class="field"><label>Branch</label><select name="branch_id"><option value="">All branches</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= $branch === (int)$b['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Model</label><input name="model" value="<?= e($model) ?>"></div>
<div class="field"><label>Color</label><input name="color" value="<?= e($color) ?>"></div>
<div class="field"><label>Year from</label><input type="number" name="year_from" min="1990" value="<?= $yearFrom > 0 ? e($yearFrom) : '' ?>"></div>
<div class="field"><label>Max daily rate</label><input type="number" name="max_rate" min="0" step="1" value="<?= $maxRate > 0 ? e($maxRate) : '' ?>"></div>
<div class="field"><label>Available from</label><input type="datetime-local" name="avail_from" value="<?= e($availFrom) ?>"></div>
<div class="field"><label>Available until</label><input type="datetime-local" name="avail_to" value="<?= e($availTo) ?>"></div>
<div class="field" style="justify-content:end"><button>Search</button></div>
</form></div>
<div class="table-wrap"><table><tr><th>Car</th><th>Year</th><th>Plate</th><th>Branch</th><th>Specs</th><th>Daily Rate</th><th>Action</th></tr>
<?php foreach ($cars as $c): ?><tr><td><?= e($c['brand'] . ' ' . $c['model']) ?></td><td><?= e($c['car_year']) ?></td><td><?= e($c['plate_id']) ?></td><td><?= e($c['branch_name']) ?></td><td><?= e($c['fuel_type'] . ' / ' . $c['transmission'] . ' / ' . $c['seats'] . ' seats') ?></td><td><?= number_format($c['daily_rate'], 2) ?></td><td>
<?php if (is_customer()): ?><a class="btn small" href="reservation_form.php?car_id=<?= (int)$c['car_id'] ?>">Reserve</a><?php endif; ?>
<?php if (is_admin()): ?> <a class="btn small secondary" href="car_form.php?id=<?= (int)$c['car_id'] ?>">Edit</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$cars): ?><tr><td colspan="7" class="empty">No cars match your search.</td></tr><?php endif; ?></table></div>
<?php require 'includes/footer.php'; ?>
