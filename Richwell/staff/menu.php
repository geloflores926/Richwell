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
  <title>Menu – Staff Panel</title>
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
          <a href="sales.php" class="staff-tab" data-role="manager-only">Sales History</a>
          <a href="menu.php" class="staff-tab active" data-role="manager-only">Menu Management</a>
          <a href="display.php" class="staff-tab" target="_blank">Digital Screen</a>
        </nav>
      </div>
    </div>
    <div class="container">
      <div class="stats-row" id="stats-row"></div>
      <div id="tab-menu" class="staff-section active">
        <div class="staff-section-heading">
          <div>
            <h2>Menu Management</h2>
            <p class="section-subtitle">Add, edit, delete, and control product availability</p>
          </div>
          <button class="btn btn-primary" onclick="openProductModal()">Add Product</button>
        </div>
        <div class="menu-layout">
          <aside class="menu-filters menu-sidebar" id="staff-menu-filters">
            <p class="menu-sidebar-title">Categories</p>
            <button type="button" class="filter-btn active" data-filter="all" onclick="setStaffMenuFilter('all')">All</button>
            <button type="button" class="filter-btn" data-filter="meals" onclick="setStaffMenuFilter('meals')">Meals</button>
            <button type="button" class="filter-btn" data-filter="biscuits" onclick="setStaffMenuFilter('biscuits')">Biscuits</button>
            <button type="button" class="filter-btn" data-filter="drinks" onclick="setStaffMenuFilter('drinks')">Drinks</button>
            <button type="button" class="filter-btn" data-filter="chips" onclick="setStaffMenuFilter('chips')">Chips</button>
            <button type="button" class="filter-btn" data-filter="ice-cream" onclick="setStaffMenuFilter('ice-cream')">Ice Cream</button>
            <button type="button" class="filter-btn" data-filter="school-supply" onclick="setStaffMenuFilter('school-supply')">School Supply</button>
            <button type="button" class="filter-btn" data-filter="bread" onclick="setStaffMenuFilter('bread')">Bread</button>
            <button type="button" class="filter-btn filter-btn-deleted" data-filter="deleted" onclick="setStaffMenuFilter('deleted')">Deleted</button>
          </aside>
          <div id="menu-management-list" class="menu-management-list"></div>
        </div>
      </div>
    </div>
  </div>

  <div id="product-modal" class="product-modal" aria-hidden="true">
    <div class="product-modal-backdrop" onclick="closeProductModal()"></div>
    <div class="product-modal-card" role="dialog" aria-modal="true">
      <div class="product-modal-header">
        <h2 id="product-modal-title">Add Product</h2>
        <button type="button" class="modal-close" onclick="closeProductModal()" aria-label="Close">&times;</button>
      </div>
      <form id="product-form" onsubmit="saveProduct(event)">
        <input type="hidden" id="product-id">
        <div class="form-group">
          <label for="product-name">Product Name</label>
          <input id="product-name" type="text" maxlength="60" required placeholder="e.g. Chicken Burger">
        </div>
        <div class="form-group">
          <label for="product-category">Category</label>
          <select id="product-category" required><option value="">Select a category</option></select>
        </div>
        <div class="form-group">
          <label for="product-price">Price (₱)</label>
          <input id="product-price" type="number" min="0.01" step="0.01" required placeholder="50.00">
        </div>
        <div class="form-group">
          <label for="product-image">Image URL (optional)</label>
          <input id="product-image" type="text" placeholder="images/1.jpg or https://...">
        </div>
        <label class="modal-checkbox">
          <input id="product-available" type="checkbox" checked>
          Product is available
        </label>
        <div class="product-modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeProductModal()">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Product</button>
        </div>
      </form>
    </div>
  </div>
  <script src="../js/script.js"></script>
  <script src="../js/staff.js"></script>
</body>
</html>
