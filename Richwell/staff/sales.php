<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_staff(true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sales – Staff Panel</title>
  <link rel="icon" href="../images/richwell-shield.png" type="image/png">
  <link rel="apple-touch-icon" href="../images/richwell-shield.png">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
  <div id="staff-dashboard">
    <div class="staff-header">
      <div class="staff-header-inner">
        <div class="staff-header-brand">
          <img src="../images/richwell-shield.png" alt="Richwell Colleges" class="logo-img staff-logo-img">
          <h1>Richwell Colleges – Kitchen Panel</h1>
        </div>
        <nav class="staff-tabs">
          <a href="orders.php" class="staff-tab">Orders</a>
          <a href="inventory.php" class="staff-tab">Inventory</a>
          <a href="sales.php" class="staff-tab active" data-role="manager-only">Sales History</a>
          <a href="menu.php" class="staff-tab" data-role="manager-only">Menu Management</a>
          <a href="display.php" class="staff-tab" target="_blank">Digital Screen</a>
        </nav>
      </div>
    </div>
    <div class="container">
      <div class="stats-row" id="stats-row"></div>
      <div id="tab-sales" class="staff-section active">
        <h2 class="sales-title">Sales History</h2>
        <div class="table-scroll">
          <table class="sales-table">
            <thead>
              <tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Pickup</th><th>Date</th><th>Status</th></tr>
            </thead>
            <tbody id="sales-body"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <script src="../js/script.js"></script>
  <script src="../js/staff.js"></script>
</body>
</html>
