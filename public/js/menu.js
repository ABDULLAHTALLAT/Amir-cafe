// Phone menu: cart, item details and sending the order.
(() => {
  const data = JSON.parse(document.getElementById('menu-data').textContent);
  const T = data.text;
  const items = data.items;
  const $ = (id) => document.getElementById(id);
  const KEY = 'aurora-cart-v2';
  const money = (cents) => (cents / 100).toFixed(2);
  const dishOf = (id) => document.querySelector(`[data-dish="${items[id].dish}"]`);
  const fullName = (id) => `${dishOf(id).dataset.name} ${items[id].size}`.trim();

  const store = {
    get(key, fallback) { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch (e) { return fallback; } },
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) {} },
    remove(key) { try { localStorage.removeItem(key); } catch (e) {} },
  };

  // cart = { productId: { q: quantity, note: text } }
  let cart = {};
  Object.entries(store.get(KEY, {})).forEach(([id, line]) => {
    if (items[id] && items[id].available && line.q > 0) cart[id] = { q: Math.min(line.q, items[id].max), note: line.note || '' };
  });
  let token = null;
  let sending = false;
  let orderType = 'dine_in';

  const el = (tag, cls, text) => {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined) node.textContent = text;
    return node;
  };
  const button = (label, onClick, cls) => {
    const b = el('button', cls, label);
    b.type = 'button';
    b.onclick = onClick;
    return b;
  };

  function setQuantity(id, quantity, note) {
    if (sending) return;
    const q = Math.max(0, Math.min(quantity, items[id].max));
    if (q === 0) delete cart[id];
    else if (Object.keys(cart).length < 30 || cart[id]) cart[id] = { q, note: note ?? cart[id]?.note ?? '' };
    token = null; // a changed cart is a new order
    animate = String(id);
    render();
    animate = null;
    if (navigator.vibrate) navigator.vibrate(12);
    $('bar').classList.remove('bump');
    void $('bar').offsetWidth; // restart the animation
    $('bar').classList.add('bump');
  }

  let animate = null; // the item whose counter has just changed
  const stepper = (id) => {
    const box = el('span', animate === String(id) ? 'stepper pop' : 'stepper');
    const plus = button('+', () => setQuantity(id, cart[id].q + 1));
    plus.disabled = cart[id].q >= items[id].max;
    box.append(button('−', () => setQuantity(id, cart[id].q - 1)), el('b', '', cart[id].q), plus);
    return box;
  };

  function totals() {
    const subtotal = Object.entries(cart).reduce((sum, [id, line]) => sum + items[id].price * line.q, 0);
    const tax = Math.round(subtotal * data.taxRate / 100);
    return { subtotal, tax, total: subtotal + tax, count: Object.values(cart).reduce((n, line) => n + line.q, 0) };
  }

  function render() {
    // The + beside each item turns into a counter once it is in the cart.
    document.querySelectorAll('[data-control]').forEach((control) => {
      const id = control.dataset.control;
      if (cart[id]) control.replaceChildren(stepper(id));
      else {
        const add = button('+', () => setQuantity(id, 1), 'plus');
        add.dataset.add = id;
        control.replaceChildren(add);
      }
    });
    document.querySelectorAll('[data-dish]').forEach((dish) => {
      dish.classList.toggle('chosen', Object.keys(cart).some((id) => items[id].dish === dish.dataset.dish));
    });

    $('picked').replaceChildren(...Object.entries(cart).map(([id, line]) => {
      const row = el('li');
      const picture = el('img');
      picture.src = dishOf(id).querySelector('img').src;
      picture.alt = '';
      const info = el('div');
      info.append(el('span', '', fullName(id)), el('b', '', `${money(items[id].price * line.q)} ${T.currency}`));
      if (line.note) info.append(el('small', '', line.note));
      row.append(picture, info, stepper(id));
      return row;
    }));

    const t = totals();
    $('count').textContent = t.count;
    $('subtotal').textContent = money(t.subtotal);
    if ($('tax')) $('tax').textContent = money(t.tax);
    $('total').textContent = $('bar-total').textContent = money(t.total);
    $('bar').hidden = t.count === 0;
    if (!t.count && $('sheet').open) $('sheet').close();
    store.set(KEY, cart);
  }

  /* Item details */
  let detail = null;

  function openDetail(dish, wanted) {
    const options = Object.keys(items).filter((id) => items[id].dish === dish.dataset.dish);
    const first = wanted || options.find((id) => cart[id]) || options.find((id) => items[id].available) || options[0];
    $('d-image').src = dish.querySelector('img').src;
    $('d-name').textContent = dish.dataset.name;
    $('d-description').textContent = dish.dataset.description;
    $('d-contains').textContent = dish.dataset.contains;
    $('d-contains-box').hidden = !dish.dataset.contains;
    $('d-sizes').replaceChildren(...(options.length < 2 ? [] : options.map((id) => {
      const b = button(`${items[id].size} — ${money(items[id].price)}`, () => choose(id));
      b.dataset.size = id;
      b.disabled = !items[id].available;
      return b;
    })));
    choose(first);
    $('detail').showModal();
  }

  function choose(id) {
    detail = { id, q: cart[id]?.q || 1 };
    $('d-note').value = cart[id]?.note || '';
    document.querySelectorAll('[data-size]').forEach((b) => b.classList.toggle('on', b.dataset.size === String(id)));
    renderDetail();
  }

  function renderDetail() {
    const item = items[detail.id];
    $('d-quantity').textContent = detail.q;
    $('d-minus').disabled = detail.q <= (cart[detail.id] ? 0 : 1);
    $('d-plus').disabled = detail.q >= item.max;
    $('d-add').disabled = !item.available;
    $('d-add').textContent = detail.q === 0 ? T.remove : `${cart[detail.id] ? T.update : T.addToCart} · ${money(item.price * detail.q)} ${T.currency}`;
  }

  document.querySelectorAll('.dish .open').forEach((b) => b.addEventListener('click', () => openDetail(b.closest('.dish'))));
  $('d-minus').addEventListener('click', () => { detail.q -= 1; renderDetail(); });
  $('d-plus').addEventListener('click', () => { detail.q += 1; renderDetail(); });
  $('d-add').addEventListener('click', () => { setQuantity(detail.id, detail.q, $('d-note').value.trim()); $('detail').close(); });

  /* Dialogs */
  $('bar').addEventListener('click', () => $('sheet').showModal());
  document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
  });
  $('clear').addEventListener('click', () => { cart = {}; token = null; render(); });

  /* Search */
  $('search').addEventListener('input', () => {
    const term = $('search').value.trim().toLowerCase();
    let any = false;
    document.querySelectorAll('main section').forEach((section) => {
      let visible = false;
      section.querySelectorAll('.dish').forEach((dish) => {
        dish.hidden = !dish.dataset.search.includes(term);
        visible = visible || !dish.hidden;
      });
      section.hidden = !visible;
      any = any || visible;
    });
    $('nothing').hidden = any;
  });

  /* Sending the order */
  const uuid = () => ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, (c) =>
    (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));

  let picker = null;

  // The map can only be measured once it is on screen.
  function showMap() {
    if (orderType !== 'delivery' || !$('sheet').open || !window.L) return;
    if (!picker) picker = window.CafeMap.picker($('picker'), $('lat'), $('lng'), data.mapCenter);
    setTimeout(() => picker.map.invalidateSize(), 300);
  }

  function chooseType(type) {
    orderType = type;
    token = null;
    document.querySelectorAll('[data-type]').forEach((b) => b.classList.toggle('on', b.dataset.type === type));
    document.querySelectorAll('[data-for]').forEach((field) => { field.hidden = !field.dataset.for.split(' ').includes(type); });
    showMap();
  }

  function fail(message) {
    $('error').textContent = message;
    $('error').hidden = false;
    $('error').scrollIntoView({ block: 'nearest' });
  }

  async function send(event) {
    event.preventDefault();
    if (!data.canOrder || sending || !Object.keys(cart).length) return;
    sending = true;
    token = token || uuid();
    $('error').hidden = true;
    const label = $('send').textContent;
    $('send').disabled = true;
    $('send').textContent = T.sending;
    const value = (id) => $(id).value.trim() || null;
    const delivery = orderType === 'delivery';
    try {
      const response = await fetch(data.orderUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': data.csrf },
        body: JSON.stringify({
          token,
          items: Object.entries(cart).map(([id, line]) => ({ id: Number(id), quantity: line.q, note: line.note || null })),
          order_type: orderType,
          table_number: orderType === 'dine_in' ? value('table_number') : null,
          address: delivery ? value('address') : null,
          lat: delivery ? value('lat') : null,
          lng: delivery ? value('lng') : null,
          note: value('order_note'),
        }),
      });
      const body = await response.json().catch(() => ({}));
      if (response.status === 401 && body.login_url) {
        window.location.assign(body.login_url);
        return;
      }
      if (!response.ok) {
        if (response.status === 419) throw new Error(T.expired);
        if (response.status === 429) throw new Error(T.wait);
        throw new Error(Object.values(body.errors || {}).flat().join(' — ') || T.failed);
      }
      cart = {};
      token = null;
      store.set(KEY, cart);
      store.set('aurora-tracking', body.tracking_url);
      window.location.assign(body.tracking_url);
    } catch (e) {
      fail(e instanceof TypeError ? T.failed : e.message);
      $('send').disabled = false;
      $('send').textContent = label;
      sending = false;
    }
  }

  if ($('checkout')) $('checkout').addEventListener('submit', send);

  // A table card's QR code carries the table number. It is kept while the customer signs in.
  const table = new URLSearchParams(window.location.search).get('table');
  if (table) {
    try { sessionStorage.setItem('aurora-table', table.slice(0, 20)); } catch (e) {}
  }

  if (data.canOrder) {
    document.querySelectorAll('[data-type]').forEach((b) => b.addEventListener('click', () => chooseType(b.dataset.type)));
    $('bar').addEventListener('click', showMap);
    $('locate').addEventListener('click', () => {
      // Browsers share the location only on https (or on the café computer itself).
      if (!navigator.geolocation || !window.isSecureContext || !picker) return fail(T.noLocation);
      navigator.geolocation.getCurrentPosition(
        (position) => { $('error').hidden = true; picker.choose(position.coords.latitude, position.coords.longitude, true); },
        () => fail(T.noLocation),
        { enableHighAccuracy: true, timeout: 12000 },
      );
    });
    $('lat').addEventListener('change', () => { token = null; });
    try { $('table_number').value = sessionStorage.getItem('aurora-table') || ''; } catch (e) {}
    chooseType('dine_in');
  }

  /* Link back to an order that is still on its way */
  const tracking = store.get('aurora-tracking', null);
  if (tracking) {
    fetch(`${tracking}/status`, { headers: { Accept: 'application/json' } })
      .then((r) => (r.ok ? r.json() : null))
      .then((order) => {
        if (order && ['pending', 'preparing', 'ready', 'on_the_way'].includes(order.status)) {
          $('current').href = tracking;
          $('current').hidden = false;
        }
      })
      .catch(() => {});
  }

  /* Highlight the section being read */
  const chips = [...document.querySelectorAll('.chips a')];
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      chips.forEach((chip) => {
        const on = chip.hash === `#${entry.target.id}`;
        chip.classList.toggle('on', on);
        if (on) {
          const bar = chip.parentElement;
          const a = chip.getBoundingClientRect();
          const b = bar.getBoundingClientRect();
          bar.scrollBy({ left: a.left + a.width / 2 - (b.left + b.width / 2) });
        }
      });
    }), { rootMargin: '-25% 0px -70% 0px' });
    document.querySelectorAll('main section').forEach((s) => observer.observe(s));
  }

  render();
  // Back from signing in: open the cart again.
  if (new URLSearchParams(window.location.search).get('cart') && Object.keys(cart).length) {
    $('sheet').showModal();
    showMap();
  }
})();
