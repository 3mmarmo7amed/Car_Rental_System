<?php require_once __DIR__ . '/../config.php'; require_once __DIR__ . '/functions.php'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Car Rental System') ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= logged_in() ? 'dashboard.php' : 'index.php' ?>">🚘 Car Rental</a>
  <nav>
  <?php if (logged_in()): ?>
    <a href="dashboard.php">Dashboard</a>
    <a href="cars.php">Cars</a>
    <a href="reservations.php">Reservations</a>
    <a href="payments.php">Payments</a>
    <?php if (is_staff()): ?><a href="reports.php">Reports</a><?php endif; ?><?php if (is_admin()): ?><a href="branches.php">Branches</a><a href="employees.php">Employees</a><?php endif; ?>
    <span class="nav-user"><?= e($_SESSION['user']['name']) ?></span>
    <a href="logout.php">Logout</a>
  <?php else: ?>
    <a href="login.php">Login</a><a href="register.php">Register</a>
  <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if (!empty($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="alert <?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>
