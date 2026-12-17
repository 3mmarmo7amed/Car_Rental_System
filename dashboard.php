<?php
require_once 'config.php'; require_once 'includes/functions.php'; require_login();
$pdo = db();

if (is_staff()) {
    // Company-wide overview (staff / admin only)
    $cards = [
        'Total Cars'   => $pdo->query('SELECT COUNT(*) FROM cars')->fetchColumn(),
        'Customers'    => $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        'Reservations' => $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn(),
        'Paid Amount'  => number_format((float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='paid'")->fetchColumn(), 2),
    ];
} else {
    // Customers only see their own numbers
    $cid = current_customer_id();
    $st = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id=?");
    $st->execute([$cid]);
    $mine = $st->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id=? AND status IN ('pending','confirmed','picked_up')");
    $st->execute([$cid]);
    $open = $st->fetchColumn();
    $st = $pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN reservations r ON p.reservation_id=r.reservation_id WHERE r.customer_id=? AND p.payment_status='paid'");
    $st->execute([$cid]);
    $cards = [
        'Available Cars'      => $pdo->query("SELECT COUNT(*) FROM cars WHERE status='active'")->fetchColumn(),
        'My Reservations'     => $mine,
        'Active Reservations' => $open,
        'My Paid Amount'      => number_format((float)$st->fetchColumn(), 2),
    ];
}
$page_title = 'Dashboard'; require 'includes/header.php';
?>
<div class="section-head"><div><h1>Dashboard</h1><p class="muted">Overview of the car rental system.</p></div></div>
<div class="grid">
<?php foreach ($cards as $label => $value): ?>
<div class="card"><div class="muted"><?= e($label) ?></div><div class="stat"><?= e($value) ?></div></div>
<?php endforeach; ?>
</div>
<div class="card" style="margin-top:18px"><h3>Quick actions</h3>
<div class="actions"><a class="btn" href="cars.php">Browse Cars</a><a class="btn" href="reservations.php">Reservations</a><a class="btn" href="payments.php">Payments</a>
<?php if (is_staff()): ?><a class="btn" href="reports.php">Reports</a><?php endif; ?><?php if (is_admin()): ?><a class="btn secondary" href="car_form.php">Add Car</a><?php endif; ?></div></div>
<?php require 'includes/footer.php'; ?>
