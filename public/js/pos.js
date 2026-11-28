(() => {
  const data = JSON.parse(document.getElementById('pos-data').textContent);
  const T = data.text;
  const $ = (id) => document.getElementById(id);
  const KEY = 'amir-cart-v1';
  const HELD = 'amir-held-v1';
  let cart = {}, notes = {}, held = [], category = 0, method = 'cash', orderType = 'takeaway', token = null, busy = false;

  const uuid = () => ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, (c) =>
    (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
  const money = (cents) => (cents / 100).toFixed(2);
  const find = (id) => data.products.find((p) => p.id === Number(id));

  // Text is always set with textContent, so product names can never inject HTML.
  const el = (tag, cls, text) => {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined) node.textContent = text;
    return node;
  };

  /** How many more of this product can be added, counting the ingredients the cart already uses. */
  function room(p, items) {
    if (p.stock !== null) return p.stock - (items[p.id] || 0);
    const used = {};
    Object.entries(items).forEach(([id, qty]) => {
      Object.entries(find(id).recipe).forEach(([ing, q]) => { used[ing] = (used[ing] || 0) + q * qty; });
    });
    return Object.entries(p.recipe).reduce(
      (min, [ing, q]) => Math.min(min, Math.floor(((data.ingredients[ing] || 0) - (used[ing] || 0)) / q)), Infinity);
  }

  /** Drops or trims lines that can no longer be made, e.g. after reloading or resuming. */
  function fit(wanted) {
    const result = {};
    Object.entries(wanted).forEach(([id, qty]) => {
      const p = find(id);
      if (!p) return;
      const allowed = Math.min(qty, room(p, result), 999);
      if (allowed > 0) result[id] = allowed;
    });
    return result;
  }

  function save() {
    try {
      localStorage.setItem(KEY, JSON.stringify({ cart, notes, token }));
      localStorage.setItem(HELD, JSON.stringify(held));
    } catch (e) {}
  }
  function load() {
    try {
      const saved = JSON.parse(localStorage.getItem(KEY) || '{}');
      held = JSON.parse(localStorage.getItem(HELD) || '[]');
      notes = saved.notes || {};
      token = saved.token || null;
      cart = fit(saved.cart || {});
    } catch (e) { cart = {}; held = []; }
  }

  function change(id, delta) {
    if (busy) return;
    const p = find(id);
    const current = cart[id] || 0;
    const qty = delta > 0 ? current + Math.max(0, Math.min(delta, room(p, cart), 999 - current)) : current + delta;
    if (qty <= 0) { delete cart[id]; delete notes[id]; } else cart[id] = qty;
    token = null; // a changed cart is a new sale
    render();
  }

  function hold() {
    if (busy || !Object.keys(cart).length) return;
    held.push({ cart, notes, label: $('table_number').value || `#${held.length + 1}` });
    cart = {}; notes = {}; token = null;
    render();
  }

  function resume(index) {
    if (busy) return;
    if (Object.keys(cart).length) { window.alert(T.busyCart); return; }
    const [order] = held.splice(index, 1);
    cart = fit(order.cart); notes = order.notes; token = null;
    render();
  }

  function renderHeld() {
    $('held').replaceChildren(...held.map((order, i) => {
      const b = el('button', 'btn', `▶ ${T.resume} ${order.label}`);
      b.type = 'button';
      b.onclick = () => resume(i);
      return b;
    }));
  }

  function totals() {
    const subtotal = Object.entries(cart).reduce((s, [id, q]) => s + find(id).price * q, 0);
    const discount = Math.max(0, Math.round((parseFloat($('discount').value) || 0) * 100));
    const taxable = Math.max(0, subtotal - discount);
    const tax = Math.round(taxable * data.taxRate / 100);
    return { subtotal, discount, tax, total: taxable + tax };
  }

  function renderProducts() {
    const term = $('search').value.trim().toLowerCase();
    $('products').replaceChildren(...data.products
      .filter((p) => (!category || p.category === category) && (!term || p.search.includes(term)))
      .map((p) => {
        const b = el('button', 'product');
        b.type = 'button';
        const left = room(p, cart);
        b.disabled = left <= 0;
        const photo = el('img', 'photo');
        photo.src = p.image;
        photo.alt = '';
        photo.loading = 'lazy';
        b.append(photo, el('b', '', p.name), el('span', 'price', `${money(p.price)} ${T.currency}`));
        if (left !== Infinity) b.append(el('small', '', left > 0 ? `${T.available}: ${left}` : T.out));
        b.onclick = () => change(p.id, 1);
        return b;
      }));
  }

  function renderCart() {
    const rows = Object.entries(cart).map(([id, qty]) => {
      const p = find(id);
      const row = el('div', 'line');
      const info = el('div');
      info.append(el('b', '', p.name), el('div', 'muted num', `${money(p.price)} × ${qty}`));
      const controls = el('div', 'qty');
      const minus = el('button', '', '−'), plus = el('button', '', '+');
      minus.type = plus.type = 'button';
      minus.onclick = () => change(p.id, -1);
      plus.onclick = () => change(p.id, 1);
      controls.append(minus, el('span', '', qty), plus);
      const note = el('input', 'line-note');
      note.maxLength = 150;
      note.placeholder = T.note;
      note.value = notes[id] || '';
      note.oninput = () => { notes[id] = note.value; token = null; save(); };
      row.append(info, controls, el('b', 'num', money(p.price * qty)), note);
      return row;
    });
    $('lines').replaceChildren(...(rows.length ? rows : [el('p', 'muted center', T.empty)]));
    renderTotals();
  }

  function renderTotals() {
    const t = totals();
    $('subtotal').textContent = money(t.subtotal);
    $('tax').textContent = money(t.tax);
    $('total').textContent = money(t.total);
    const paid = parseFloat($('paid').value);
    $('change').textContent = money(Number.isNaN(paid) ? 0 : Math.max(0, Math.round(paid * 100) - t.total));
    $('cash-box').hidden = method !== 'cash';
    $('submit').disabled = busy || !Object.keys(cart).length || t.discount > t.subtotal;
  }

  function render() { renderProducts(); renderCart(); renderHeld(); save(); }

  async function checkout() {
    if ($('submit').disabled) return;
    // Open the receipt window during the click so the browser does not block it.
    const win = window.open('', 'receipt', 'width=420,height=720');
    busy = true;
    token = token || uuid();
    save();
    renderTotals();
    $('error').hidden = true;
    try {
      const response = await fetch(data.checkoutUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': data.csrf },
        body: JSON.stringify({
          token,
          items: Object.entries(cart).map(([id, quantity]) => ({ id: Number(id), quantity, note: notes[id] || null })),
          order_type: orderType,
          table_number: orderType === 'dine_in' ? $('table_number').value || null : null,
          note: $('note').value || null,
          discount: $('discount').value || 0,
          paid: method === 'cash' ? $('paid').value : null,
          payment_method: method,
          customer_name: $('customer_name').value || null,
          customer_phone: $('customer_phone').value || null,
        }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        if (response.status === 419 || response.status === 401) throw new Error(T.expired);
        throw new Error(Object.values(body.errors || {}).flat().join(' — ') || T.failed);
      }
      Object.entries(cart).forEach(([id, q]) => {
        const p = find(id);
        if (p.stock !== null) p.stock -= q;
        Object.entries(p.recipe).forEach(([ing, used]) => { data.ingredients[ing] -= used * q; });
      });
      cart = {};
      notes = {};
      token = null;
      ['discount', 'paid', 'customer_name', 'customer_phone', 'table_number', 'note'].forEach((id) => { $(id).value = ''; });
      $('done-text').textContent = `${T.saved} ${body.number} — ${T.change}: ${money(body.change)}`;
      $('done-link').href = body.receipt_url;
      $('ticket-link').href = `${body.receipt_url}?ticket=1&print=1`;
      $('done').hidden = false;
      if (win) win.location = `${body.receipt_url}?print=1${$('with_ticket').checked ? '&ticket=1' : ''}`;
    } catch (e) {
      if (win) win.close();
      $('error').textContent = e instanceof TypeError ? T.failed : e.message;
      $('error').hidden = false;
    } finally {
      busy = false;
      render();
    }
  }

  document.querySelectorAll('[data-category]').forEach((b) => b.addEventListener('click', () => {
    category = Number(b.dataset.category);
    document.querySelectorAll('[data-category]').forEach((x) => x.classList.toggle('on', x === b));
    renderProducts();
  }));
  document.querySelectorAll('[data-method]').forEach((b) => b.addEventListener('click', () => {
    method = b.dataset.method;
    token = null;
    document.querySelectorAll('[data-method]').forEach((x) => x.classList.toggle('on', x === b));
    renderTotals();
  }));
  document.querySelectorAll('[data-order]').forEach((b) => b.addEventListener('click', () => {
    orderType = b.dataset.order;
    token = null;
    document.querySelectorAll('[data-order]').forEach((x) => x.classList.toggle('on', x === b));
    $('table-box').hidden = orderType !== 'dine_in';
  }));
  try { $('with_ticket').checked = localStorage.getItem('amir-ticket') === '1'; } catch (e) {}
  $('with_ticket').addEventListener('change', () => { try { localStorage.setItem('amir-ticket', $('with_ticket').checked ? '1' : '0'); } catch (e) {} });
  $('hold').addEventListener('click', hold);
  $('search').addEventListener('input', renderProducts);
  ['discount', 'paid'].forEach((id) => $(id).addEventListener('input', renderTotals));
  $('submit').addEventListener('click', checkout);
  $('clear').addEventListener('click', () => { if (!busy && confirm(T.confirmClear)) { cart = {}; notes = {}; token = null; render(); } });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'F2') { e.preventDefault(); $('search').focus(); }
    if (e.key === 'F9') { e.preventDefault(); checkout(); }
  });

  load();
  render();
})();
