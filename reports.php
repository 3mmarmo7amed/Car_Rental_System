<?php
// Reports are available to staff and admins.
require_once 'config.php'; require_once 'includes/functions.php'; require_staff(); $pdo = db();
$valid = ['reservations', 'cars', 'customer', 'payments'];
$report = in_array($_GET['report'] ?? '', $valid, true) ? $_GET['report'] : 'reservations';
$rows = []; $title = 'Reservations in Period';
$isDate = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $isDate($_GET['from'] ?? null) ? $_GET['from'] : date('Y-01-01');
$to = $isDate($_GET['to'] ?? null) ? $_GET['to'] : date('Y-m-d');
$day = $isDate($_GET['day'] ?? null) ? $_GET['day'] : date('Y-m-d');
$customers = $pdo->query('SELECT customer_id,full_name FROM customers ORDER BY full_name')->fetchAll();
// Default to the first customer so the dropdown and the report always agree.
$cid = (int)($_GET['customer_id'] ?? ($customers[0]['customer_id'] ?? 0));

if ($report === 'reservations') {
    $st = $pdo->prepare("SELECT r.reservation_id,r.start_date,r.end_date,r.actual_pickup,r.actual_return,r.status,r.daily_rate_at_booking,r.total_amount,
        c.customer_id,c.full_name AS customer_name,c.email AS customer_email,c.phone AS customer_phone,
        ca.car_id,ca.brand,ca.model,ca.car_year,ca.plate_id,ca.color,ca.fuel_type,ca.transmission,ca.seats,
        pb.branch_name AS pickup_branch,rb.branch_name AS return_branch
        FROM reservations r JOIN customers c ON r.customer_id=c.customer_id JOIN cars ca ON r.car_id=ca.car_id
        JOIN branches pb ON r.pickup_branch_id=pb.branch_id JOIN branches rb ON r.return_branch_id=rb.branch_id
        WHERE r.start_date>=? AND r.start_date<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY r.start_date");
    $st->execute([$from, $to]); $rows = $st->fetchAll(); $title = 'All Reservations Within Period';
} elseif ($report === 'cars') {
    $title = 'Car Status on ' . $day;
    $st = $pdo->prepare("SELECT ca.car_id,ca.brand,ca.model,ca.car_year,ca.plate_id,ca.color,b.branch_name,
        CASE WHEN ca.status='out_of_service' THEN 'Out of Service'
             WHEN EXISTS(SELECT 1 FROM reservations r WHERE r.car_id=ca.car_id AND r.status='picked_up' AND r.start_date<DATE_ADD(?,INTERVAL 1 DAY) AND COALESCE(r.actual_return,r.end_date)>?) THEN 'Rented'
             WHEN EXISTS(SELECT 1 FROM reservations r WHERE r.car_id=ca.car_id AND r.status IN ('confirmed','completed') AND r.start_date<DATE_ADD(?,INTERVAL 1 DAY) AND COALESCE(r.actual_return,r.end_date)>?) THEN 'Reserved'
             ELSE 'Available' END AS car_status
        FROM cars ca JOIN branches b ON ca.branch_id=b.branch_id ORDER BY b.branch_name,ca.brand");
    $st->execute([$day, $day, $day, $day]); $rows = $st->fetchAll();
} elseif ($report === 'customer') {
    $title = 'Reservations of Customer #' . $cid;
    $st = $pdo->prepare("SELECT c.customer_id,c.full_name,c.email,c.phone,r.reservation_id,r.start_date,r.end_date,r.status,r.total_amount,ca.brand,ca.model,ca.car_year,ca.plate_id FROM customers c JOIN reservations r ON c.customer_id=r.customer_id JOIN cars ca ON r.car_id=ca.car_id WHERE c.customer_id=? ORDER BY r.start_date DESC");
    $st->execute([$cid]); $rows = $st->fetchAll();
} else {
    $title = 'Daily Payments Within Period';
    $st = $pdo->prepare("SELECT DATE(payment_date) payment_day,SUM(amount) total_daily_payments,COUNT(*) number_of_payments FROM payments WHERE payment_status='paid' AND payment_date>=? AND payment_date<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY DATE(payment_date) ORDER BY payment_day");
    $st->execute([$from, $to]); $rows = $st->fetchAll();
}
$page_title = 'Reports'; require 'includes/header.php'; ?>
<h1>Reports</h1>
<div class="card"><form method="get" class="form-grid">
<div class="field"><label>Report type</label><select name="report" onchange="this.form.submit()">
<option value="reservations" <?= $report === 'reservations' ? 'selected' : '' ?>>Reservations in period</option>
<option value="cars" <?= $report === 'cars' ? 'selected' : '' ?>>Car status on a day</option>
<option value="customer" <?= $report === 'customer' ? 'selected' : '' ?>>Customer reservations</option>
<option value="payments" <?= $report === 'payments' ? 'selected' : '' ?>>Daily payments</option>
</select></div>
<?php if (in_array($report, ['reservations', 'payments'], true)): ?><div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div><div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div><?php endif; ?>
<?php if ($report === 'cars'): ?><div class="field"><label>Selected day</label><input type="date" name="day" value="<?= e($day) ?>"></div><?php endif; ?>
<?php if ($report === 'customer'): ?><div class="field"><label>Customer</label><select name="customer_id"><?php foreach ($customers as $c): ?><option value="<?= (int)$c['customer_id'] ?>" <?= $cid === (int)$c['customer_id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="field" style="justify-content:end"><button>Generate Report</button></div></form></div>
<h2><?= e($title) ?></h2><div class="table-wrap"><table>
<?php if ($rows): ?><tr><?php foreach (array_keys($rows[0]) as $k): ?><th><?= e(ucwords(str_replace('_', ' ', $k))) ?></th><?php endforeach; ?></tr>
<?php foreach ($rows as $row): ?><tr><?php foreach ($row as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php else: ?><tr><td class="empty">No records for the selected criteria.</td></tr><?php endif; ?>
</table></div>
<?php require 'includes/footer.php'; ?>
