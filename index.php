<?php
require __DIR__ . '/config.php';
if (empty($_SESSION['user_id'])) {
    header('Location: auth.html');
    exit;
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Inventory Dashboard</title><link rel="stylesheet" href="style.css"></head><body>
<main class="app">
    <header class="page-header">
      <div>
        <p class="eyebrow">STOCK MANAGEMENT</p>
        <h1>Inventory System</h1>
        <p class="subtitle">Keep track of your items, quantities, and prices.</p>
      </div>
      <div class="account-area">
        <span id="welcomeText"></span>
        <button type="button" class="secondary-button" id="logoutButton">Log out</button>
      </div>
    </header>

    <section class="panel form-panel">
      <div class="section-heading">
        <div><h2 id="formTitle">Add a new item</h2><p class="muted small">Enter the product details below.</p></div>
        <button type="button" class="text-button hidden" id="cancelEdit">Cancel edit</button>
      </div>
      <form id="itemForm" class="item-form">
        <input type="hidden" id="itemId" />
        <label>SKU<input type="text" id="sku" placeholder="e.g. SKU-003" required maxlength="50" /></label>
        <label>Item name<input type="text" id="name" placeholder="Item name" required maxlength="120" /></label>
        <label>Quantity<input type="number" id="quantity" min="0" step="1" value="1" required /></label>
        <label>Price (₱)<input type="number" id="price" min="0" step="0.01" value="0.00" required /></label>
        <button class="primary-button" type="submit" id="saveButton">Add item</button>
      </form>
      <p class="message" id="itemMessage" role="alert"></p>
    </section>

    <section class="panel inventory-panel">
      <div class="inventory-heading">
        <div><h2>Current inventory</h2><p class="muted small" id="itemCount">Loading items...</p></div>
        <span class="stock-legend"><i></i> Low stock: 5 or fewer</span>
      </div>
      <div class="toolbar">
        <label class="search-field">Search
          <input type="search" id="searchInput" placeholder="Search SKU or item name..." />
        </label>
        <label>Filter by stock
          <select id="stockFilter">
            <option value="all">All items</option>
            <option value="low">Low stock (5 or fewer)</option>
            <option value="available">Available (above 5)</option>
            <option value="out">Out of stock</option>
          </select>
        </label>
        <label>Arrange by
          <select id="sortSelect">
            <option value="newest">Recently added</option>
            <option value="oldest">Oldest added</option>
            <option value="name_asc">Name: A to Z</option>
            <option value="name_desc">Name: Z to A</option>
            <option value="quantity_asc">Quantity: Low to high</option>
            <option value="quantity_desc">Quantity: High to low</option>
            <option value="price_asc">Price: Low to high</option>
            <option value="price_desc">Price: High to low</option>
          </select>
        </label>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>SKU</th><th>Item name</th><th>Quantity</th><th>Price</th><th>Actions</th></tr></thead>
          <tbody id="inventoryBody"></tbody>
        </table>
        <p class="empty-state hidden" id="emptyState">No items found. Try changing your search or filter.</p>
      </div>
    </section>
</main>
<script>

const itemForm = document.getElementById('itemForm');
const itemMessage = document.getElementById('itemMessage');
const bodyEl = document.getElementById('inventoryBody');
let searchTimer;

function showMessage(element, message, isError = true) {
  element.textContent = message;
  element.className = 'message ' + (message ? (isError ? 'error' : 'success') : '');
}
async function api(url, options = {}) {
  const response = await fetch(url, {
    credentials: 'same-origin',
    ...options,
    headers: { ...(options.body ? {'Content-Type':'application/json'} : {}), ...(options.headers || {}) }
  });
  const data = await response.json();
  if (response.status === 401) { window.location.replace('auth.html'); throw new Error('Please log in again.'); }
  if (!response.ok) throw new Error(data.error || 'Something went wrong.');
  return data;
}
function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, char => ({
    '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
  })[char]);
}
async function loadItems() {
  const params = new URLSearchParams({
    search: document.getElementById('searchInput').value.trim(),
    stock: document.getElementById('stockFilter').value,
    sort: document.getElementById('sortSelect').value
  });
  try {
    const items = await api('api.php?' + params.toString());
    bodyEl.innerHTML = '';
    document.getElementById('itemCount').textContent = items.length + (items.length === 1 ? ' item' : ' items');
    document.getElementById('emptyState').classList.toggle('hidden', items.length !== 0);
    items.forEach(item => {
      const tr = document.createElement('tr');
      if (Number(item.quantity) <= 5) tr.classList.add('low-stock');
      tr.innerHTML = `
        <td>${escapeHtml(item.sku)}</td>
        <td>${escapeHtml(item.name)}</td>
        <td>${Number(item.quantity)}</td>
        <td>₱${Number(item.price).toFixed(2)}</td>
        <td class="actions">
          <button type="button" data-action="plus" data-id="${item.id}" aria-label="Increase stock">+1</button>
          <button type="button" data-action="minus" data-id="${item.id}" aria-label="Decrease stock">−1</button>
          <button type="button" data-action="edit" data-id="${item.id}">Edit</button>
          <button type="button" class="delete-button" data-action="delete" data-id="${item.id}">Delete</button>
        </td>`;
      bodyEl.appendChild(tr);
    });
  } catch (error) { showMessage(itemMessage, error.message); }
}

itemForm.addEventListener('submit', async e => {
  e.preventDefault();
  const id = document.getElementById('itemId').value;
  const payload = {
    sku: document.getElementById('sku').value.trim(),
    name: document.getElementById('name').value.trim(),
    quantity: document.getElementById('quantity').value,
    price: document.getElementById('price').value
  };
  try {
    await api('api.php', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(id ? {...payload, id:Number(id)} : payload)
    });
    resetItemForm();
    showMessage(itemMessage, id ? 'Item updated successfully.' : 'Item added successfully.', false);
    await loadItems();
  } catch (error) { showMessage(itemMessage, error.message); }
});

function resetItemForm() {
  itemForm.reset();
  document.getElementById('itemId').value = '';
  document.getElementById('quantity').value = 1;
  document.getElementById('price').value = '0.00';
  document.getElementById('formTitle').textContent = 'Add a new item';
  document.getElementById('saveButton').textContent = 'Add item';
  document.getElementById('cancelEdit').classList.add('hidden');
}
document.getElementById('cancelEdit').addEventListener('click', resetItemForm);

bodyEl.addEventListener('click', async e => {
  const button = e.target.closest('button[data-action]');
  if (!button) return;
  const id = Number(button.dataset.id);
  const action = button.dataset.action;
  try {
    if (action === 'edit') {
      const rows = await api('api.php');
      const item = rows.find(row => Number(row.id) === id);
      if (!item) throw new Error('Item not found.');
      document.getElementById('itemId').value = item.id;
      document.getElementById('sku').value = item.sku;
      document.getElementById('name').value = item.name;
      document.getElementById('quantity').value = item.quantity;
      document.getElementById('price').value = item.price;
      document.getElementById('formTitle').textContent = 'Edit item';
      document.getElementById('saveButton').textContent = 'Save changes';
      document.getElementById('cancelEdit').classList.remove('hidden');
      document.getElementById('sku').focus();
      window.scrollTo({top:0, behavior:'smooth'});
    } else if (action === 'plus' || action === 'minus') {
      await api('api.php', {method:'PATCH', body:JSON.stringify({id, delta: action === 'plus' ? 1 : -1})});
      await loadItems();
    } else if (action === 'delete') {
      if (!confirm('Delete this item? This action cannot be undone.')) return;
      await api('api.php?id=' + id, {method:'DELETE'});
      await loadItems();
    }
  } catch (error) { showMessage(itemMessage, error.message); }
});

document.getElementById('searchInput').addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(loadItems, 250);
});
document.getElementById('stockFilter').addEventListener('change', loadItems);
document.getElementById('sortSelect').addEventListener('change', loadItems);

// Verify the session before loading the inventory. index.php also checks it server-side.
(async () => {
  try {
    const session = await api('auth.php?action=session');
    if (!session.loggedIn) { window.location.replace('auth.html'); return; }
    document.getElementById('welcomeText').textContent = 'Hello, ' + session.user.name;
    await loadItems();
  } catch (error) { window.location.replace('auth.html'); }
})();

// Logout has its own handler and always navigates away after requesting session destruction.
document.getElementById('logoutButton').addEventListener('click', async () => {
  const button = document.getElementById('logoutButton');
  button.disabled = true;
  button.textContent = 'Logging out...';
  try { await api('auth.php?action=logout', { method: 'POST', body: '{}' }); }
  catch (error) { console.error('Logout failed:', error); }
  finally { window.location.replace('auth.html'); }
});

</script></body></html>