<?php
// Payments are recorded by staff only (customers pay at the branch; they can view their payments in payments.php).
require_once 'config.php'; require_once 'includes/functions.php'; require_staff(); $pdo = db();
$rid = (int)($_GET['reservation_id'] ?? $_POST['reservation_id'] ?? 0);
$methods = ['cash', 'card', 'online'];

function reservation_balance(PDO $pdo, int $rid, bool $lock = false): ?array {
    $st = $pdo->prepare('SELECT * FROM reservations WHERE reservation_id=?' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([$rid]); $r = $st->fetch();
    if (!$r) return null;
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE reservation_id=? AND payment_status='paid'");
    $st->execute([$rid]); $paid = (float)$st->fetchColumn();
    return ['r' => $r, 'paid' => $paid, 'remaining' => max(0, round((float)$r['total_amount'] - $paid, 2))];
}

$info = reservation_balance($pdo, $rid);
if (!$info) { http_response_code(404); exit('Reservation not found.'); }
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $pdo->beginTransaction();
        $info = reservation_balance($pdo, $rid, true);   // re-read under lock to avoid double payments
        if ($info['r']['status'] === 'cancelled') throw new UserError('Cannot record a payment for a cancelled reservation.');
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $method = (string)($_POST['payment_method'] ?? '');
        if (!in_array($method, $methods, true)) throw new UserError('Choose a valid payment method.');
        if ($amount <= 0 || $amount > $info['remaining']) throw new UserError('Enter an amount greater than zero and not more than the remaining balance.');
        $ins = $pdo->prepare("INSERT INTO payments(reservation_id,amount,payment_method,payment_status,received_by) VALUES(?,?,?,'paid',?)");
        $ins->execute([$rid, $amount, $method, current_employee_id()]);
        $pdo->commit();
        flash('Payment recorded.'); redirect('payments.php');
    } catch (UserError $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
        $info = reservation_balance($pdo, $rid);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        $error = 'Could not record the payment. Please try again.';
    }
}
$r = $info['r']; $paid = $info['paid']; $remaining = $info['remaining'];
$page_title = 'Record Payment'; require 'includes/header.php';
?>
<div class="card form-card"><h2>Payment for Reservation #<?= $rid ?></h2><p>Total: <?= number_format($r['total_amount'], 2) ?> | Paid: <?= number_format($paid, 2) ?> | Remaining: <?= number_format($remaining, 2) ?></p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if ($r['status'] === 'cancelled'): ?><p class="muted">This reservation is cancelled; payments are disabled.</p>
<?php elseif ($remaining <= 0): ?><p class="muted">This reservation is fully paid.</p>
<?php else: ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="reservation_id" value="<?= $rid ?>">
<div class="field"><label>Amount</label><input type="number" step=".01" min=".01" max="<?= number_format($remaining, 2, '.', '') ?>" name="amount" value="<?= number_format($remaining, 2, '.', '') ?>" required></div>
<div class="field"><label>Payment method</label><select name="payment_method"><?php foreach ($methods as $m): ?><option value="<?= $m ?>"><?= e(ucfirst($m)) ?></option><?php endforeach; ?></select></div><button>Record Payment</button></form>
<?php endif; ?></div>
<?php require 'includes/footer.php'; ?>
