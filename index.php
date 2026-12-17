<?php
require_once 'includes/functions.php';
if (logged_in()) redirect('dashboard.php');
$page_title='Car Rental System';
require 'includes/header.php';
?>
<section class="hero">
<h1>Find your next ride.</h1>
<p>A simple car rental management system for customers and rental company staff. Search cars, make reservations, manage payments and view reports.</p>
<a class="btn" href="register.php">Create Customer Account</a>
<a class="btn secondary" href="login.php">Sign In</a>
</section>
<div class="grid">
<div class="card"><h3>🚗 Cars</h3><p class="muted">Browse cars by specifications and branch.</p></div>
<div class="card"><h3>📅 Reservations</h3><p class="muted">Reserve, pick up and return vehicles.</p></div>
<div class="card"><h3>💳 Payments</h3><p class="muted">Record payments and track balances.</p></div>
<div class="card"><h3>📊 Reports</h3><p class="muted">Generate the four required project reports.</p></div>
</div>
<?php require 'includes/footer.php'; ?>
