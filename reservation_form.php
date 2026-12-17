<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_login();
if (!is_customer()) { flash('Only customers can create reservations.', 'error'); redirect('cars.php'); }

$pdo = db(); $car_id = (int)($_GET['car_id'] ?? $_POST['car_id'] ?? 0);
$st = $pdo->prepare("SELECT c.*,b.branch_name FROM cars c JOIN branches b ON c.branch_id=b.branch_id WHERE c.car_id=? AND c.status='active'");
$st->execute([$car_id]); $car = $st->fetch();
if (!$car) { http_response_code(404); exit('Car is unavailable or does not exist.'); }
$branches = $pdo->query('SELECT * FROM branches ORDER BY branch_name')->fetchAll(); $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $startTs = strtotime(str_replace('T', ' ', (string)($_POST['start_date'] ?? '')));
        $endTs = strtotime(str_replace('T', ' ', (string)($_POST['end_date'] ?? '')));
        if ($startTs === false || $endTs === false) throw new UserError('Enter valid pickup and return dates.');
        if ($endTs <= $startTs || $startTs < time()) throw new UserError('Please choose a valid future rental period.');
        $start = date('Y-m-d H:i:s', $startTs); $end = date('Y-m-d H:i:s', $endTs);

        // The car is always picked up from the branch it is currently in.
        $pickupBranch = (int)$car['branch_id'];
        $returnBranch = (int)($_POST['return_branch_id'] ?? 0);
        if (!in_array($returnBranch, array_map('intval', array_column($branches, 'branch_id')), true)) throw new UserError('Choose a valid return branch.');

        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT car_id,status,daily_rate FROM cars WHERE car_id=? FOR UPDATE'); $lock->execute([$car_id]); $locked = $lock->fetch();
        if (!$locked || $locked['status'] !== 'active') throw new UserError('Car is not active.');

        $check = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE car_id=? AND status IN ('pending','confirmed','picked_up') AND start_date < ? AND end_date > ?");
        $check->execute([$car_id, $end, $start]);
        if ($check->fetchColumn() > 0) throw new UserError('This car is already reserved during the selected period.');

        $days = max(1, (int)ceil(($endTs - $startTs) / 86400));
        $total = $days * (float)$locked['daily_rate'];
        $ins = $pdo->prepare("INSERT INTO reservations(customer_id,car_id,pickup_branch_id,return_branch_id,start_date,end_date,daily_rate_at_booking,total_amount,status) VALUES(?,?,?,?,?,?,?,?,'pending')");
        $ins->execute([current_customer_id(), $car_id, $pickupBranch, $returnBranch, $start, $end, $locked['daily_rate'], $total]);
        $pdo->commit();
        flash('Reservation request created. Waiting for staff confirmation.'); redirect('reservations.php');
    } catch (UserError $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        $error = 'Could not create the reservation. Please try again.';
    }
}
$page_title = 'Reserve Car'; require 'includes/header.php';
$selReturn = (int)($_POST['return_branch_id'] ?? $car['branch_id']);
?>
<div class="card form-card"><h2>Reserve <?= e($car['brand'] . ' ' . $car['model']) ?></h2><p class="muted">Daily rate: <?= number_format($car['daily_rate'], 2) ?> | Pickup branch: <?= e($car['branch_name']) ?></p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="car_id" value="<?= $car_id ?>">
<div class="field"><label>Pickup date and time</label><input type="datetime-local" name="start_date" required value="<?= e($_POST['start_date'] ?? '') ?>"></div>
<div class="field"><label>Return date and time</label><input type="datetime-local" name="end_date" required value="<?= e($_POST['end_date'] ?? '') ?>"></div>
<div class="field"><label>Return branch</label><select name="return_branch_id"><?php foreach ($branches as $b): ?><option value="<?= (int)$b['branch_id'] ?>" <?= (int)$b['branch_id'] === $selReturn ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
<button>Submit Reservation</button></form></div>
<?php require 'includes/footer.php'; ?>
