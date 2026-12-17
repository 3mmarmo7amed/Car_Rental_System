<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_login(); $pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['reservation_id'] ?? 0); $action = (string)($_POST['action'] ?? '');
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM reservations WHERE reservation_id=? FOR UPDATE'); $st->execute([$id]); $r = $st->fetch();
        if (!$r) throw new UserError('Reservation not found.');

        $owner = is_customer() && (int)$r['customer_id'] === current_customer_id();
        if (!is_staff() && !$owner) { $pdo->rollBack(); http_response_code(403); exit('Access denied'); }

        if ($action === 'cancel' && in_array($r['status'], ['pending', 'confirmed'], true) && (is_admin() || $owner)) {
            $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE reservation_id=?")->execute([$id]);
        } elseif ($action === 'confirm' && is_staff() && $r['status'] === 'pending') {
            $pdo->prepare("UPDATE reservations SET status='confirmed' WHERE reservation_id=?")->execute([$id]);
        } elseif ($action === 'pickup' && is_staff() && $r['status'] === 'confirmed') {
            if (date('Y-m-d', strtotime($r['start_date'])) > date('Y-m-d')) throw new UserError('This reservation cannot be picked up before its start date.');
            $pdo->prepare("UPDATE reservations SET status='picked_up',actual_pickup=NOW() WHERE reservation_id=?")->execute([$id]);
        } elseif ($action === 'return' && is_staff() && $r['status'] === 'picked_up') {
            $pdo->prepare("UPDATE reservations SET status='completed',actual_return=NOW() WHERE reservation_id=?")->execute([$id]);
            $pdo->prepare('UPDATE cars SET branch_id=? WHERE car_id=?')->execute([$r['return_branch_id'], $r['car_id']]);
        } else {
            throw new UserError('This action is not allowed for the current reservation status.');
        }
        $pdo->commit();
        flash('Reservation updated successfully.');
    } catch (UserError $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($e->getMessage(), 'error');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        flash('Could not update the reservation. Please try again.', 'error');
    }
    redirect('reservations.php');
}

$sql = "SELECT r.*,c.full_name,ca.brand,ca.model,ca.plate_id FROM reservations r JOIN customers c ON r.customer_id=c.customer_id JOIN cars ca ON r.car_id=ca.car_id";
$params = [];
if (!is_staff()) { $sql .= ' WHERE r.customer_id=?'; $params[] = current_customer_id(); }
$sql .= ' ORDER BY r.created_at DESC'; $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
$page_title = 'Reservations'; require 'includes/header.php';

function action_form(int $id, string $action, string $label, string $class = ''): string {
    return '<form class="inline-form" method="post">' . csrf_field()
        . '<input type="hidden" name="reservation_id" value="' . $id . '">'
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<button class="small ' . e($class) . '">' . e($label) . '</button></form>';
}
?>
<div class="section-head"><div><h1>Reservations</h1><p class="muted">Manage booking, pickup, return and cancellation.</p></div><?php if (is_customer()): ?><a class="btn" href="cars.php">Find a Car</a><?php endif; ?></div>
<div class="table-wrap"><table><tr><th>ID</th><th>Customer</th><th>Car</th><th>Period</th><th>Total</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($rows as $r): $rid = (int)$r['reservation_id']; $owner = is_customer() && (int)$r['customer_id'] === current_customer_id(); ?>
<tr><td>#<?= $rid ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['brand'] . ' ' . $r['model'] . ' (' . $r['plate_id'] . ')') ?></td><td><?= e($r['start_date']) ?><br><?= e($r['end_date']) ?></td><td><?= number_format($r['total_amount'], 2) ?></td><td><span class="badge"><?= e($r['status']) ?></span></td><td><div class="actions">
<?php if (is_staff()) {
    if ($r['status'] === 'pending') echo action_form($rid, 'confirm', 'Confirm');
    if ($r['status'] === 'confirmed') echo action_form($rid, 'pickup', 'Pick up');
    if ($r['status'] === 'picked_up') echo action_form($rid, 'return', 'Return');
}
if (($owner || is_admin()) && in_array($r['status'], ['pending', 'confirmed'], true)) echo action_form($rid, 'cancel', 'Cancel', 'danger');
if (is_staff() && $r['status'] !== 'cancelled'): ?><a class="btn small secondary" href="payment_form.php?reservation_id=<?= $rid ?>">Payment</a><?php endif; ?>
</div></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No reservations found.</td></tr><?php endif; ?></table></div>
<?php require 'includes/footer.php'; ?>
