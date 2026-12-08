

function appBase() {
  const path = (location.pathname || "").replace(/\\/g, "/");
  return (path.includes("/student/") || path.includes("/staff/")) ? "../" : "";
}
function pathTo(t) { return appBase() + t; }

const menuItems = [
  { id: "egg-rice", name: "Egg with Rice", description: "Fried egg served with steamed rice.", price: 40, emoji: "", image: "images/products/egg-rice.jpg", category: "meals", tags: ["popular"] },
  { id: "siomai-rice", name: "Siomai with Rice", description: "Siomai served with steamed rice.", price: 50, emoji: "", image: "images/products/siomai-rice.jpg", category: "meals", tags: ["popular"] },
  { id: "skyflakes", name: "Skyflakes", description: "Classic Filipino cracker biscuits.", price: 15, emoji: "", image: "images/products/skyflakes.jpg", category: "biscuits", tags: [] },
  { id: "fita", name: "Fita", description: "Salty round biscuit snack.", price: 12, emoji: "", image: "images/products/fita.jpg", category: "biscuits", tags: [] },
  { id: "bottled-water", name: "Bottled Water", description: "Purified drinking water.", price: 20, emoji: "", image: "images/products/bottled-water.jpg", category: "drinks", tags: [] },
  { id: "pepsi", name: "Pepsi", description: "Chilled Pepsi cola.", price: 30, emoji: "", image: "images/products/pepsi.jpg", category: "drinks", tags: ["popular"] },
  { id: "mountain-dew", name: "Mountain Dew", description: "Chilled Mountain Dew.", price: 30, emoji: "", image: "images/products/mountain-dew.jpg", category: "drinks", tags: [] },
  { id: "chippy", name: "Chippy", description: "Crunchy corn chips.", price: 18, emoji: "", image: "images/products/chippy.jpg", category: "chips", tags: [] },
  { id: "chicharon", name: "Chicharon", description: "Crispy pork crackling.", price: 30, emoji: "", image: "images/products/chicharon.jpg", category: "chips", tags: [] },
  { id: "ice-cream-cups", name: "Ice Cream Cups", description: "Creamy ice cream in a cup.", price: 35, emoji: "", image: "images/products/ice-cream-cups.jpg", category: "ice-cream", tags: ["popular"] },
  { id: "popsicles", name: "Popsicles", description: "Frozen popsicle treats.", price: 20, emoji: "", image: "images/products/popsicles.jpg", category: "ice-cream", tags: [] },
  { id: "ballpen", name: "Ballpen", description: "Standard blue or black ballpen.", price: 10, emoji: "", image: "images/products/ballpen.jpg", category: "school-supply", tags: [] },
  { id: "notebook", name: "Notebook", description: "80-leaf ruled notebook.", price: 25, emoji: "", image: "images/products/notebook.jpg", category: "school-supply", tags: [] },
  { id: "pandesal", name: "Pandesal", description: "Soft Filipino bread rolls.", price: 8, emoji: "", image: "images/products/pandesal.jpg", category: "bread", tags: ["popular"] },
  { id: "ensaymada", name: "Ensaymada", description: "Sweet soft bread with cheese.", price: 20, emoji: "", image: "images/products/ensaymada.jpg", category: "bread", tags: [] }
];

const MENU_VERSION = "2026-10-30-with-images";

let _liveMenu = null;
let _liveInventory = null;

async function fetchLiveCatalog() {
  try {
    const res = await fetch(pathTo("api/menu.php"), { credentials: "same-origin" });
    const data = await res.json();
    if (!data || !data.ok || !Array.isArray(data.items)) return false;
    _liveMenu = data.items
      .filter(m => (m.active == null ? true : Number(m.active) === 1))
      .map(m => ({
        id: m.id,
        name: m.name,
        description: m.description || "",
        price: Number(m.price) || 0,
        emoji: m.emoji || "",
        image: m.image || "",
        category: m.category || "meals",
        tags: Array.isArray(m.tags) ? m.tags : [],
        available: true
      }));
    const inv = {};
    data.items.forEach(m => { inv[m.id] = Math.max(0, parseInt(m.stock, 10) || 0); });
    _liveInventory = inv;
    saveJSON("campusBitesManagedMenu", _liveMenu.map(m => ({ ...m, available: true })));
    saveJSON("campusBitesInventory", inv);
    localStorage.setItem("campusBitesMenuVersion", MENU_VERSION);
    return true;
  } catch {
    return false;
  }
}

function getKioskSession() {
  try {
    const v = JSON.parse(sessionStorage.getItem("campusBitesKioskSession") || "null");
    if (!v || typeof v !== "object") return null;
    const name = String(v.name || "").trim();
    const studentId = String(v.studentId || "").trim();
    const orderType = String(v.orderType || "").trim().toLowerCase();
    if (!name || !studentId) return null;
    return { name, studentId, orderType: (orderType === "dine-in" || orderType === "take-out") ? orderType : "" };
  } catch { return null; }
}
function saveKioskSession(data) {
  const prev = getKioskSession() || {};
  const next = {
    name: String(data.name != null ? data.name : prev.name || "").trim(),
    studentId: String(data.studentId != null ? data.studentId : prev.studentId || "").trim(),
    orderType: String(data.orderType != null ? data.orderType : prev.orderType || "").trim().toLowerCase()
  };
  if (next.orderType !== "dine-in" && next.orderType !== "take-out") next.orderType = "";
  try { sessionStorage.setItem("campusBitesKioskSession", JSON.stringify(next)); } catch {}
  return next;
}
function clearKioskSession() {
  try { sessionStorage.removeItem("campusBitesKioskSession"); } catch {}
  saveCart([]);
}
function updateNavStartOver() {
  const btn = document.getElementById("nav-start-over");
  if (!btn) return;
  const s = getKioskSession();
  btn.style.display = (s && s.name && s.studentId) ? "" : "none";
}
function kioskStartOver() {
  if (!confirm("Start over? This clears the cart and student details.")) return;
  clearKioskSession();
  saveCart([]);
  updateCartBadge();
  location.href = pathTo("student/menu.html");
}
function isKioskReady() {
  const s = getKioskSession();
  return !!(s && s.name && s.studentId && s.orderType);
}
function requireKioskIdentity() {
  if (isKioskReady()) return getKioskSession();
  const s = getKioskSession();
  showToast(!s || !s.name || !s.studentId ? "Enter your name and student number first" : "Choose Dine-in or Take-out first");
  document.getElementById("kiosk-identity")?.scrollIntoView({ behavior: "smooth", block: "center" });
  return null;
}
function orderTypeLabel(type) {
  return type === "dine-in" ? "Dine-in" : type === "take-out" ? "Take-out" : "—";
}
function updateKioskMenuLock() {
  const ready = isKioskReady();
  document.querySelectorAll(".menu-filters, #menu-grid, .menu-intro").forEach(el => {
    if (el) el.style.display = ready ? "" : "none";
  });
  const lock = document.getElementById("kiosk-menu-lock");
  if (lock) lock.style.display = ready ? "none" : "block";
}

function escapeHtml(value) {
  return String(value == null ? "" : value).replace(/[&<>"']/g, ch =>
    ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch]));
}
function loadJSON(key, fallback) {
  try {
    const v = JSON.parse(localStorage.getItem(key));
    return v == null ? fallback : v;
  } catch { return fallback; }
}
function saveJSON(key, value) {
  try { localStorage.setItem(key, JSON.stringify(value)); } catch {}
}
function readStoredArray(key) {
  const v = loadJSON(key, []);
  return Array.isArray(v) ? v : [];
}

function resolveProductImage(item) {
  if (!item) return "";
  let img = String(item.image || "").trim();
  if (img && !img.includes("/") && !/^https?:\/\//i.test(img)) {
    if (!/\.(jpe?g|png|webp|gif)$/i.test(img)) img += ".jpg";
    img = "images/" + img.replace(/^images\//i, "");
  }
  if (!img && item.id) img = "images/" + item.id + ".jpg";
  if (img && !/^https?:\/\//i.test(img) && !img.startsWith("../") && !img.startsWith("/")) img = appBase() + img;
  return img;
}
function productThumb(item, className = "menu-item-img") {
  const img = resolveProductImage(item);
  const alt = escapeHtml((item && item.name) ? item.name : "Product");
  if (img) {
    return `<div class="${className} has-photo"><img src="${escapeHtml(img)}" alt="${alt}" onerror="this.onerror=null;this.parentNode.classList.add('img-missing');this.remove();"></div>`;
  }
  return `<div class="${className} img-missing" role="img" aria-label="${alt}"></div>`;
}

function getStoredInventory() {
  if (_liveInventory) return _liveInventory;
  const v = loadJSON("campusBitesInventory", null);
  return v && typeof v === "object" && !Array.isArray(v) ? v : null;
}
function getDisplayMenu() {
  if (_liveMenu && _liveMenu.length) return _liveMenu;
  const versionOk = localStorage.getItem("campusBitesMenuVersion") === MENU_VERSION;
  const stored = localStorage.getItem("campusBitesManagedMenu");
  if (!versionOk || stored === null) {
    const seed = menuItems.map(item => ({ ...item, available: true }));
    saveJSON("campusBitesManagedMenu", seed);
    localStorage.setItem("campusBitesMenuVersion", MENU_VERSION);
    return menuItems.map(m => ({ ...m, image: m.image || "" }));
  }
  try {
    const managed = JSON.parse(stored);
    if (Array.isArray(managed) && managed.length > 0) {
      const items = managed.filter(m => m.available !== false && !m.deleted).map(m => {
        const base = menuItems.find(x => String(x.id) === String(m.id)) || {};
        return {
          id: m.id,
          name: m.name || base.name || "Item",
          description: m.description || base.description || "",
          price: Number(m.price != null ? m.price : base.price) || 0,
          emoji: m.emoji || base.emoji || "",
          image: m.image || base.image || "",
          category: m.category || base.category || "meals",
          tags: base.tags || m.tags || []
        };
      });
      if (items.length > 0) return items;
    }
  } catch {}
  return menuItems.map(m => ({ ...m, image: m.image || "" }));
}

function getCart() { return readStoredArray("campusBitesCart"); }
function saveCart(cart) { saveJSON("campusBitesCart", cart); updateCartBadge(); }
function getStock(itemId) {
  const inv = getStoredInventory();
  if (inv && inv[itemId] !== undefined) return Math.max(0, parseInt(inv[itemId], 10) || 0);
  return 50;
}
function applyLocalStockDelta(items, direction) {
  const inv = getStoredInventory() || {};
  (items || []).forEach(entry => {
    const id = entry.id;
    const qty = Number(entry.qty) || 0;
    if (!id || qty < 1) return;
    const cur = Number(inv[id]);
    const base = Number.isFinite(cur) ? cur : 50;
    inv[id] = Math.max(0, base + direction * qty);
  });
  _liveInventory = inv;
  saveJSON("campusBitesInventory", inv);
}
function orderButtonHtml(item, soldOut) {
  if (soldOut) return '<button class="btn btn-sm btn-block btn-disabled" disabled>Sold Out</button>';
  const safeId = String(item.id).replace(/\\/g, "\\\\").replace(/'/g, "\\'");
  return `<button type="button" class="btn btn-primary btn-sm btn-block" onclick="addToCart('${safeId}')">Add to Cart</button>`;
}

function addToCart(itemId) {
  if (!requireKioskIdentity()) return;
  const stock = getStock(itemId);
  if (stock <= 0) { showToast("This item is sold out."); return; }
  const cart = getCart();
  const existing = cart.find(i => String(i.id) === String(itemId));
  const currentQty = existing ? (parseInt(existing.qty, 10) || 0) : 0;
  if (currentQty >= stock) {
    showToast(`Only ${stock} available for this item.`);
    return;
  }
  if (existing) existing.qty += 1;
  else cart.push({ id: itemId, qty: 1 });
  saveCart(cart);
  showToast("Added to cart!");
}
function removeFromCart(itemId) {
  saveCart(getCart().filter(i => String(i.id) !== String(itemId)));
}
function updateQty(itemId, delta) {
  const cart = getCart();
  const item = cart.find(i => String(i.id) === String(itemId));
  if (!item) return;
  const currentQty = parseInt(item.qty, 10) || 0;
  let newQty = currentQty + delta;
  if (newQty <= 0) { removeFromCart(itemId); return; }
  const stock = getStock(itemId);
  if (newQty > stock) {
    newQty = stock;
    showToast(`Only ${stock} available for this item.`);
    if (newQty === currentQty) return;
  }
  item.qty = newQty;
  saveCart(cart);
}

function getCartTotal() {
  const catalog = getDisplayMenu();
  return getCart().reduce((sum, c) => {
    const item = catalog.find(m => String(m.id) === String(c.id));
    return sum + (item ? item.price * c.qty : 0);
  }, 0);
}
function getCartCount() { return getCart().reduce((sum, i) => sum + i.qty, 0); }

function updatePortalCartBadge() {
  const count = getCartCount();
  document.querySelectorAll(".portal-cart-count").forEach(el => {
    el.textContent = count;
    el.style.display = count > 0 ? "inline-flex" : "none";
  });
}
function updatePortalCartBar() {
  const count = getCartCount(), total = getCartTotal();
  const bar = document.getElementById("portal-cart-bar");
  if (bar) {
    const countEl = document.getElementById("portal-cart-bar-count");
    const totalEl = document.getElementById("portal-cart-bar-total");
    if (countEl) countEl.textContent = count;
    if (totalEl) totalEl.textContent = `₱${total.toFixed(2)}`;
    bar.classList.toggle("show", count > 0);
  }
  const moreBar = document.getElementById("portal-order-more-bar");
  if (moreBar) {
    const countEl = document.getElementById("portal-order-more-count");
    const totalEl = document.getElementById("portal-order-more-total");
    if (countEl) countEl.textContent = count;
    if (totalEl) totalEl.textContent = `₱${total.toFixed(2)}`;
    moreBar.classList.toggle("show", count > 0);
  }
  document.body.classList.toggle("has-portal-cart-bar", count > 0);
}
function refreshPortalCartUI() { updatePortalCartBadge(); updatePortalCartBar(); }
function updateCartBadge() { refreshPortalCartUI(); }

function showToast(message) {
  let toast = document.getElementById("toast");
  if (!toast) { toast = document.createElement("div"); toast.id = "toast"; document.body.appendChild(toast); }
  toast.textContent = message;
  toast.classList.add("show");
  clearTimeout(window.campusBitesToastTimer);
  window.campusBitesToastTimer = setTimeout(() => toast.classList.remove("show"), 2200);
}

function menuCardHtml(item) {
  const stock = getStock(item.id);
  const soldOut = stock <= 0;
  const stockClass = soldOut ? "stock-empty" : stock <= 10 ? "stock-low" : "stock-ok";
  return `<div class="card menu-item ${soldOut ? "sold-out" : ""}">
    ${productThumb(item)}
    <div class="menu-item-body">
      <h3>${escapeHtml(item.name)}</h3>
      <p>${escapeHtml(item.description || "")}</p>
      <div class="menu-item-meta">
        <span class="price">₱${Number(item.price).toFixed(2)}</span>
        <div class="tags">
          ${(item.tags || []).map(t => `<span class="tag ${t}">${t}</span>`).join("")}
          <span class="tag tag-stock ${stockClass}">${soldOut ? "Stock: 0" : `Stock: ${stock}`}</span>
          ${soldOut ? '<span class="tag tag-sold-out">Sold Out</span>' : ""}
        </div>
      </div>
      ${orderButtonHtml(item, soldOut)}
    </div>
  </div>`;
}

function renderMenu(filter = "all") {
  const grid = document.getElementById("menu-grid");
  if (!grid) return;
  let items = getDisplayMenu();
  if (filter !== "all") items = items.filter(i => i.category === filter);
  grid.innerHTML = items.length ? items.map(menuCardHtml).join("") : `<p class="no-results">No items found.</p>`;
}

function initMenuPage() {
  if (!document.getElementById("menu-grid")) return;
  updateKioskMenuLock();
  if (isKioskReady()) renderMenu();
  updatePortalCartBar();
  document.querySelectorAll(".filter-btn").forEach(btn => {
    btn.addEventListener("click", () => {
      document.querySelectorAll(".filter-btn").forEach(b => b.classList.remove("active"));
      btn.classList.add("active");
      renderMenu(btn.dataset.filter);
    });
  });
}

function formatPayment(method) {
  const labels = { cash: "Cash on Pickup", gcash: "GCash" };
  return labels[(method || "").toLowerCase()] || method || "—";
}
function restoreOrderInventory(order) {
  if (!order || !order.items) return;
  applyLocalStockDelta(order.items, +1);
}
function setOrderStatus(orderId, newStatus) {
  const orders = readStoredArray("campusBitesOrders");
  const order = orders.find(o => String(o.id) === String(orderId));
  if (!order) return false;
  const prev = (order.status || "awaiting-payment").toLowerCase();
  const next = (newStatus || "").toLowerCase();
  if (prev === next) return true;
  if ((next === "cancelled" || next === "denied" || next === "no-show")
      && !["cancelled", "denied", "completed", "no-show"].includes(prev)) {
    restoreOrderInventory(order);
  }
  order.status = next;
  saveJSON("campusBitesOrders", orders);
  return true;
}

function renderDashboardCart() {
  const container = document.getElementById("dashboard-cart");
  if (!container) return;
  const cart = getCart();
  if (!cart.length) {
    container.innerHTML = `<div class="empty-cart"><h3>Your cart is empty</h3><p>Browse the menu and add items, then come back here to checkout.</p><a href="${pathTo("student/menu.html")}" class="btn btn-primary mt-1">Browse Menu</a></div>`;
    return;
  }
  let hasOverStock = false;
  const itemsHtml = cart.map(c => {
    const item = getDisplayMenu().find(m => String(m.id) === String(c.id));
    if (!item) return "";
    const safeId = String(item.id).replace(/\\/g, "\\\\").replace(/'/g, "\\'");
    const stock = getStock(item.id);
    const qty = parseInt(c.qty, 10) || 0;
    const atMax = qty >= stock;
    const overStock = qty > stock;
    if (overStock) hasOverStock = true;
    let stockLabel = `Available: ${stock}`;
    if (overStock) stockLabel = `Only ${stock} left (you have ${qty})`;
    else if (qty >= stock) stockLabel = `Only ${stock} left`;
    return `<div class="cart-item${overStock ? " cart-item-over" : ""}">
      ${productThumb(item, "cart-item-emoji")}
      <div class="cart-item-info"><h4>${escapeHtml(item.name)}</h4><div class="price">₱${Number(item.price).toFixed(2)} each</div>
      <div class="cart-stock-info ${overStock ? "stock-over" : atMax ? "stock-max" : ""}">${stockLabel}</div></div>
      <div class="qty-controls">
        <button type="button" class="qty-btn" onclick="dashboardChangeQty('${safeId}', -1)">−</button>
        <span class="qty-value">${c.qty}</span>
        <button type="button" class="qty-btn" onclick="dashboardChangeQty('${safeId}', 1)" ${atMax ? `disabled title="Only ${stock} available"` : ""}>+</button>
      </div>
      <button type="button" class="remove-btn" onclick="dashboardRemoveItem('${safeId}')" title="Remove">Remove</button>
    </div>`;
  }).join("");
  const total = getCartTotal();
  container.innerHTML = `
    <div class="cart-layout">
      <div class="cart-items">${itemsHtml}</div>
      <div class="order-summary">
        <h3>Checkout</h3>
        <div class="summary-row"><span>Order type</span><span id="checkout-order-type">${escapeHtml(orderTypeLabel((getKioskSession() || {}).orderType))}</span></div>
        <div class="summary-row"><span>Subtotal</span><span>₱${total.toFixed(2)}</span></div>
        <div class="summary-row"><span>Service fee</span><span>₱0.00</span></div>
        <div class="summary-row total"><span>Total</span><span>₱${total.toFixed(2)}</span></div>
        ${hasOverStock ? `<div class="cart-stock-warning">Some items exceed available stock. Reduce quantity before placing order.</div>` : ""}
        <form id="dashboard-checkout-form" class="mt-2">
          <div class="form-group"><label for="customer-name">Full Name</label>
            <input type="text" id="customer-name" required maxlength="60" readonly>
          </div>
          <div class="form-group"><label for="student-id">Student Number</label>
            <input type="text" id="student-id" required maxlength="30" readonly>
          </div>
          <div class="form-group"><label for="payment-method">Payment Method</label>
            <select id="payment-method" required>
              <option value="">Select payment</option>
              <option value="cash">Cash on Pickup</option>
              <option value="gcash">GCash</option>
            </select>
          </div>
          <div class="form-group"><label for="order-notes">Notes (optional)</label>
            <textarea id="order-notes" rows="2" placeholder="Any special requests..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-block" ${hasOverStock ? "disabled" : ""}>Place Order</button>
        </form>
      </div>
    </div>`;
  document.getElementById("dashboard-checkout-form").addEventListener("submit", dashboardPlaceOrder);
  const identity = getKioskSession();
  if (identity) {
    const nameEl = document.getElementById("customer-name");
    const sidEl = document.getElementById("student-id");
    if (nameEl && !nameEl.value) nameEl.value = identity.name;
    if (sidEl && !sidEl.value) sidEl.value = identity.studentId;
  }
  const typeEl = document.getElementById("checkout-order-type");
  if (typeEl && identity) typeEl.textContent = orderTypeLabel(identity.orderType);
}

function renderKioskIdentityBox() {
  const box = document.getElementById("kiosk-identity");
  if (!box) return;
  const session = getKioskSession();

  if (session && session.name && session.studentId && session.orderType) {
    box.innerHTML = `<div class="kiosk-identity-saved">
      <div>
        <strong>${escapeHtml(session.name)}</strong>
        <span class="kiosk-identity-sid">Student No. ${escapeHtml(session.studentId)} · ${escapeHtml(orderTypeLabel(session.orderType))}</span>
      </div>
    </div>`;
    updateKioskMenuLock();
    updateNavStartOver();
    return;
  }

  if (session && session.name && session.studentId && !session.orderType) {
    box.innerHTML = `<div class="kiosk-identity-card">
      <p class="kiosk-step">Step 2 of 2</p>
      <h3>How would you like your order?</h3>
      <p>Hi <strong>${escapeHtml(session.name)}</strong> — choose one to continue.</p>
      <div class="kiosk-order-type">
        <button type="button" class="kiosk-type-btn" data-type="dine-in">
          <span class="kiosk-type-icon"></span>
          <span class="kiosk-type-label">Dine-in</span>
          <span class="kiosk-type-hint">Eat at the cafeteria</span>
        </button>
        <button type="button" class="kiosk-type-btn" data-type="take-out">
          <span class="kiosk-type-icon"></span>
          <span class="kiosk-type-label">Take-out</span>
          <span class="kiosk-type-hint">Pick up and go</span>
        </button>
      </div>
      <button type="button" class="btn btn-outline btn-sm mt-1" id="kiosk-back-details">← Back</button>
    </div>`;
    box.querySelectorAll(".kiosk-type-btn").forEach(btn => {
      btn.addEventListener("click", () => {
        saveKioskSession({ orderType: btn.dataset.type });
        showToast(orderTypeLabel(btn.dataset.type) + " selected");
        renderKioskIdentityBox();
        updateKioskMenuLock();
        if (document.getElementById("menu-grid")) {
          renderMenu(document.querySelector(".filter-btn.active")?.dataset.filter || "all");
        }
      });
    });
    document.getElementById("kiosk-back-details")?.addEventListener("click", () => {
      clearKioskSession();
      renderKioskIdentityBox();
      updateKioskMenuLock();
      updateNavStartOver();
    });
    updateKioskMenuLock();
    updateNavStartOver();
    return;
  }

  box.innerHTML = `<div class="kiosk-identity-card">
    <p class="kiosk-step">Step 1 of 2</p>
    <h3>Enter your details</h3>
    <p>Student name and ID are required before you order.</p>
    <form id="kiosk-identity-form">
      <div class="form-group">
        <label for="kiosk-name">Full Name <span style="color:#ef4444">*</span></label>
        <input type="text" id="kiosk-name" required maxlength="60" placeholder="Your full name" autocomplete="name" pattern="[A-Za-z ]+">
      </div>
      <div class="form-group">
        <label for="kiosk-student-id">Student Number <span style="color:#ef4444">*</span></label>
        <input type="text" id="kiosk-student-id" required maxlength="20" inputmode="numeric" pattern="[0-9]*" placeholder="e.g. 202412345" autocomplete="off">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Continue</button>
    </form>
  </div>`;
  document.getElementById("kiosk-identity-form")?.addEventListener("submit", e => {
    e.preventDefault();
    const name = (document.getElementById("kiosk-name").value || "").trim();
    const studentId = (document.getElementById("kiosk-student-id").value || "").trim();
    if (!name) { showToast("Please enter your full name"); return; }
    if (!/^[A-Za-z]+(?: [A-Za-z]+)*$/.test(name)) {
      showToast("Name must contain letters and spaces only");
      document.getElementById("kiosk-name")?.focus();
      return;
    }
    if (!studentId) { showToast("Please enter your student number"); return; }
    if (!/^[0-9]+$/.test(studentId)) {
      showToast("Student number must contain numbers only");
      document.getElementById("kiosk-student-id")?.focus();
      return;
    }
    saveKioskSession({ name, studentId, orderType: "" });
    renderKioskIdentityBox();
  });
  document.getElementById("kiosk-name")?.addEventListener("input", e => {
    const cleaned = e.target.value.replace(/[^A-Za-z ]/g, "");
    if (e.target.value !== cleaned) e.target.value = cleaned;
  });
  document.getElementById("kiosk-student-id")?.addEventListener("input", e => {
    const cleaned = e.target.value.replace(/[^0-9]/g, "");
    if (e.target.value !== cleaned) e.target.value = cleaned;
  });
  updateKioskMenuLock();
  updateNavStartOver();
}

function dashboardChangeQty(id, delta) {
  updateQty(id, delta);
  renderDashboardCart();
  updatePortalCartBadge();
}
function dashboardRemoveItem(id) {
  removeFromCart(id);
  renderDashboardCart();
  updatePortalCartBadge();
  showToast("Item removed");
}

async function dashboardPlaceOrder(e) {
  e.preventDefault();
  const session = requireKioskIdentity();
  if (!session) return;
  const name = (document.getElementById("customer-name").value || session.name || "").trim();
  const studentId = (document.getElementById("student-id").value || session.studentId || "").trim();
  const payment = document.getElementById("payment-method").value;
  const notes = document.getElementById("order-notes").value.trim();
  if (!name) { showToast("Please enter your full name"); return; }
  if (!/^[A-Za-z]+(?: [A-Za-z]+)*$/.test(name)) { showToast("Name must contain letters and spaces only"); return; }
  if (!studentId) { showToast("Please enter your student number"); return; }
  if (!/^[0-9]+$/.test(studentId)) { showToast("Student number must contain numbers only"); return; }
  if (!payment) { showToast("Please select a payment method"); return; }

  const catalogForConfirm = getDisplayMenu();
  const cartForConfirm = getCart();
  let itemsSummary = "", confirmTotal = 0;
  cartForConfirm.forEach(entry => {
    const product = catalogForConfirm.find(m => String(m.id) === String(entry.id));
    if (!product) return;
    const lineTotal = Number(product.price) * Number(entry.qty);
    confirmTotal += lineTotal;
    itemsSummary += "• " + product.name + " x" + entry.qty + " — ₱" + lineTotal.toFixed(2) + "\n";
  });
  const orderConfirmMsg =
    "Confirm your order?\n\nName: " + name + "\nStudent No.: " + studentId +
    "\nType: " + orderTypeLabel(session.orderType) + "\nPayment: " + formatPayment(payment) +
    "\n\nOrder summary:\n" + (itemsSummary || "(no items)\n") +
    "Total: ₱" + confirmTotal.toFixed(2) + "\n\nPress OK to place the order.";
  if (!confirm(orderConfirmMsg)) return;
  saveKioskSession({ name, studentId, orderType: session.orderType });

  let inv = getStoredInventory() || {};
  const catalog = getDisplayMenu();
  const cart = getCart();
  if (!cart.length) { showToast("Your cart is empty."); return; }
  catalog.forEach(item => {
    if (!Number.isFinite(Number(inv[item.id])) || inv[item.id] < 0) inv[item.id] = 50;
  });
  const normalizedCart = [];
  for (const entry of cart) {
    const item = catalog.find(product => String(product.id) === String(entry.id));
    const qty = Number(entry.qty);
    if (!item || item.available === false || !Number.isInteger(qty) || qty < 1) {
      showToast("Your cart contains an unavailable item or invalid quantity. Please review it.");
      return;
    }
    if (Number(inv[item.id]) < qty) {
      showToast(`Not enough stock for ${item.name}. Available: ${Number(inv[item.id])}.`);
      return;
    }
    normalizedCart.push({
      id: item.id,
      name: item.name,
      price: Number(item.price) || 0,
      qty
    });
  }

  const total = normalizedCart.reduce((sum, entry) => sum + entry.price * entry.qty, 0);
  let orderId = String(Date.now());

  // Prefer PHP API when available
  let usedApi = false;
  try {
    const res = await fetch(pathTo("api/orders.php"), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "place",
        name,
        studentId,
        orderType: session.orderType,
        payment,
        notes,
        items: normalizedCart,
        total
      })
    });
    const data = await res.json();
    if (data && data.ok && data.id) {
      orderId = data.id;
      usedApi = true;
    } else if (data && data.error) {
      showToast(data.error);
      return;
    }
  } catch (err) {
    // PHP not running – fall back to localStorage
  }

  // Always reduce local stock so the next customer on this kiosk sees correct numbers
  applyLocalStockDelta(normalizedCart, -1);

  if (!usedApi) {
    const order = {
      id: orderId,
      name,
      studentId,
      orderType: session.orderType,
      payment,
      notes,
      items: normalizedCart,
      total,
      date: new Date().toISOString(),
      created_at: new Date().toISOString(),
      status: "awaiting-payment"
    };
    const orders = readStoredArray("campusBitesOrders");
    orders.push(order);
    saveJSON("campusBitesOrders", orders);
  }

  saveCart([]);
  clearKioskSession();
  updatePortalCartBadge();
  updatePortalCartBar();
  updateNavStartOver();

  const q = String(orderId).replace(/\D/g, "") || String(orderId);
  const idBox = document.getElementById("kiosk-identity");
  if (idBox) idBox.innerHTML = "";
  const moreBar = document.getElementById("portal-order-more-bar");
  if (moreBar) moreBar.classList.remove("show");
  document.body.classList.remove("has-portal-cart-bar");

  const payLabel = formatPayment(payment);
  document.getElementById("dashboard-cart").innerHTML = `
    <div class="empty-cart kiosk-success">
      <p class="kiosk-queue-label">Your order number</p>
      <div class="kiosk-queue-number">${escapeHtml(q)}</div>
      <h3>Order received!</h3>
      <p><strong>${escapeHtml(name)}</strong> · ${escapeHtml(orderTypeLabel(session.orderType))}</p>
      <p><strong>${escapeHtml(payLabel)}</strong></p>
      <p class="order-note"><strong>Please pay at the counter first.</strong><br>
      After payment, the kitchen will prepare your order and your number will appear on the screen.</p>
      <a href="${pathTo("student/menu.html")}" class="btn btn-primary mt-2">Next Customer</a>
    </div>`;
  showToast("Order #" + q + " — pay at the counter");
}

function initStudentCartPage() {
  if (!document.getElementById("dashboard-cart")) return;
  if (!isKioskReady()) {
    location.replace(pathTo("student/menu.html"));
    return;
  }
  renderDashboardCart();
  updatePortalCartBadge();
  updatePortalCartBar();
}

document.addEventListener("DOMContentLoaded", async () => {
  const session = getKioskSession();
  if (!session || !session.name || !session.studentId) saveCart([]);
  await fetchLiveCatalog();
  updateCartBadge();
  renderKioskIdentityBox();
  initMenuPage();
  initStudentCartPage();
  document.getElementById("nav-start-over")?.addEventListener("click", kioskStartOver);
  updateNavStartOver();
});
