<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_login(); $pdo = db();
$sql = "SELECT p.*,r.customer_id,c.full_name,r.reservation_id FROM payments p JOIN reservations r ON p.reservation_id=r.reservation_id JOIN customers c ON r.customer_id=c.customer_id"; $params = [];
if (!is_staff()) { $sql .= ' WHERE r.customer_id=?'; $params[] = current_customer_id(); }
$sql .= ' ORDER BY p.payment_date DESC'; $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
$page_title = 'Payments'; require 'includes/header.php'; ?>
<h1>Payments</h1><div class="table-wrap"><table><tr><th>Payment ID</th><th>Reservation</th><th>Customer</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th></tr>
<?php foreach ($rows as $p): ?><tr><td><?= e($p['payment_id']) ?></td><td>#<?= e($p['reservation_id']) ?></td><td><?= e($p['full_name']) ?></td><td><?= number_format($p['amount'], 2) ?></td><td><?= e($p['payment_method']) ?></td><td><?= e($p['payment_date']) ?></td><td><?= e($p['payment_status']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No payments found.</td></tr><?php endif; ?></table></div>
<?php require 'includes/footer.php'; ?>
