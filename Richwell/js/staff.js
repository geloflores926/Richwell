

function apiBase() {
  // staff pages → ../api/
  return (typeof pathTo === "function" ? pathTo("api/") : "../api/");
}

async function apiGet(path) {
  const res = await fetch(apiBase() + path, { credentials: "same-origin" });
  return res.json();
}

let _csrfToken = null;

async function apiPost(path, body = {}) {
  const payload = { ...body };
  if (_csrfToken) payload.csrf = _csrfToken;
  const headers = { "Content-Type": "application/json" };
  if (_csrfToken) headers["X-CSRF-Token"] = _csrfToken;
  const res = await fetch(apiBase() + path, {
    method: "POST",
    credentials: "same-origin",
    headers,
    body: JSON.stringify(payload)
  });
  return res.json();
}

let _staffUserCache = null;

function getStaffUser() {
  return _staffUserCache;
}

async function loadStaffUser() {
  try {
    const data = await apiGet("me.php");
    if (data && data.ok && data.user) {
      _staffUserCache = data.user;
      if (data.csrf) _csrfToken = data.csrf;
      return data.user;
    }
  } catch (e) {  }
  _staffUserCache = null;
  return null;
}

function staffLogout() {
  location.replace("logout.php");
}

function applyStaffUI(user) {
  if (!user) return;

  // Hide manager-only tabs for regular staff
  document.querySelectorAll("[data-role='manager-only']").forEach(el => {
    el.style.display = user.role === "manager" ? "" : "none";
  });

  // Show logged-in user + logout in header
  const headerInner = document.querySelector(".staff-header-inner");
  if (headerInner && !document.getElementById("staff-user-bar")) {
    const bar = document.createElement("div");
    bar.id = "staff-user-bar";
    bar.className = "staff-user-bar";
    bar.innerHTML = `
      <span class="staff-user-label">Logged in as <strong>${user.label}</strong></span>
      <button type="button" class="btn btn-sm staff-logout-btn" onclick="staffLogout()">Logout</button>
    `;
    headerInner.appendChild(bar);
  }
}

let _inventoryCache = null;
let _menuCache = null;
let _ordersCache = null;

function getInventory() {
  if (_inventoryCache && typeof _inventoryCache === "object") return _inventoryCache;
  let inv = null;
  try { inv = JSON.parse(localStorage.getItem("campusBitesInventory") || "null"); } catch { inv = null; }
  if (!inv || typeof inv !== "object" || Array.isArray(inv)) inv = {};
  getManagedMenu().forEach(item => {
    if (!Number.isFinite(Number(inv[item.id])) || Number(inv[item.id]) < 0) inv[item.id] = 50;
  });
  return inv;
}
function saveInventoryToStorage(inv) {
  _inventoryCache = inv;
  localStorage.setItem("campusBitesInventory", JSON.stringify(inv));
}

function getOrders() {
  if (Array.isArray(_ordersCache)) return _ordersCache;
  try {
    const orders = JSON.parse(localStorage.getItem("campusBitesOrders") || "[]");
    return Array.isArray(orders) ? orders : [];
  } catch { return []; }
}

function normalizeOrder(o) {
  return {
    ...o,
    studentId: o.studentId || o.student_id || "",
    orderType: o.orderType || o.order_type || "",
    date: o.date || o.created_at || o.createdAt || "",
    createdAt: o.createdAt || o.created_at || o.date || ""
  };
}

async function refreshOrdersFromApi() {
  try {
    const data = await apiGet("orders.php");
    if (data && data.ok && Array.isArray(data.orders)) {
      _ordersCache = data.orders.map(normalizeOrder);
      try { localStorage.setItem("campusBitesOrders", JSON.stringify(_ordersCache)); } catch {}
      return _ordersCache;
    }
  } catch (e) {  }
  return getOrders();
}

async function refreshMenuFromApi() {
  try {
    const data = await apiGet("menu.php?all=1");
    if (data && data.ok && Array.isArray(data.items)) {
      _menuCache = data.items.map(m => ({
        id: m.id,
        name: m.name,
        description: m.description || "",
        price: Number(m.price) || 0,
        emoji: m.emoji || "",
        image: m.image || "",
        category: normalizeCategory(m.category),
        tags: Array.isArray(m.tags) ? m.tags : [],
        available: Number(m.active ?? 1) === 1,
        deleted: Number(m.active ?? 1) !== 1
      }));
      const inv = {};
      data.items.forEach(m => { inv[m.id] = Math.max(0, parseInt(m.stock, 10) || 0); });
      _inventoryCache = inv;
      try {
        localStorage.setItem("campusBitesManagedMenu", JSON.stringify(_menuCache));
        localStorage.setItem("campusBitesInventory", JSON.stringify(inv));
        if (typeof MENU_VERSION !== "undefined") localStorage.setItem("campusBitesMenuVersion", MENU_VERSION);
      } catch {}
      return true;
    }
  } catch (e) {  }
  return false;
}

async function refreshInventoryFromApi() {
  try {
    const data = await apiGet("inventory.php");
    if (data && data.ok && Array.isArray(data.items)) {
      const inv = {};
      data.items.forEach(m => { inv[m.id] = Math.max(0, parseInt(m.stock, 10) || 0); });
      _inventoryCache = inv;
      try { localStorage.setItem("campusBitesInventory", JSON.stringify(inv)); } catch {}
      return inv;
    }
  } catch (e) {  }
  return getInventory();
}

function normalizeStatus(status) {
  let s = String(status || "awaiting-payment").toLowerCase();
  // Older orders used "pending" for unpaid — treat the same
  if (s === "pending") s = "awaiting-payment";
  const ok = ["awaiting-payment", "preparing", "ready", "completed", "cancelled", "denied", "no-show"];
  return ok.includes(s) ? s : "awaiting-payment";
}

function statusLabel(status) {
  const s = normalizeStatus(status);
  const labels = {
    "awaiting-payment": "AWAITING PAYMENT",
    preparing: "PREPARING",
    ready: "READY",
    completed: "COMPLETED",
    cancelled: "CANCELLED",
    denied: "DENIED",
    "no-show": "NO-SHOW"
  };
  return labels[s] || s.toUpperCase();
}

async function updateOrderStatus(orderId, newStatus) {
  orderId = String(orderId ?? "");
  newStatus = String(newStatus ?? "");
  if (!orderId || !newStatus) return;

  // 1) PHP API (shared orders for all staff)
  try {
    const data = await apiPost("orders.php", { action: "status", id: orderId, status: newStatus });
    if (data && data.ok) {
      await Promise.all([refreshOrdersFromApi(), refreshInventoryFromApi()]);
      renderOrders();
      renderStats();
      if (typeof renderInventory === "function" && document.getElementById("inventory-body")) renderInventory();
      if (typeof renderSales === "function") renderSales();
      return;
    }
    if (data && data.error) {
      alert("Could not update order: " + data.error);
    }
  } catch (e) {
    console.warn("Order status API error", e);
  }

  // 2) Fallback: localStorage only
  if (typeof setOrderStatus === "function") {
    setOrderStatus(orderId, newStatus);
  }
  // Also patch in-memory cache so UI updates even if order came from API
  if (Array.isArray(_ordersCache)) {
    const o = _ordersCache.find(x => String(x.id) === orderId);
    if (o) o.status = newStatus;
  }
  renderOrders();
  renderStats();
  if (typeof renderSales === "function") renderSales();
}

function denyOrder(orderId) {
  if (!confirm("Deny this order? Stock will be returned. Order will not go to the kitchen.")) return;
  updateOrderStatus(orderId, "denied");
}
function markNoShow(orderId) {
  if (!confirm("Mark this order as No-Show? Stock will be returned.")) return;
  updateOrderStatus(orderId, "no-show");
}

document.addEventListener("keydown", e => { if (e.key === "Escape") closeProductModal(); });
document.addEventListener("DOMContentLoaded", async () => {
  const path = (location.pathname || "").toLowerCase();

  // Login is handled by login.php (server-side)
  if (path.endsWith("login.php") || path.endsWith("login.html")) {
    return;
  }

  // Digital display: load orders from API, no staff UI
  if (path.endsWith("display.php") || path.endsWith("display.html")) {
    await refreshOrdersFromApi();
    if (typeof startDisplayBoard === "function") startDisplayBoard();
    else if (typeof renderDisplayBoard === "function") renderDisplayBoard();
    return;
  }

  // PHP already protected the page; load user for header UI
  const user = await loadStaffUser();
  if (user) applyStaffUI(user);

  await Promise.all([refreshOrdersFromApi(), refreshMenuFromApi()]);

  if (document.getElementById("stats-row")) renderStats();
  if (document.getElementById("orders-list")) {
    renderOrders();
    document.getElementById("order-search")?.addEventListener("input", renderOrders);
    document.getElementById("order-status-filter")?.addEventListener("change", renderOrders);
  }
  if (document.getElementById("inventory-body")) renderInventory();
  if (document.getElementById("sales-body")) renderSales();
  if (document.getElementById("menu-management-list")) renderMenuManagement();
});

function renderStats() {
  const el = document.getElementById("stats-row");
  if (!el) return;
  const orders = getOrders();
  const today = new Date().toDateString();
  const todayOrders = orders.filter(o => {
    const d = o.date || o.createdAt || o.created_at || "";
    const parsed = d ? new Date(d) : null;
    return parsed && !isNaN(parsed) && parsed.toDateString() === today;
  });
  // Only count non-cancelled sales
  const totalSales = todayOrders
    .filter(o => !["cancelled", "denied", "no-show"].includes(normalizeStatus(o.status)))
    .reduce((sum, o) => sum + (Number(o.total) || 0), 0);
  const active = orders.filter(o =>
    ["awaiting-payment", "preparing", "ready"].includes(normalizeStatus(o.status))
  ).length;
  const unpaid = orders.filter(o => normalizeStatus(o.status) === "awaiting-payment").length;
  el.innerHTML = `
    <div class="stat-card"><div class="number">${todayOrders.length}</div><div class="label">Orders Today</div></div>
    <div class="stat-card"><div class="number">₱${totalSales.toFixed(2)}</div><div class="label">Sales Today</div></div>
    <div class="stat-card"><div class="number">${unpaid}</div><div class="label">Awaiting Payment</div></div>
    <div class="stat-card"><div class="number">${active}</div><div class="label">Active Orders</div></div>`;
}

function orderItemsText(order, joiner = ", ") {
  return (order.items || []).map(c => {
    const item = (typeof getManagedMenu === "function" ? getManagedMenu() : []).find(m => String(m.id) === String(c.id));
    const name = item?.name || c.name || c.id || "Item";
    return `${name} ×${c.qty}`;
  }).filter(Boolean).join(joiner);
}

function bindOrderActionClicks() {
  const list = document.getElementById("orders-list");
  if (!list || list.dataset.actionsBound === "1") return;
  list.dataset.actionsBound = "1";
  list.addEventListener("click", (e) => {
    const btn = e.target.closest("button[data-action]");
    if (!btn) return;
    const wrap = btn.closest("[data-order-id]");
    if (!wrap) return;
    const id = wrap.getAttribute("data-order-id");
    const action = btn.getAttribute("data-action");
    if (!id || !action) return;
    if (action === "denied") {
      denyOrder(id);
      return;
    }
    if (action === "no-show") {
      markNoShow(id);
      return;
    }
    updateOrderStatus(id, action);
  });
}

function renderOrders() {
  bindOrderActionClicks();

  const container = document.getElementById("orders-list");
  if (!container) return;
  const search = (document.getElementById("order-search")?.value || "").trim().toLowerCase();
  const filter = document.getElementById("order-status-filter")?.value || "all";
  // Newest first (API already returns DESC; localStorage is oldest-first so reverse that)
  const orders = getOrders().slice().sort((a, b) => {
    const da = String(a.createdAt || a.created_at || a.date || a.id || "");
    const db = String(b.createdAt || b.created_at || b.date || b.id || "");
    return db.localeCompare(da);
  }).filter(order => {
    const status = normalizeStatus(order.status);
    const sid = order.studentId || order.student_id || "";
    const searchable = `${order.id} ${order.name || ""} ${sid}`.toLowerCase();
    return (filter === "all" || status === filter) && (!search || searchable.includes(search));
  });
  if (!orders.length) {
    container.innerHTML = `<p class="staff-empty">No matching orders found.</p>`;
    return;
  }
  container.innerHTML = orders.map(order => {
    const status = normalizeStatus(order.status);
    const pay = typeof formatPayment === "function" ? formatPayment(order.payment) : order.payment;
    const when = order.date || order.createdAt || order.created_at || "";
    const sid = order.studentId || order.student_id || "";
    const otype = order.orderType || order.order_type || "";
    return `<div class="order-card ${status === "completed" ? "completed" : ""} ${status === "awaiting-payment" ? "awaiting-payment" : ""}">
      <div class="order-header">
        <span class="order-id">#${formatOrderNumber(order.id)}</span>
        <span class="status-badge status-${status}">${statusLabel(status)}</span>
      </div>
      <div class="order-items">${escapeHtml(orderItemsText(order) || "No items")}</div>
      <div class="order-meta">
        <strong>${escapeHtml(order.name)}</strong>
        ${sid ? `· ID: ${escapeHtml(sid)}` : ""}
        ${otype ? `· <strong>${otype === "dine-in" ? "Dine-in" : "Take-out"}</strong>` : ""}
        · ₱${Number(order.total || 0).toFixed(2)}
        · ${escapeHtml(when)}
        ${order.payment ? `<br>Payment: <strong>${escapeHtml(pay)}</strong>` : ""}
        ${status === "awaiting-payment" ? `<br><em class="pay-hint">Customer must pay at counter before kitchen prepares</em>` : ""}
        ${order.notes ? `<br>Note: ${escapeHtml(order.notes)}` : ""}
      </div>
      <div class="order-actions" data-order-id="${escapeHtml(String(order.id))}">
        ${status === "awaiting-payment" ? `<button type="button" class="btn btn-sm btn-primary" data-action="preparing">Payment Received → Start Preparing</button>` : ""}
        ${status === "awaiting-payment" ? `<button type="button" class="btn btn-sm btn-danger" data-action="denied">Deny Order</button>` : ""}
        ${status === "preparing" ? `<button type="button" class="btn btn-sm btn-accent" data-action="ready">Mark Ready</button>` : ""}
        ${status === "preparing" ? `<button type="button" class="btn btn-sm btn-outline" data-action="awaiting-payment">Back to Unpaid</button>` : ""}
        ${status === "ready" ? `<button type="button" class="btn btn-sm btn-success" data-action="completed">Complete (Picked Up)</button>` : ""}
        ${status === "ready" ? `<button type="button" class="btn btn-sm btn-danger" data-action="no-show">No-Show</button>` : ""}
      </div>
    </div>`;
  }).join("");
}

const campusBitesCategories = [
  { id: "meals", name: "Meals" },
  { id: "biscuits", name: "Biscuits" },
  { id: "drinks", name: "Drinks" },
  { id: "chips", name: "Chips" },
  { id: "ice-cream", name: "Ice Cream" },
  { id: "school-supply", name: "School Supply" },
  { id: "bread", name: "Bread" }
];
let activeInventoryCategory = "all";
let activeStaffMenuFilter = "all";

function getCategory(categoryId) {
  return campusBitesCategories.find(c => c.id === categoryId) || null;
}
function categoryName(categoryId) {
  return getCategory(categoryId)?.name || categoryId || "Uncategorized";
}
function normalizeCategory(value) {
  const id = String(value || "").trim().toLowerCase();
  if (campusBitesCategories.some(c => c.id === id)) return id;
  const map = {
    mains: "meals", "rice-meals": "meals", "group-meals": "meals", burgers: "meals", chicken: "meals", breakfast: "meals",
    sides: "chips", desserts: "ice-cream", featured: "meals", promos: "meals"
  };
  return map[id] || (campusBitesCategories.some(c => c.id === id) ? id : "meals");
}
function populateCategorySelect(selected = "") {
  const select = document.getElementById("product-category");
  if (!select) return;
  select.innerHTML = campusBitesCategories.map(c =>
    `<option value="${c.id}" ${c.id === selected ? "selected" : ""}>${escapeHtml(c.name)}</option>`
  ).join("");
}

function getManagedMenu() {
  if (Array.isArray(_menuCache) && _menuCache.length) {
    return _menuCache.map(item => ({ ...item, category: normalizeCategory(item.category) }));
  }
  const versionOk = typeof MENU_VERSION !== "undefined" && localStorage.getItem("campusBitesMenuVersion") === MENU_VERSION;
  const stored = localStorage.getItem("campusBitesManagedMenu");
  if (versionOk && stored != null) {
    try {
      const parsed = JSON.parse(stored);
      if (Array.isArray(parsed)) return parsed.map(item => ({ ...item, category: normalizeCategory(item.category) }));
    } catch {}
  }
  const initial = (typeof menuItems !== "undefined" ? menuItems : []).map(item => ({
    id: item.id, name: item.name, category: normalizeCategory(item.category),
    price: Number(item.price) || 0, emoji: item.emoji || "", image: item.image || "",
    description: item.description || "", available: true
  }));
  saveManagedMenu(initial);
  if (typeof MENU_VERSION !== "undefined") localStorage.setItem("campusBitesMenuVersion", MENU_VERSION);
  return initial;
}
function saveManagedMenu(items) {
  _menuCache = items;
  localStorage.setItem("campusBitesManagedMenu", JSON.stringify(items));
}
function getProductById(id) {
  return getManagedMenu().find(item => String(item.id) === String(id));
}
function makeProductId(name) {
  const base = name.toLowerCase().trim().replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "") || "product";
  const items = getManagedMenu();
  let id = base, n = 2;
  while (items.some(item => item.id === id)) id = `${base}-${n++}`;
  return id;
}

function openProductModal(productId = null) {
  const modal = document.getElementById("product-modal");
  const form = document.getElementById("product-form");
  const title = document.getElementById("product-modal-title");
  form.reset();
  populateCategorySelect();
  document.getElementById("product-id").value = "";
  const imgInput = document.getElementById("product-image");
  if (imgInput) imgInput.value = "";
  document.getElementById("product-available").checked = true;
  if (productId !== null) {
    const product = getProductById(productId);
    if (!product) return;
    title.textContent = "Edit Product";
    document.getElementById("product-id").value = product.id;
    document.getElementById("product-name").value = product.name;
    populateCategorySelect(normalizeCategory(product.category));
    document.getElementById("product-price").value = product.price;
    if (imgInput) imgInput.value = product.image || "";
    document.getElementById("product-available").checked = product.available !== false;
  } else {
    title.textContent = "Add Product";
  }
  modal.classList.add("open");
  modal.setAttribute("aria-hidden", "false");
  setTimeout(() => document.getElementById("product-name").focus(), 50);
}
function closeProductModal() {
  const modal = document.getElementById("product-modal");
  if (!modal) return;
  modal.classList.remove("open");
  modal.setAttribute("aria-hidden", "true");
}
function normalizeProductName(name) {
  return String(name || "").trim().toLowerCase().replace(/\s+/g, " ");
}

function editDistance(a, b) {
  const m = a.length, n = b.length;
  if (m === 0) return n;
  if (n === 0) return m;
  const row = new Array(n + 1);
  for (let j = 0; j <= n; j++) row[j] = j;
  for (let i = 1; i <= m; i++) {
    let prev = row[0];
    row[0] = i;
    for (let j = 1; j <= n; j++) {
      const temp = row[j];
      const cost = a[i - 1] === b[j - 1] ? 0 : 1;
      row[j] = Math.min(row[j] + 1, row[j - 1] + 1, prev + cost);
      prev = temp;
    }
  }
  return row[n];
}

function isSimilarProductName(nameA, nameB) {
  const a = normalizeProductName(nameA);
  const b = normalizeProductName(nameB);
  if (!a || !b) return false;
  if (a === b) return true;
  const dist = editDistance(a, b);
  const maxLen = Math.max(a.length, b.length);
  // Allow at most 1–2 character differences depending on length
  if (maxLen <= 4) return dist <= 1;
  if (maxLen <= 8) return dist <= 2;
  return dist <= 3 || dist / maxLen <= 0.25;
}

async function saveProduct(event) {
  event.preventDefault();
  const id = document.getElementById("product-id").value.trim();
  const name = document.getElementById("product-name").value.trim();
  const category = normalizeCategory(document.getElementById("product-category").value);
  const price = parseFloat(document.getElementById("product-price").value);
  const image = (document.getElementById("product-image")?.value || "").trim();
  const available = document.getElementById("product-available").checked;
  if (!name || !category || !Number.isFinite(price) || price <= 0) {
    alert("Please enter a valid product name, category, and price greater than 0.");
    return;
  }
  const items = getManagedMenu();
  const activeDuplicate = items.find(item =>
    !item.deleted && String(item.id) !== id && isSimilarProductName(item.name, name)
  );
  if (activeDuplicate) {
    alert(`A similar product already exists: "${activeDuplicate.name}".\nUse a clearly different name.`);
    return;
  }
  if (!id) {
    const deletedMatch = items.find(item =>
      item.deleted && isSimilarProductName(item.name, name)
    );
    if (deletedMatch) {
      alert(
        `This product already exists in Deleted items ("${deletedMatch.name}").\n\n` +
        `Please restore it from Menu Management → Deleted to keep sales history and inventory linked to the same product.`
      );
      return;
    }
  }

  const productPayload = {
    id: id || makeProductId(name),
    name,
    category,
    price,
    image,
    emoji: "",
    description: "",
    tags: []
  };

  // Prefer PHP API
  try {
    const data = await apiPost("menu.php", { action: "save", item: productPayload });
    if (data && data.ok) {
      // If disabled, soft-delete via API
      if (!available && id) {
        await apiPost("menu.php", { action: "delete", item: { id: productPayload.id } });
      }
      await refreshMenuFromApi();
      closeProductModal();
      renderMenuManagement();
      renderInventory();
      alert(id ? "Product updated successfully!" : "Product added successfully!");
      return;
    }
    if (data && data.error) {
      alert("Could not save product: " + data.error);
      return;
    }
  } catch (e) {  }

  // Offline fallback
  if (id) {
    const index = items.findIndex(item => String(item.id) === id);
    if (index === -1) { alert("Product could not be found."); return; }
    items[index] = { ...items[index], name, category, price, emoji: items[index].emoji || "", image, available };
  } else {
    items.push({ id: productPayload.id, name, category, price, emoji: "", image, available });
  }
  saveManagedMenu(items);
  closeProductModal();
  renderMenuManagement();
  renderInventory();
  alert(id ? "Product updated successfully!" : "Product added successfully!");
}
async function deleteProduct(productId) {
  const product = getProductById(productId);
  if (!product) return;
  if (product.deleted) return;
  if (!confirm(`Delete "${product.name}"?\n\nIt will be hidden from the menu and inventory, but can be restored later.`)) return;

  try {
    const data = await apiPost("menu.php", { action: "delete", item: { id: productId } });
    if (data && data.ok) {
      await refreshMenuFromApi();
      renderMenuManagement();
      renderInventory();
      alert("Product deleted. You can restore it anytime from Menu Management.");
      return;
    }
  } catch (e) {  }

  const items = getManagedMenu();
  const index = items.findIndex(item => String(item.id) === String(productId));
  if (index === -1) return;
  items[index] = { ...items[index], deleted: true, available: false };
  saveManagedMenu(items);
  renderMenuManagement();
  renderInventory();
  alert("Product deleted. You can restore it anytime from Menu Management.");
}
async function restoreProduct(productId) {
  const items = getManagedMenu();
  const product = items.find(item => String(item.id) === String(productId));
  if (!product || !product.deleted) return;
  const conflict = items.find(item =>
    !item.deleted && String(item.id) !== String(productId) && isSimilarProductName(item.name, product.name)
  );
  if (conflict) {
    alert(`Cannot restore — an active product already has a similar name: "${conflict.name}".`);
    return;
  }

  try {
    const data = await apiPost("menu.php", { action: "restore", item: { id: productId } });
    if (data && data.ok) {
      await refreshMenuFromApi();
      renderMenuManagement();
      renderInventory();
      alert(`"${product.name}" has been restored.`);
      return;
    }
  } catch (e) {  }

  product.deleted = false;
  product.available = true;
  saveManagedMenu(items);
  renderMenuManagement();
  renderInventory();
  alert(`"${product.name}" has been restored.`);
}
async function toggleProductAvailability(productId) {
  const items = getManagedMenu();
  const product = items.find(item => String(item.id) === String(productId));
  if (!product || product.deleted) return;
  const makeAvailable = product.available === false;

  try {
    const data = await apiPost("menu.php", {
      action: makeAvailable ? "restore" : "delete",
      item: { id: productId }
    });
    if (data && data.ok) {
      await refreshMenuFromApi();
      renderMenuManagement();
      return;
    }
  } catch (e) {  }

  product.available = makeAvailable;
  saveManagedMenu(items);
  renderMenuManagement();
}
function setStaffMenuFilter(filter) {
  activeStaffMenuFilter = filter || "all";
  document.querySelectorAll("#staff-menu-filters .filter-btn").forEach(btn => {
    btn.classList.toggle("active", btn.dataset.filter === activeStaffMenuFilter);
  });
  renderMenuManagement();
}
function renderMenuManagement() {
  const container = document.getElementById("menu-management-list");
  if (!container) return;
  let items = getManagedMenu();
  if (activeStaffMenuFilter === "deleted") {
    items = items.filter(item => item.deleted);
  } else if (activeStaffMenuFilter && activeStaffMenuFilter !== "all") {
    items = items.filter(item => !item.deleted && normalizeCategory(item.category) === activeStaffMenuFilter);
  } else {
    // "all" — active first, then deleted at the bottom
    const active = items.filter(item => !item.deleted);
    const deleted = items.filter(item => item.deleted);
    items = active.concat(deleted);
  }
  if (!items.length) {
    container.innerHTML = activeStaffMenuFilter === "deleted"
      ? `<div class="menu-empty"><h3>No deleted products</h3><p>Deleted products will appear here so you can restore them.</p></div>`
      : activeStaffMenuFilter !== "all"
        ? `<div class="menu-empty"><h3>No products in this category</h3><p>Add a product under this category using the button above.</p></div>`
        : `<div class="menu-empty"><h3>No products yet</h3><p>Add your first Richwell Canteen product using the button above.</p></div>`;
    return;
  }
  container.innerHTML = items.map(item => {
    const img = typeof resolveProductImage === "function" ? resolveProductImage(item) : (item.image || "");
    const alt = String(item.name || "Product").replace(/"/g, "&quot;");
    const thumb = img
      ? `<span class="menu-management-emoji has-photo"><img src="${String(img).replace(/"/g, "&quot;")}" alt="${alt}" onerror="this.parentNode.classList.add('img-missing');this.remove();"></span>`
      : `<span class="menu-management-emoji img-missing" title="${alt}"></span>`;
    const safeId = String(item.id).replace(/'/g, "\\'");
    const isDeleted = !!item.deleted;
    const statusLabel = isDeleted ? "Deleted" : (item.available === false ? "Unavailable" : "Available");
    const statusClass = isDeleted || item.available === false ? "status-off" : "status-on";
    const cardClass = isDeleted ? "product-deleted" : (item.available === false ? "product-unavailable" : "");
    const actions = isDeleted
      ? `<button class="btn btn-sm btn-primary" onclick="restoreProduct('${safeId}')">Restore</button>`
      : `<button class="btn btn-sm btn-outline" onclick="openProductModal('${safeId}')">Edit</button>
         <button class="btn btn-sm btn-outline" onclick="toggleProductAvailability('${safeId}')">${item.available === false ? "Enable" : "Disable"}</button>
         <button class="btn btn-sm btn-danger" onclick="deleteProduct('${safeId}')">Delete</button>`;
    return `<div class="menu-management-card ${cardClass}">
      <div class="menu-management-info">
        ${thumb}
        <div><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(categoryName(normalizeCategory(item.category)))}</small></div>
      </div>
      <div class="menu-product-price"><span>Price</span><strong>₱${Number(item.price).toFixed(2)}</strong></div>
      <div class="menu-product-status">
        <span class="${statusClass}">${statusLabel}</span>
      </div>
      <div class="menu-product-actions">${actions}</div>
    </div>`;
  }).join("");
}

function populateInventoryCategoryFilter() {
  const wrap = document.getElementById("inventory-category-filters");
  if (!wrap) return;
  wrap.querySelectorAll(".filter-btn").forEach(btn => {
    btn.classList.toggle("active", btn.dataset.filter === activeInventoryCategory);
  });
}
function setInventoryCategory(categoryId) {
  activeInventoryCategory = categoryId || "all";
  populateInventoryCategoryFilter();
  renderInventory();
}
function renderInventory() {
  const body = document.getElementById("inventory-body");
  if (!body) return;
  const inv = getInventory();
  const allManagedItems = getManagedMenu().filter(item => !item.deleted);
  const managedItems = activeInventoryCategory === "all"
    ? allManagedItems
    : allManagedItems.filter(item => normalizeCategory(item.category) === activeInventoryCategory);
  const lowStockCount = allManagedItems.filter(item => (inv[item.id] ?? 0) <= 10).length;
  const alert = document.getElementById("inventory-alert");
  if (alert) {
    alert.textContent = lowStockCount
      ? ` ${lowStockCount} item${lowStockCount > 1 ? "s" : ""} need${lowStockCount === 1 ? "s" : ""} attention (10 or fewer in stock).`
      : " Inventory levels look good.";
  }
  populateInventoryCategoryFilter();
  if (!managedItems.length) {
    body.innerHTML = `<tr><td colspan="5" class="staff-empty-cell">No products in this category.</td></tr>`;
    return;
  }
  body.innerHTML = managedItems.map(item => {
    const stock = inv[item.id] ?? 0;
    const statusClass = stock <= 10 ? "stock-low" : "stock-ok";
    const statusText = stock <= 0 ? "Sold Out" : stock <= 10 ? "Low Stock" : "In Stock";
    const category = normalizeCategory(item.category);
    return `<tr>
      <td>${escapeHtml(item.name)}</td>
      <td>${escapeHtml(getCategory(category)?.name || categoryName(category))}</td>
      <td>₱${Number(item.price).toFixed(2)}</td>
      <td><input type="number" class="stock-input" data-id="${escapeHtml(item.id)}" value="${stock}" min="0"></td>
      <td class="${statusClass}">${statusText}</td>
    </tr>`;
  }).join("");
}
async function saveInventory() {
  const inv = { ...getInventory() };
  document.querySelectorAll(".stock-input").forEach(input => {
    inv[input.dataset.id] = parseInt(input.value, 10) || 0;
  });
  // Prefer PHP API so all kiosks / staff see the same stock
  try {
    const updates = Object.keys(inv).map(id => ({ item_id: id, stock: inv[id] }));
    const data = await apiPost("inventory.php", { updates });
    if (data && data.ok) {
      saveInventoryToStorage(inv);
      renderInventory();
      alert("Inventory saved!");
      return;
    }
    if (data && data.error) {
      alert("Could not save inventory: " + data.error);
      return;
    }
  } catch (e) {  }
  saveInventoryToStorage(inv);
  renderInventory();
  alert("Inventory saved (local only — PHP not available).");
}

function renderSales() {
  const body = document.getElementById("sales-body");
  if (!body) return;
  const orders = getOrders().slice().sort((a, b) => {
    const da = String(a.date || a.createdAt || a.created_at || a.id || "");
    const db = String(b.date || b.createdAt || b.created_at || b.id || "");
    return db.localeCompare(da);
  });
  if (!orders.length) {
    body.innerHTML = `<tr><td colspan="7" class="staff-empty-cell">No sales yet.</td></tr>`;
    return;
  }
  body.innerHTML = orders.map(order => {
    const status = normalizeStatus(order.status);
    const itemsText = (order.items || []).map(c => {
      const item = getManagedMenu().find(m => String(m.id) === String(c.id));
      return item ? `${item.name}×${c.qty}` : (c.name ? `${c.name}×${c.qty}` : "");
    }).filter(Boolean).join(", ");
    const when = order.date || order.createdAt || order.created_at || "";
    const sid = order.studentId || order.student_id || "";
    return `<tr>
      <td>#${formatOrderNumber(order.id)}</td>
      <td>${escapeHtml(order.name)}${sid ? ` (${escapeHtml(sid)})` : ""}</td>
      <td class="sales-items">${escapeHtml(itemsText)}</td>
      <td><strong>₱${Number(order.total || 0).toFixed(2)}</strong></td>
      <td>${escapeHtml(order.orderType || order.order_type || order.pickup || "")}</td>
      <td class="sales-date">${escapeHtml(when)}</td>
      <td><span class="status-badge status-${status}">${status}</span></td>
    </tr>`;
  }).join("");
}

function formatOrderNumber(id) {
  const digits = String(id ?? "").replace(/\D/g, "");
  return digits || String(id ?? "");
}
function queueNumber(order) {
  const digits = formatOrderNumber(order.id);
  return digits.length <= 4 ? digits.padStart(4, "0") : digits.slice(-4);
}
function renderDisplayBoard() {
  const readyEl = document.getElementById("ready-numbers");
  const prepEl = document.getElementById("preparing-numbers");
  if (!readyEl || !prepEl) return;
  const orders = getOrders();
  const byIdDesc = (a, b) => Number(b.id) - Number(a.id) || String(b.id).localeCompare(String(a.id));
  // Only paid orders appear on the kitchen TV (preparing / ready)
  const ready = orders.filter(o => normalizeStatus(o.status) === "ready").sort(byIdDesc);
  const preparing = orders.filter(o => normalizeStatus(o.status) === "preparing").sort(byIdDesc);
  readyEl.innerHTML = ready.length
    ? ready.map(o => `<div class="queue-number ready">${queueNumber(o)}</div>`).join("")
    : `<div class="empty-state">No orders ready yet</div>`;
  prepEl.innerHTML = preparing.length
    ? preparing.map(o => `<div class="queue-number preparing">${queueNumber(o)}</div>`).join("")
    : `<div class="empty-state">—</div>`;
}
function updateDisplayClock() {
  const el = document.getElementById("display-clock");
  if (!el) return;
  el.textContent = new Date().toLocaleTimeString([], { hour: "2-digit", minute: "2-digit", second: "2-digit" });
}
let displayBoardTimer = null;
function startDisplayBoard() {
  renderDisplayBoard();
  updateDisplayClock();
  if (displayBoardTimer) clearInterval(displayBoardTimer);
  displayBoardTimer = setInterval(() => {
    renderDisplayBoard();
    updateDisplayClock();
  }, 5000);
}
