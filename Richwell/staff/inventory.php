<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_staff();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory – Staff Panel</title>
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
          <a href="inventory.php" class="staff-tab active">Inventory</a>
          <a href="sales.php" class="staff-tab" data-role="manager-only">Sales History</a>
          <a href="menu.php" class="staff-tab" data-role="manager-only">Menu Management</a>
          <a href="display.php" class="staff-tab" target="_blank">Digital Screen</a>
        </nav>
      </div>
    </div>
    <div class="container">
      <div class="stats-row" id="stats-row"></div>
      <div id="tab-inventory" class="staff-section active">
        <div class="staff-section-heading">
          <div>
            <h2>Inventory</h2>
            <p id="inventory-alert" class="inventory-alert"></p>
          </div>
          <button class="btn btn-sm btn-primary" onclick="saveInventory()">Save Changes</button>
        </div>
        <div class="menu-layout">
          <aside class="menu-filters menu-sidebar" id="inventory-category-filters">
            <p class="menu-sidebar-title">Categories</p>
            <button type="button" class="filter-btn active" data-filter="all" onclick="setInventoryCategory('all')">All</button>
            <button type="button" class="filter-btn" data-filter="meals" onclick="setInventoryCategory('meals')">Meals</button>
            <button type="button" class="filter-btn" data-filter="biscuits" onclick="setInventoryCategory('biscuits')">Biscuits</button>
            <button type="button" class="filter-btn" data-filter="drinks" onclick="setInventoryCategory('drinks')">Drinks</button>
            <button type="button" class="filter-btn" data-filter="chips" onclick="setInventoryCategory('chips')">Chips</button>
            <button type="button" class="filter-btn" data-filter="ice-cream" onclick="setInventoryCategory('ice-cream')">Ice Cream</button>
            <button type="button" class="filter-btn" data-filter="school-supply" onclick="setInventoryCategory('school-supply')">School Supply</button>
            <button type="button" class="filter-btn" data-filter="bread" onclick="setInventoryCategory('bread')">Bread</button>
          </aside>
          <div class="table-scroll">
            <table class="inventory-table">
              <thead>
                <tr><th>Item</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th></tr>
              </thead>
              <tbody id="inventory-body"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="../js/script.js"></script>
  <script src="../js/staff.js"></script>
</body>
</html>
